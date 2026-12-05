<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\TimeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Permintaan tambahan waktu dari sisi orang tua.
 * Semua orang tua di keluarga (bukan hanya kepala keluarga) boleh menyetujui atau menolak,
 * supaya anak cepat mendapat jawaban.
 */
class TimeRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'cancelled'])],
        ]);

        $items = TimeRequest::where('family_id', $request->user()->family_id)
            ->where('kind', TimeRequest::KIND_REQUEST)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->with(['child:id,name,daily_limit_minutes', 'device:id,name', 'decider:id,name'])
            ->latest()
            ->limit(50)
            ->get()
            ->map(fn (TimeRequest $t) => [
                'id' => $t->id,
                'status' => $t->status,
                'minutes' => $t->minutes,
                'granted_minutes' => $t->granted_minutes,
                'reason' => $t->reason,
                'used_minutes' => $t->used_minutes,
                'request_date' => $t->request_date?->toDateString(),
                'created_at' => $t->created_at?->toIso8601String(),
                'decided_at' => $t->decided_at?->toIso8601String(),
                'decided_by' => $t->decider?->name,
                'child' => $t->child ? ['id' => $t->child->id, 'name' => $t->child->name] : null,
                'device' => $t->device ? ['id' => $t->device->id, 'name' => $t->device->name] : null,
                // Jatah anak hari itu sebelum permintaan ini dijawab.
                'limit_today_minutes' => $t->child?->effectiveLimitOn($t->request_date->toDateString()),
            ]);

        return response()->json(['time_requests' => $items]);
    }

    /** Setujui. Boleh memberi lebih sedikit dari yang diminta (field minutes, opsional). */
    public function approve(Request $request, TimeRequest $timeRequest): JsonResponse
    {
        $this->authorizeFamily($request, $timeRequest);
        abort_unless($timeRequest->isPending(), 422, 'Permintaan ini sudah dijawab atau dibatalkan.');

        $data = $request->validate(['minutes' => ['nullable', 'integer', 'between:5,240']]);
        $date = $timeRequest->request_date->toDateString();

        // Tambahan berlaku mulai dari pemakaian saat ini (bukan dari batas awal).
        $floor = max((int) $timeRequest->used_minutes, $timeRequest->child->maxDeviceUsageOn($date));

        $timeRequest->update([
            'status' => TimeRequest::STATUS_APPROVED,
            'granted_minutes' => $data['minutes'] ?? $timeRequest->minutes,
            'floor_minutes' => min(1440, $floor),
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        // Memberi waktu saat HP dikunci = HP dibuka lagi (kembali ke mode Otomatis).
        $unlocked = $this->unlockIfLocked($timeRequest->child);

        return response()->json([
            'message' => 'Tambahan '.$timeRequest->granted_minutes.' menit disetujui.'.($unlocked ? ' Mode Kunci dimatikan.' : ''),
            'limit_today_minutes' => $timeRequest->child->effectiveLimitOn($timeRequest->request_date->toDateString()),
        ]);
    }

    public function reject(Request $request, TimeRequest $timeRequest): JsonResponse
    {
        $this->authorizeFamily($request, $timeRequest);
        abort_unless($timeRequest->isPending(), 422, 'Permintaan ini sudah dijawab atau dibatalkan.');

        $timeRequest->update([
            'status' => TimeRequest::STATUS_REJECTED,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return response()->json(['message' => 'Permintaan ditolak.']);
    }

    /**
     * Orang tua langsung mengatur waktu hari ini untuk seorang anak.
     * - action=grant : tambah N menit mulai dari pemakaian saat ini;
     * - action=reset : hitungan hari ini dimulai ulang, anak mendapat jatah penuh lagi.
     */
    public function adjust(Request $request, Child $child): JsonResponse
    {
        abort_unless((int) $child->family_id === (int) $request->user()->family_id, 404);

        $data = $request->validate([
            'action' => ['required', Rule::in(['grant', 'reset'])],
            'minutes' => ['required_if:action,grant', 'nullable', 'integer', 'between:5,240'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $date = $data['date'] ?? now()->toDateString();
        $floor = min(1440, $child->maxDeviceUsageOn($date));
        $isReset = $data['action'] === 'reset';
        $minutes = $isReset ? $child->daily_limit_minutes : (int) $data['minutes'];

        TimeRequest::create([
            'family_id' => $child->family_id,
            'child_id' => $child->id,
            'kind' => $isReset ? TimeRequest::KIND_RESET : TimeRequest::KIND_GRANT,
            'request_date' => $date,
            'minutes' => $minutes,
            'reason' => $isReset ? 'Reset waktu oleh orang tua' : 'Tambahan dari orang tua',
            'used_minutes' => $floor,
            'status' => TimeRequest::STATUS_APPROVED,
            'granted_minutes' => $minutes,
            'floor_minutes' => $floor,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        // Permintaan anak yang masih menunggu dianggap terjawab oleh tindakan ini.
        TimeRequest::where('child_id', $child->id)
            ->where('kind', TimeRequest::KIND_REQUEST)
            ->whereDate('request_date', $date)
            ->where('status', TimeRequest::STATUS_PENDING)
            ->update(['status' => TimeRequest::STATUS_CANCELLED]);

        $limit = $child->effectiveLimitOn($date);
        $unlocked = $this->unlockIfLocked($child);

        return response()->json([
            'message' => ($isReset
                ? "Waktu {$child->name} direset. Jatah {$minutes} menit dihitung mulai sekarang."
                : "{$child->name} mendapat tambahan {$minutes} menit.").($unlocked ? ' Mode Kunci dimatikan.' : ''),
            'used_minutes' => $floor,
            'limit_today_minutes' => $limit,
            'remaining_minutes' => max(0, $limit - $floor),
        ]);
    }

    private function authorizeFamily(Request $request, TimeRequest $timeRequest): void
    {
        abort_unless((int) $timeRequest->family_id === (int) $request->user()->family_id, 404);
    }

    /** Mode Kunci menimpa jatah, jadi saat orang tua memberi waktu, kunci dilepas ke mode Otomatis. */
    private function unlockIfLocked(Child $child): bool
    {
        if ($child->time_mode !== Child::MODE_LOCKED) {
            return false;
        }
        $child->update(['time_mode' => Child::MODE_AUTO]);

        return true;
    }
}
