<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\TimeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Dari HP anak: minta tambahan waktu, atau batalkan permintaan yang belum dijawab. */
class TimeRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'minutes' => ['required', 'integer', Rule::in(TimeRequest::ALLOWED_MINUTES)],
            'reason' => ['nullable', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:-1 day', 'before_or_equal:+1 day'],
            'used_minutes' => ['nullable', 'integer', 'between:0,1440'],
        ], [
            'minutes.in' => 'Pilih 15, 30, atau 60 menit.',
        ]);

        /** @var Device $device */
        $device = $request->user();

        $today = TimeRequest::where('child_id', $device->child_id)
            ->where('kind', TimeRequest::KIND_REQUEST)
            ->whereDate('request_date', $data['date']);

        if ((clone $today)->where('status', TimeRequest::STATUS_PENDING)->exists()) {
            throw ValidationException::withMessages([
                'minutes' => 'Masih ada permintaan yang menunggu jawaban orang tua.',
            ]);
        }

        $countToday = (clone $today)->where('status', '!=', TimeRequest::STATUS_CANCELLED)->count();
        if ($countToday >= TimeRequest::MAX_PER_DAY) {
            throw ValidationException::withMessages([
                'minutes' => 'Batas '.TimeRequest::MAX_PER_DAY.' permintaan hari ini sudah tercapai. Coba lagi besok.',
            ]);
        }

        $timeRequest = TimeRequest::create([
            'family_id' => $device->family_id,
            'child_id' => $device->child_id,
            'device_id' => $device->id,
            'kind' => TimeRequest::KIND_REQUEST,
            'request_date' => $data['date'],
            'minutes' => $data['minutes'],
            'reason' => $data['reason'] ?? null,
            'used_minutes' => $data['used_minutes'] ?? null,
            'status' => TimeRequest::STATUS_PENDING,
        ]);

        return response()->json([
            'message' => 'Permintaan dikirim. Menunggu jawaban orang tua.',
            'time_request' => $timeRequest->toAgentArray(),
            'requests_left_today' => TimeRequest::MAX_PER_DAY - $countToday - 1,
        ], 201);
    }

    public function cancel(Request $request, TimeRequest $timeRequest): JsonResponse
    {
        /** @var Device $device */
        $device = $request->user();
        abort_unless((int) $timeRequest->child_id === (int) $device->child_id, 404);
        abort_unless($timeRequest->isPending(), 422, 'Permintaan ini sudah dijawab.');

        $timeRequest->update(['status' => TimeRequest::STATUS_CANCELLED]);

        return response()->json(['message' => 'Permintaan dibatalkan.', 'time_request' => $timeRequest->toAgentArray()]);
    }
}
