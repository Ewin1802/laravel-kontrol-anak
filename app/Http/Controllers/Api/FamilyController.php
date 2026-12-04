<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Family;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FamilyController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $family = $request->user()->family->load(['members', 'children']);

        return response()->json([
            'family' => [
                'id' => $family->id,
                'name' => $family->name,
                'invite_code' => $family->invite_code,
                'head_user_id' => $family->head_user_id,
                'members' => $family->members->map(fn (User $m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'photo_url' => $m->photo_url,
                    'is_head' => (int) $m->id === (int) $family->head_user_id,
                ])->values(),
                'children_count' => $family->children->count(),
            ],
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $this->ensureHead($request);
        $data = $request->validate(['name' => ['required', 'string', 'max:100']]);
        $request->user()->family->update($data);

        return $this->show($request);
    }

    /** Buat kode undangan baru; kode lama otomatis tidak berlaku. */
    public function regenerateInvite(Request $request): JsonResponse
    {
        $this->ensureHead($request);
        $family = $request->user()->family;
        $family->update(['invite_code' => Family::generateInviteCode()]);

        return response()->json(['invite_code' => $family->invite_code]);
    }

    /** Kepala keluarga mengeluarkan anggota (misalnya salah undang). */
    public function removeMember(Request $request, User $member): JsonResponse
    {
        $this->ensureHead($request);
        $family = $request->user()->family;

        abort_unless((int) $member->family_id === (int) $family->id, 404);
        abort_if((int) $member->id === (int) $family->head_user_id, 422, 'Kepala keluarga tidak bisa dikeluarkan.');

        $member->tokens()->delete();
        $member->update(['family_id' => null]);

        return response()->json(['message' => 'Anggota dikeluarkan dari keluarga.']);
    }

    private function ensureHead(Request $request): void
    {
        abort_unless($request->user()->isHeadOfFamily(), 403, 'Hanya kepala keluarga yang dapat melakukan ini.');
    }
}
