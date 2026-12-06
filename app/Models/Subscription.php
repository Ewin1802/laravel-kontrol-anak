<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    /** Status Google Play yang masih memberi akses Premium (bila belum lewat expires_at). */
    public const ENTITLED_STATES = [
        'SUBSCRIPTION_STATE_ACTIVE',
        'SUBSCRIPTION_STATE_IN_GRACE_PERIOD',
        // Dibatalkan tetapi masa yang sudah dibayar belum habis.
        'SUBSCRIPTION_STATE_CANCELED',
    ];

    protected $fillable = [
        'family_id', 'user_id', 'product_id', 'purchase_token', 'token_hash', 'linked_purchase_token',
        'order_id', 'state', 'expires_at', 'auto_renewing', 'acknowledged', 'test_purchase', 'raw', 'verified_at',
    ];

    protected $hidden = ['purchase_token', 'linked_purchase_token', 'raw'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'auto_renewing' => 'boolean',
            'acknowledged' => 'boolean',
            'test_purchase' => 'boolean',
            'raw' => 'array',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isEntitled(): bool
    {
        return in_array($this->state, self::ENTITLED_STATES, true)
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /** Label singkat untuk panel admin. */
    public function stateLabel(): string
    {
        return match ($this->state) {
            'SUBSCRIPTION_STATE_ACTIVE' => 'Aktif',
            'SUBSCRIPTION_STATE_IN_GRACE_PERIOD' => 'Masa tenggang',
            'SUBSCRIPTION_STATE_ON_HOLD' => 'Ditahan (gagal bayar)',
            'SUBSCRIPTION_STATE_PAUSED' => 'Dijeda',
            'SUBSCRIPTION_STATE_CANCELED' => 'Dibatalkan',
            'SUBSCRIPTION_STATE_EXPIRED' => 'Berakhir',
            'SUBSCRIPTION_STATE_PENDING' => 'Menunggu pembayaran',
            default => $this->state,
        };
    }
}
