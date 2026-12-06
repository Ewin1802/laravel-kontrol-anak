<?php

namespace App\Support;

use App\Models\Family;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Akses Google Play Developer API untuk memeriksa langganan SafeKid Premium.
 * Memakai service account (JWT RS256 ditandatangani dengan openssl), tanpa paket tambahan.
 */
class GooglePlay
{
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const API = 'https://androidpublisher.googleapis.com/androidpublisher/v3/applications/';
    private const SCOPE = 'https://www.googleapis.com/auth/androidpublisher';

    /** ID akun yang dikirim aplikasi saat membeli, untuk mengaitkan pembelian dengan keluarga. */
    public static function accountIdFor(Family $family): string
    {
        return 'f'.$family->id;
    }

    public static function familyFromAccountId(?string $id): ?Family
    {
        if (! $id || ! preg_match('/^f(\d+)$/', $id, $m)) {
            return null;
        }

        return Family::find((int) $m[1]);
    }

    /**
     * Ambil status langganan dari Google, simpan ke tabel subscriptions,
     * lalu hitung ulang premium keluarga.
     *
     * @throws RuntimeException bila token tidak valid atau milik keluarga lain.
     */
    public function sync(string $purchaseToken, ?Family $family = null, ?User $user = null, ?string $productId = null): Subscription
    {
        $data = $this->getSubscription($purchaseToken);

        $accountId = data_get($data, 'externalAccountIdentifiers.obfuscatedExternalAccountId');
        $owner = self::familyFromAccountId($accountId);
        $hash = Subscription::hashToken($purchaseToken);
        $existing = Subscription::where('token_hash', $hash)->first();

        // Tentukan keluarga pemilik pembelian.
        $family ??= $existing?->family ?? $owner;
        if (! $family) {
            throw new RuntimeException('Pembelian tidak terkait dengan keluarga mana pun.');
        }
        if ($owner && $owner->id !== $family->id) {
            throw new RuntimeException('Pembelian ini milik keluarga lain.');
        }
        if ($existing && $existing->family_id !== $family->id) {
            throw new RuntimeException('Pembelian ini sudah dipakai keluarga lain.');
        }

        $products = config('safekid.google_play.products', []);
        $item = collect($data['lineItems'] ?? [])
            ->first(fn ($li) => in_array($li['productId'] ?? null, $products, true));
        if (! $item) {
            throw new RuntimeException('Produk langganan tidak dikenal.');
        }
        if ($productId && $item['productId'] !== $productId) {
            throw new RuntimeException('Produk langganan tidak cocok.');
        }

        $state = $data['subscriptionState'] ?? 'SUBSCRIPTION_STATE_UNSPECIFIED';
        $subscription = Subscription::updateOrCreate(
            ['token_hash' => $hash],
            [
                'family_id' => $family->id,
                'user_id' => $existing?->user_id ?? $user?->id,
                'product_id' => $item['productId'],
                'purchase_token' => $purchaseToken,
                'linked_purchase_token' => $data['linkedPurchaseToken'] ?? null,
                'order_id' => $item['latestSuccessfulOrderId'] ?? $existing?->order_id,
                'state' => $state,
                'expires_at' => isset($item['expiryTime']) ? Carbon::parse($item['expiryTime']) : null,
                'auto_renewing' => (bool) data_get($item, 'autoRenewingPlan.autoRenewEnabled', false),
                'acknowledged' => ($data['acknowledgementState'] ?? '') === 'ACKNOWLEDGEMENT_STATE_ACKNOWLEDGED',
                'test_purchase' => isset($data['testPurchase']),
                'raw' => $data,
                'verified_at' => now(),
            ],
        );

        // Langganan lama yang digantikan (berlangganan ulang / ganti paket) tidak berlaku lagi.
        if (! empty($data['linkedPurchaseToken'])) {
            Subscription::where('token_hash', Subscription::hashToken($data['linkedPurchaseToken']))
                ->where('id', '!=', $subscription->id)
                ->update(['state' => 'SUBSCRIPTION_STATE_EXPIRED']);
        }

        // Pembelian aktif wajib di-acknowledge dalam 3 hari, atau Google mengembalikan dananya.
        if (! $subscription->acknowledged && $state === 'SUBSCRIPTION_STATE_ACTIVE') {
            try {
                $this->acknowledge($subscription->product_id, $purchaseToken);
                $subscription->forceFill(['acknowledged' => true])->save();
            } catch (\Throwable $e) {
                Log::warning('Acknowledge langganan gagal', ['id' => $subscription->id, 'error' => $e->getMessage()]);
            }
        }

        $family->recalculatePremium();

        return $subscription;
    }

    public function getSubscription(string $purchaseToken): array
    {
        $url = self::API.$this->packageName().'/purchases/subscriptionsv2/tokens/'.rawurlencode($purchaseToken);
        $response = Http::withToken($this->accessToken())->acceptJson()->timeout(20)->get($url);

        if ($response->status() === 404 || $response->status() === 410) {
            throw new RuntimeException('Pembelian tidak ditemukan di Google Play.');
        }
        if (! $response->successful()) {
            Log::error('Google Play API gagal', ['status' => $response->status(), 'body' => $response->body()]);
            throw new RuntimeException('Google Play belum bisa memeriksa pembelian. Coba lagi beberapa saat.');
        }

        return $response->json();
    }

    public function acknowledge(string $productId, string $purchaseToken): void
    {
        $url = self::API.$this->packageName().'/purchases/subscriptions/'.rawurlencode($productId)
            .'/tokens/'.rawurlencode($purchaseToken).':acknowledge';
        Http::withToken($this->accessToken())->acceptJson()->timeout(20)->post($url, (object) [])->throw();
    }

    private function packageName(): string
    {
        return (string) config('safekid.google_play.package_name');
    }

    /** Token akses OAuth dari service account, disimpan di cache selama ±50 menit. */
    private function accessToken(): string
    {
        return Cache::remember('google_play_access_token', 3000, function () {
            $path = (string) config('safekid.google_play.service_account');
            if (! is_file($path) || ! is_readable($path)) {
                throw new RuntimeException('Kunci service account Google Play belum dipasang di server.');
            }
            $key = json_decode((string) file_get_contents($path), true);
            if (! isset($key['client_email'], $key['private_key'])) {
                throw new RuntimeException('Kunci service account Google Play tidak valid.');
            }

            $now = time();
            $segments = [
                $this->b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
                $this->b64(json_encode([
                    'iss' => $key['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => self::TOKEN_URL,
                    'iat' => $now,
                    'exp' => $now + 3600,
                ])),
            ];
            $signature = '';
            if (! openssl_sign(implode('.', $segments), $signature, $key['private_key'], OPENSSL_ALGO_SHA256)) {
                throw new RuntimeException('Gagal menandatangani permintaan ke Google.');
            }
            $segments[] = $this->b64($signature);

            $response = Http::asForm()->timeout(20)->post(self::TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => implode('.', $segments),
            ]);
            if (! $response->successful() || ! $response->json('access_token')) {
                Log::error('Token Google gagal', ['status' => $response->status(), 'body' => $response->body()]);
                throw new RuntimeException('Server belum bisa masuk ke Google Play. Periksa service account.');
            }

            return $response->json('access_token');
        });
    }

    private function b64(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
