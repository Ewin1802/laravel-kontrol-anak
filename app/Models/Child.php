<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Child extends Model
{
    protected $table = 'children';

    protected $fillable = ['family_id', 'name', 'birth_year', 'photo_path', 'daily_limit_minutes'];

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

    /** Menit tambahan yang sudah disetujui untuk tanggal tertentu (Y-m-d). */
    public function bonusMinutesOn(string $date): int
    {
        return (int) $this->timeRequests()
            ->whereDate('request_date', $date)
            ->where('status', TimeRequest::STATUS_APPROVED)
            ->sum('granted_minutes');
    }

    /** Jatah hari itu = batas harian + tambahan yang disetujui (maks. 24 jam). */
    public function effectiveLimitOn(string $date): int
    {
        return min(1440, $this->daily_limit_minutes + $this->bonusMinutesOn($date));
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
