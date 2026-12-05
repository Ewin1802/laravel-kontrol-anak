<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeRequest extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_CANCELLED = 'cancelled';

    /** Anak meminta. */
    public const KIND_REQUEST = 'request';
    /** Orang tua langsung menambah waktu. */
    public const KIND_GRANT = 'grant';
    /** Orang tua mereset hitungan hari ini. */
    public const KIND_RESET = 'reset';

    /** Pilihan menit yang boleh diminta anak. */
    public const ALLOWED_MINUTES = [15, 30, 60];

    /** Maksimal permintaan per anak per hari (termasuk yang ditolak). */
    public const MAX_PER_DAY = 3;

    protected $fillable = [
        'family_id', 'child_id', 'device_id', 'kind', 'request_date', 'minutes', 'reason', 'used_minutes',
        'status', 'granted_minutes', 'floor_minutes', 'decided_by', 'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'request_date' => 'date:Y-m-d',
            'minutes' => 'integer',
            'granted_minutes' => 'integer',
            'used_minutes' => 'integer',
            'floor_minutes' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /** Bentuk ringkas untuk dikirim ke HP anak. */
    public function toAgentArray(): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'minutes' => $this->minutes,
            'granted_minutes' => $this->granted_minutes,
            'created_at' => $this->created_at?->toIso8601String(),
            'decided_at' => $this->decided_at?->toIso8601String(),
        ];
    }
}
