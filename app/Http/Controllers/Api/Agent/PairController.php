<?php

namespace App\Http\Controllers\Api\Agent;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\PairingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Dipanggil oleh aplikasi agen di HP anak (tanpa login).
 * Perangkat selalu masuk berstatus "pending" sampai kepala keluarga menyetujui.
 */
class PairController extends Controller
{
    public function pair(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'digits:6'],
            'name' => ['required', 'string', 'max:100'],
            'manufacturer' => ['nullable', 'string', 'max:60'],
            'model' => ['nullable', 'string', 'max:100'],
            'android_id' => ['required', 'string', 'max:64'],
            'os_version' => ['nullable', 'string', 'max:20'],
            'app_version' => ['nullable', 'string', 'max:20'],
            'fcm_token' => ['nullable', 'string', 'max:4096'],
        ]);

        [$device, $token] = DB::transaction(function () use ($data) {
            $pairing = PairingCode::usable()
                ->where('code', $data['code'])
                ->lockForUpdate()
                ->first();

            if (! $pairing) {
                throw ValidationException::withMessages(['code' => 'Kode salah atau sudah kedaluwarsa.']);
            }

            $pairing->update(['used_at' => now()]);

            // Pemasangan ulang di HP yang sama memakai baris yang sama,
            // tetapi statusnya kembali "pending" dan token lama dihapus.
            $device = Device::firstOrNew([
                'family_id' => $pairing->family_id,
                'android_id' => $data['android_id'],
            ]);
            if ($device->exists) {
                $device->tokens()->delete();
            }

            $device->fill([
                'child_id' => $pairing->child_id,
                'name' => $data['name'],
                'manufacturer' => $data['manufacturer'] ?? null,
                'model' => $data['model'] ?? null,
                'os_version' => $data['os_version'] ?? null,
                'app_version' => $data['app_version'] ?? null,
                'fcm_token' => $data['fcm_token'] ?? null,
                'status' => Device::STATUS_PENDING,
                'approved_by' => null,
                'approved_at' => null,
                'rejected_reason' => null,
                'last_seen_at' => now(),
            ])->save();

            $token = $device->createToken('agent', ['device'])->plainTextToken;

            return [$device, $token];
        });

        return response()->json([
            'message' => 'Perangkat terdaftar. Menunggu persetujuan kepala keluarga.',
            'device_token' => $token,
            'device' => [
                'id' => $device->id,
                'status' => $device->status,
                'child' => $device->child()->value('name'),
            ],
        ], 201);
    }
}
