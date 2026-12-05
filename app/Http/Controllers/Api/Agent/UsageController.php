<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Models\AppUsage;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UsageController extends Controller
{
    /**
     * Agen mengirim total pemakaian hari ini per aplikasi (angka kumulatif, bukan tambahan).
     * Dikirim ulang berkala; baris yang sama ditimpa.
     */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:-2 days', 'before_or_equal:+1 day'],
            'battery_level' => ['nullable', 'integer', 'between:0,100'],
            'apps' => ['present', 'array', 'max:200'],
            'apps.*.package' => ['required', 'string', 'max:150'],
            'apps.*.name' => ['nullable', 'string', 'max:100'],
            'apps.*.minutes' => ['required', 'integer', 'between:0,1440'],
            'apps.*.counted' => ['sometimes', 'boolean'],
        ]);

        /** @var Device $device */
        $device = $request->user();
        $now = now();

        $rows = collect($data['apps'])
            ->filter(fn ($a) => $a['minutes'] > 0)
            ->map(fn ($a) => [
                'device_id' => $device->id,
                'child_id' => $device->child_id,
                'usage_date' => $data['date'],
                'package_name' => $a['package'],
                'app_name' => isset($a['name']) ? mb_substr($a['name'], 0, 100) : null,
                'minutes' => $a['minutes'],
                'counted' => $a['counted'] ?? true,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            ->values()
            ->all();

        DB::transaction(function () use ($rows) {
            if ($rows !== []) {
                AppUsage::upsert(
                    $rows,
                    ['device_id', 'usage_date', 'package_name'],
                    ['app_name', 'minutes', 'counted', 'updated_at']
                );
            }
        });

        $device->forceFill(array_filter([
            'last_seen_at' => $now,
            'battery_level' => $data['battery_level'] ?? null,
        ], fn ($v) => $v !== null))->save();

        return response()->json([
            'ok' => true,
            // Jatah efektif hari itu (batas + tambahan waktu yang disetujui).
            'daily_limit_minutes' => $device->child->effectiveLimitOn($data['date']),
            'time_mode' => $device->child->time_mode ?? 'auto',
        ]);
    }
}
