<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Family extends Model
{
    protected $fillable = [
        'name', 'head_user_id', 'invite_code',
        'premium_until', 'admin_premium_until', 'admin_premium_note',
    ];

    protected function casts(): array
    {
        return [
            'premium_until' => 'datetime',
            'admin_premium_until' => 'datetime',
        ];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    /** SafeKid Premium aktif (langganan Google Play atau pemberian admin). */
    public function isPremium(): bool
    {
        return $this->premium_until !== null && $this->premium_until->isFuture();
    }

    /** Dari mana premium berasal sekarang: play | admin | null. */
    public function premiumSource(): ?string
    {
        if (! $this->isPremium()) {
            return null;
        }
        $play = $this->latestEntitledSubscription();
        if ($play && $play->expires_at->gte($this->premium_until)) {
            return 'play';
        }

        return 'admin';
    }

    public function latestEntitledSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->whereIn('state', Subscription::ENTITLED_STATES)
            ->where('expires_at', '>', now())
            ->orderByDesc('expires_at')
            ->first();
    }

    /**
     * Hitung ulang premium_until dari langganan Google Play yang masih berlaku dan pemberian admin.
     * Bila premium berakhir, fitur premium yang sedang aktif dimatikan.
     */
    public function recalculatePremium(): void
    {
        $play = $this->latestEntitledSubscription()?->expires_at;
        $admin = $this->admin_premium_until && $this->admin_premium_until->isFuture() ? $this->admin_premium_until : null;
        $until = match (true) {
            $play && $admin => $play->max($admin),
            default => $play ?? $admin,
        };
        $this->forceFill(['premium_until' => $until])->save();

        if (! $this->isPremium()) {
            $this->resetPremiumFeatures();
        }
    }

    /** Kembalikan semua anak ke Otomatis dan matikan "Dipakai orang tua" di semua HP. */
    public function resetPremiumFeatures(): int
    {
        $changed = $this->children()->where('time_mode', '!=', Child::MODE_AUTO)->update(['time_mode' => Child::MODE_AUTO]);
        $changed += $this->devices()->whereNotNull('parent_use_started_at')->update([
            'parent_use_started_at' => null,
            'parent_use_until' => null,
            'parent_use_by' => null,
        ]);

        return $changed;
    }

    /** Data premium untuk aplikasi orang tua. */
    public function premiumPayload(): array
    {
        $sub = $this->latestEntitledSubscription();

        return [
            'active' => $this->isPremium(),
            'until' => $this->premium_until?->toIso8601String(),
            'source' => $this->premiumSource(),
            'auto_renewing' => (bool) $sub?->auto_renewing,
            'product_id' => $sub?->product_id,
        ];
    }

    public function head(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** Kode undangan 8 karakter tanpa huruf/angka yang mudah tertukar (0/O, 1/I). */
    public static function generateInviteCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (static::where('invite_code', $code)->exists());

        return $code;
    }
}
