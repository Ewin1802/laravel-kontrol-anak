<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Perangkat anak dari sisi orang tua.
 * Semua anggota keluarga bisa melihat; hanya KEPALA KELUARGA yang bisa
 * menyetujui, menolak, atau mencabut perangkat.
 */
class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in([
                Device::STATUS_PENDING, Device::STATUS_APPROVED, Device::STATUS_REJECTED,
                Device::STATUS_REVOKED, Device::STATUS_RELEASED,
            ])],
            'release_requested' => ['nullable', 'boolean'],
        ]);

        $devices = Device::where('family_id', $request->user()->family_id)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->boolean('release_requested'), fn ($q) => $q
                ->where('status', Device::STATUS_APPROVED)
                ->whereNotNull('release_requested_at'))
            ->with('child:id,name')
            ->latest()
            ->get();

        return response()->json(['devices' => $devices]);
    }

    public function approve(Request $request, Device $device): JsonResponse
    {
        $this->authorizeHead($request, $device);
        abort_unless($device->isPending(), 422, 'Hanya perangkat berstatus menunggu yang bisa disetujui.');

        $device->update([
            'status' => Device::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'rejected_reason' => null,
        ]);

        return response()->json(['message' => 'Perangkat disetujui.', 'device' => $device->load('child:id,name')]);
    }

    public function reject(Request $request, Device $device): JsonResponse
    {
        $this->authorizeHead($request, $device);
        abort_unless($device->isPending(), 422, 'Hanya perangkat berstatus menunggu yang bisa ditolak.');
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        $device->tokens()->delete();
        $device->update(['status' => Device::STATUS_REJECTED, 'rejected_reason' => $data['reason'] ?? null]);

        return response()->json(['message' => 'Perangkat ditolak.']);
    }

    /** Cabut perangkat yang sudah disetujui (misalnya HP hilang atau dijual). */
    public function revoke(Request $request, Device $device): JsonResponse
    {
        $this->authorizeHead($request, $device);
        abort_unless($device->isApproved(), 422, 'Hanya perangkat aktif yang bisa dicabut.');

        $device->tokens()->delete();
        $device->update(['status' => Device::STATUS_REVOKED]);

        return response()->json(['message' => 'Akses perangkat dicabut.']);
    }

    /** Setujui permintaan anak untuk keluar dari mode anak di perangkat ini. */
    public function approveRelease(Request $request, Device $device): JsonResponse
    {
        $this->authorizeHead($request, $device);
        abort_unless($device->hasReleaseRequest(), 422, 'Tidak ada permintaan keluar dari perangkat ini.');

        // Token TIDAK dihapus di sini: HP anak perlu satu kali lagi memanggil
        // /agent/status untuk mengetahui statusnya "released", lalu token dihapus di sana.
        $device->update([
            'status' => Device::STATUS_RELEASED,
            'released_at' => now(),
            'released_by' => $request->user()->id,
            'release_requested_at' => null,
        ]);

        return response()->json(['message' => 'Perangkat dikeluarkan dari mode anak.']);
    }

    public function rejectRelease(Request $request, Device $device): JsonResponse
    {
        $this->authorizeHead($request, $device);
        abort_unless($device->hasReleaseRequest(), 422, 'Tidak ada permintaan keluar dari perangkat ini.');

        $device->update(['release_requested_at' => null, 'release_reason' => null]);

        return response()->json(['message' => 'Permintaan keluar ditolak. Perangkat tetap dalam mode anak.']);
    }

    /**
     * "Dipakai orang tua" untuk satu HP: HP itu tidak dikunci dan pemakaiannya tidak
     * memotong jatah anak. HP anak yang lain tetap mengikuti mode anak.
     * action=start dengan minutes 30/60/120 (atau kosong = sampai dimatikan); action=stop.
     * Boleh dilakukan semua orang tua dalam keluarga.
     */
    public function parentUse(Request $request, Device $device): JsonResponse
    {
        abort_unless((int) $device->family_id === (int) $request->user()->family_id, 404);
        abort_unless($device->isApproved(), 422, 'HP ini belum aktif sebagai HP anak.');

        $data = $request->validate([
            'action' => ['required', Rule::in(['start', 'stop'])],
            'minutes' => ['nullable', 'integer', Rule::in([30, 60, 120])],
        ]);

        if ($data['action'] === 'start' && ! $request->user()->family?->isPremium()) {
            return response()->json([
                'message' => '"Dipakai orang tua" adalah fitur SafeKid Premium. Berlangganan untuk memakainya.',
                'code' => 'premium_required',
            ], 402);
        }

        if ($data['action'] === 'stop') {
            $device->update(['parent_use_started_at' => null, 'parent_use_until' => null, 'parent_use_by' => null]);

            return response()->json([
                'message' => "{$device->name} kembali mengikuti aturan anak.",
                'device' => $device->fresh(),
            ]);
        }

        $minutes = $data['minutes'] ?? null;
        $device->update([
            'parent_use_started_at' => now(),
            'parent_use_until' => $minutes ? now()->addMinutes($minutes) : null,
            'parent_use_by' => $request->user()->id,
        ]);

        return response()->json([
            'message' => $minutes
                ? "{$device->name} dipakai orang tua selama {$minutes} menit."
                : "{$device->name} dipakai orang tua sampai dimatikan.",
            'device' => $device->fresh(),
        ]);
    }

    private function authorizeHead(Request $request, Device $device): void
    {
        abort_unless((int) $device->family_id === (int) $request->user()->family_id, 404);
        abort_unless($request->user()->isHeadOfFamily(), 403, 'Hanya kepala keluarga yang dapat menyetujui perangkat anak.');
    }
}
