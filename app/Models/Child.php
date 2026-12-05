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
     * Pemakaian terbesar di antara perangkat anak hari itu (menit yang memotong jatah),
     * dari laporan terakhir tiap perangkat.
     */
    public function maxDeviceUsageOn(string $date): int
    {
        // Hanya HP anak yang masih aktif. HP yang sudah dilepas (misalnya tablet yang kini
        // dipakai orang tua) tidak boleh ikut menentukan titik awal tambahan waktu.
        return (int) AppUsage::where('child_id', $this->id)
            ->whereIn('device_id', $this->devices()->where('status', Device::STATUS_APPROVED)->select('id'))
            ->whereDate('usage_date', $date)
            ->where('counted', true)
            ->selectRaw('device_id, SUM(minutes) as total')
            ->groupBy('device_id')
            ->get()
            ->max('total');
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
