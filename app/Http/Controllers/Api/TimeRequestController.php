<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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

        $timeRequest->update([
            'status' => TimeRequest::STATUS_APPROVED,
            'granted_minutes' => $data['minutes'] ?? $timeRequest->minutes,
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return response()->json([
            'message' => 'Tambahan '.$timeRequest->granted_minutes.' menit disetujui.',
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

    private function authorizeFamily(Request $request, TimeRequest $timeRequest): void
    {
        abort_unless((int) $timeRequest->family_id === (int) $request->user()->family_id, 404);
    }
}
