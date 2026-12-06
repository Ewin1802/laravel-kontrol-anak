<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\TimeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceStatusController extends Controller
{
    /**
     * Dipanggil berkala oleh HP anak.
     * Status: pending | approved | released. (Ditolak/dicabut -> token dihapus -> 401.)
     */
    public function status(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();
        $device->forceFill(['last_seen_at' => now()])->save();

        // Tanggal menurut jam HP anak (?date=YYYY-MM-DD), untuk jatah dan bonus hari itu.
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $request->query('date', now()->toDateString());

        $payload = [
            'status' => $device->status,
            'release_requested' => $device->hasReleaseRequest(),
        ];

        if ($device->isApproved()) {
            $child = $device->child;
            $limitToday = $child->effectiveLimitOn($date);
            $bonus = max(0, $limitToday - $child->daily_limit_minutes);
            $payload['child'] = [
                'id' => $child->id,
                'name' => $child->name,
                'photo_url' => $child->photo_url,
                // Jatah efektif hari ini (batas + tambahan/reset yang disetujui).
                'daily_limit_minutes' => $limitToday,
                'base_limit_minutes' => $child->daily_limit_minutes,
                // auto | free | locked (diatur orang tua)
                // Tanpa Premium selalu "auto".
                'time_mode' => $child->effectiveTimeMode(),
                'bonus_minutes' => $bonus,
                // Jatah digabung: menit dari HP anak yang lain hari ini.
                'others_minutes' => $child->totalUsageOn($date, $device->id),
            ];
            $payload['parent_use'] = $device->parentUseForAgent();

            // Permintaan tambahan waktu terakhir hari ini (untuk ditampilkan di HP anak).
            $latest = TimeRequest::where('child_id', $child->id)
                ->where('kind', TimeRequest::KIND_REQUEST)
                ->whereDate('request_date', $date)
                ->where('status', '!=', TimeRequest::STATUS_CANCELLED)
                ->latest('id')
                ->first();
            $payload['time_request'] = $latest?->toAgentArray();
            $payload['time_requests_left'] = max(0, TimeRequest::MAX_PER_DAY - TimeRequest::where('child_id', $child->id)
                ->where('kind', TimeRequest::KIND_REQUEST)
                ->whereDate('request_date', $date)
                ->where('status', '!=', TimeRequest::STATUS_CANCELLED)
                ->count());
        }

        // Sudah dilepas: kabari aplikasi sekali, lalu token perangkat dihapus.
        if ($device->status === Device::STATUS_RELEASED) {
            $device->tokens()->delete();
        }

        return response()->json($payload);
    }

    /** Laporan rutin dari perangkat yang sudah disetujui. */
    public function heartbeat(Request $request): JsonResponse
    {
        $data = $request->validate([
            'battery_level' => ['nullable', 'integer', 'between:0,100'],
            'fcm_token' => ['nullable', 'string', 'max:4096'],
            'app_version' => ['nullable', 'string', 'max:20'],
        ]);

        $request->user()->forceFill(array_filter($data, fn ($v) => $v !== null) + ['last_seen_at' => now()])->save();

        return response()->json(['ok' => true, 'server_time' => now()->toIso8601String()]);
    }

    /**
     * Anak meminta keluar dari mode anak.
     * - Masih "pending" (belum disetujui): langsung dilepas, karena kontrol belum aktif.
     * - Sudah "approved": menunggu persetujuan kepala keluarga.
     */
    public function requestRelease(Request $request): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        if ($device->isPending()) {
            $device->update(['status' => Device::STATUS_RELEASED, 'released_at' => now()]);
            $device->tokens()->delete();

            return response()->json(['status' => Device::STATUS_RELEASED, 'release_requested' => false]);
        }

        abort_unless($device->isApproved(), 422, 'Perangkat tidak dalam mode anak.');

        $device->update([
            'release_requested_at' => now(),
            'release_reason' => $data['reason'] ?? null,
        ]);

        return response()->json([
            'status' => $device->status,
            'release_requested' => true,
            'message' => 'Permintaan dikirim. Menunggu persetujuan kepala keluarga.',
        ]);
    }

    /** Anak membatalkan permintaan keluarnya sendiri. */
    public function cancelRelease(Request $request): JsonResponse
    {
        $device = $request->user();
        $device->update(['release_requested_at' => null, 'release_reason' => null]);

        return response()->json(['status' => $device->status, 'release_requested' => false]);
    }
}
