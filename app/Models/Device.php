<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Perangkat anak. Memakai token Sanctum sendiri (bukan token orang tua),
 * sehingga HP anak hanya bisa mengakses data perangkatnya sendiri.
 */
class Device extends Authenticatable
{
    use HasApiTokens;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REVOKED = 'revoked';
    /** Sudah keluar dari mode anak atas persetujuan kepala keluarga. */
    public const STATUS_RELEASED = 'released';

    protected $fillable = [
        'family_id', 'child_id', 'name', 'manufacturer', 'model', 'android_id',
        'os_version', 'app_version', 'status', 'approved_by', 'approved_at',
        'rejected_reason', 'fcm_token', 'battery_level', 'last_seen_at',
        'release_requested_at', 'release_reason', 'released_at', 'released_by',
        'parent_use_started_at', 'parent_use_until', 'parent_use_by',
    ];

    protected $appends = ['parent_use_active'];

    protected $hidden = ['fcm_token', 'android_id'];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'release_requested_at' => 'datetime',
            'released_at' => 'datetime',
            'parent_use_started_at' => 'datetime',
            'parent_use_until' => 'datetime',
            'battery_level' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** HP sedang dipakai orang tua (belum dimatikan dan belum lewat batas waktunya). */
    public function isParentUseActive(): bool
    {
        return $this->parent_use_started_at !== null
            && ($this->parent_use_until === null || $this->parent_use_until->isFuture())
            // Fitur Premium: tanpa Premium aktif, HP kembali mengikuti aturan anak.
            && (bool) $this->family?->isPremium();
    }

    public function getParentUseActiveAttribute(): bool
    {
        return $this->isParentUseActive();
    }

    /** Dikirim ke agen HP anak. until_ms = 0 berarti sampai dimatikan. */
    public function parentUseForAgent(): array
    {
        $active = $this->isParentUseActive();

        return [
            'active' => $active,
            'until' => $active ? $this->parent_use_until?->toIso8601String() : null,
            'until_ms' => $active && $this->parent_use_until ? $this->parent_use_until->getTimestampMs() : 0,
        ];
    }

    public function hasReleaseRequest(): bool
    {
        return $this->isApproved() && $this->release_requested_at !== null;
    }
}
