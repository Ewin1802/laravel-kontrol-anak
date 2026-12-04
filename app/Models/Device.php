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
    ];

    protected $hidden = ['fcm_token', 'android_id'];

    protected function casts(): array
    {
        return [
            'approved_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'release_requested_at' => 'datetime',
            'released_at' => 'datetime',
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

    public function hasReleaseRequest(): bool
    {
        return $this->isApproved() && $this->release_requested_at !== null;
    }
}
