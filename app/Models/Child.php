<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Child extends Model
{
    protected $table = 'children';

    public const MODE_AUTO = 'auto';
    public const MODE_FREE = 'free';
    public const MODE_LOCKED = 'locked';
    public const MODES = [self::MODE_AUTO, self::MODE_FREE, self::MODE_LOCKED];

    protected $fillable = ['family_id', 'name', 'birth_year', 'photo_path', 'daily_limit_minutes', 'time_mode'];

    protected $hidden = ['photo_path'];

    protected $appends = ['photo_url'];

    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'daily_limit_minutes' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    /** Mode yang benar-benar berlaku: tanpa Premium, selalu Otomatis. */
    public function effectiveTimeMode(): string
    {
        $mode = $this->time_mode ?? self::MODE_AUTO;
        if ($mode !== self::MODE_AUTO && ! $this->family?->isPremium()) {
            return self::MODE_AUTO;
        }

        return $mode;
    }

    public function timeRequests(): HasMany
    {
        return $this->hasMany(TimeRequest::class);
    }

    /**
     * Jatah hari itu (menit), dihitung berurutan dari penyesuaian yang disetujui:
     *   jatah = max(jatah, pemakaian saat disetujui) + menit yang diberikan.
     * Jadi tambahan waktu selalu berlaku mulai dari pemakaian saat itu.
     */
    public function effectiveLimitOn(string $date): int
    {
        $limit = $this->daily_limit_minutes;

        $adjustments = $this->timeRequests()
            ->whereDate('request_date', $date)
            ->where('status', TimeRequest::STATUS_APPROVED)
            ->orderBy('decided_at')
            ->orderBy('id')
            ->get(['floor_minutes', 'granted_minutes']);

        foreach ($adjustments as $a) {
            $limit = max($limit, $a->floor_minutes) + $a->granted_minutes;
        }

        return min(1440, $limit);
    }

    /** Selisih jatah hari itu dengan batas harian (untuk ditampilkan sebagai "tambahan"). */
    public function bonusMinutesOn(string $date): int
    {
        return max(0, $this->effectiveLimitOn($date) - $this->daily_limit_minutes);
    }

    /**
     * Jatah digabung untuk semua HP anak: total menit yang memotong jatah dari semua
     * perangkat yang masih aktif (HP yang sudah dilepas tidak dihitung).
     * Waktu "Dipakai orang tua" tersimpan terpisah (parent_minutes), jadi tidak ikut.
     */
    public function totalUsageOn(string $date, ?int $exceptDeviceId = null): int
    {
        return (int) AppUsage::where('child_id', $this->id)
            ->whereIn('device_id', $this->devices()->where('status', Device::STATUS_APPROVED)->select('id'))
            ->when($exceptDeviceId, fn ($q) => $q->where('device_id', '!=', $exceptDeviceId))
            ->whereDate('usage_date', $date)
            ->where('counted', true)
            ->sum('minutes');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
