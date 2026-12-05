<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppUsage extends Model
{
    protected $fillable = ['device_id', 'child_id', 'usage_date', 'package_name', 'app_name', 'minutes', 'parent_minutes', 'counted'];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'minutes' => 'integer',
            'parent_minutes' => 'integer',
            'counted' => 'boolean',
        ];
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class);
    }
}
