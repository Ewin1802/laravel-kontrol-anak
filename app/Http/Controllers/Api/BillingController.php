<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Support\GooglePlay;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

/** SafeKid Premium: verifikasi pembelian Google Play dari aplikasi orang tua. */
class BillingController extends Controller
{
    public function __construct(private readonly GooglePlay $play)
    {
    }

    /** Status premium keluarga + ID akun yang dipakai aplikasi saat membeli. */
    public function status(Request $request): JsonResponse
    {
        $family = $request->user()->family;
        abort_unless($family, 422, 'Bergabunglah dengan keluarga terlebih dahulu.');

        return response()->json([
            'premium' => $family->premiumPayload(),
            'account_id' => GooglePlay::accountIdFor($family),
            'products' => config('safekid.google_play.products'),
        ]);
    }

    /** Dipanggil setelah pembayaran Google Play berhasil (dan saat "Pulihkan pembelian"). */
    public function verify(Request $request): JsonResponse
    {
        $family = $request->user()->family;
        abort_unless($family, 422, 'Bergabunglah dengan keluarga terlebih dahulu.');

        $data = $request->validate([
            'product_id' => ['required', 'string', Rule::in(config('safekid.google_play.products'))],
            'purchase_token' => ['required', 'string', 'max:4096'],
        ]);

        try {
            $subscription = $this->play->sync($data['purchase_token'], $family, $request->user(), $data['product_id']);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Log::error('Verifikasi langganan gagal', ['error' => $e->getMessage()]);

            return response()->json(['message' => 'Pembelian belum bisa diperiksa. Coba lagi beberapa saat.'], 503);
        }

        $family->refresh();

        return response()->json([
            'message' => $family->isPremium()
                ? 'SafeKid Premium aktif sampai '.$family->premium_until->translatedFormat('d F Y').'.'
                : 'Pembayaran belum aktif ('.$subscription->stateLabel().').',
            'premium' => $family->premiumPayload(),
        ]);
    }

    /**
     * Real-time developer notifications (Pub/Sub push).
     * URL: /api/v1/billing/rtdn?token=GOOGLE_PLAY_RTDN_TOKEN
     */
    public function rtdn(Request $request): JsonResponse
    {
        $secret = (string) config('safekid.google_play.rtdn_token');
        abort_unless($secret !== '' && hash_equals($secret, (string) $request->query('token')), 403);

        $payload = json_decode(base64_decode((string) $request->input('message.data', '')), true) ?: [];
        $token = data_get($payload, 'subscriptionNotification.purchaseToken');

        if ($token) {
            try {
                $this->play->sync($token, Subscription::where('token_hash', Subscription::hashToken($token))->first()?->family);
            } catch (\Throwable $e) {
                // Tetap 200 supaya Pub/Sub tidak mengirim ulang terus; detail ada di log.
                Log::warning('RTDN tidak bisa diproses', ['error' => $e->getMessage(), 'type' => data_get($payload, 'subscriptionNotification.notificationType')]);
            }
        }

        return response()->json(['ok' => true]);
    }
}
