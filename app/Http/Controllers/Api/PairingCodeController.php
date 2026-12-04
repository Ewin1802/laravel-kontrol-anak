<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\PairingCode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PairingCodeController extends Controller
{
    /** Orang tua membuat kode 6 digit untuk menyambungkan HP/tablet ke seorang anak. */
    public function store(Request $request, Child $child): JsonResponse
    {
        abort_unless((int) $child->family_id === (int) $request->user()->family_id, 404);

        // Kode lama untuk anak ini dibatalkan supaya hanya satu yang berlaku.
        PairingCode::where('child_id', $child->id)->usable()->update(['expires_at' => now()]);

        $pairing = PairingCode::create([
            'family_id' => $child->family_id,
            'child_id' => $child->id,
            'created_by' => $request->user()->id,
            'code' => PairingCode::generateCode(),
            'expires_at' => now()->addMinutes(PairingCode::VALID_MINUTES),
        ]);

        return response()->json([
            'code' => $pairing->code,
            'expires_at' => $pairing->expires_at->toIso8601String(),
            'valid_minutes' => PairingCode::VALID_MINUTES,
        ], 201);
    }
}
