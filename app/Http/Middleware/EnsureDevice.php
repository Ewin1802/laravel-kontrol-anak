<?php

namespace App\Http\Middleware;

use App\Models\Device;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Hanya token perangkat anak. Pakai parameter "approved" untuk endpoint
 * yang baru boleh diakses setelah kepala keluarga menyetujui perangkat:
 *   ->middleware('device:approved')
 */
class EnsureDevice
{
    public function handle(Request $request, Closure $next, ?string $requirement = null): Response
    {
        $device = $request->user();

        if (! $device instanceof Device) {
            return response()->json(['message' => 'Endpoint ini khusus perangkat anak.'], 403);
        }

        if ($requirement === 'approved' && ! $device->isApproved()) {
            return response()->json([
                'message' => 'Perangkat belum disetujui kepala keluarga.',
                'status' => $device->status,
            ], 403);
        }

        return $next($request);
    }
}
