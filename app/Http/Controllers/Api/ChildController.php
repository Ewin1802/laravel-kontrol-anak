<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Support\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $children = Child::where('family_id', $request->user()->family_id)
            ->with(['devices' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        return response()->json(['children' => $children]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['family_id'] = $request->user()->family_id;

        if ($request->hasFile('photo')) {
            $data['photo_path'] = PhotoStorage::store($request->file('photo'), 'children');
        }
        unset($data['photo']);

        $child = Child::create($data);

        return response()->json(['child' => $child->load('devices')], 201);
    }

    public function show(Request $request, Child $child): JsonResponse
    {
        $this->ensureSameFamily($request, $child);

        return response()->json(['child' => $child->load('devices')]);
    }

    public function update(Request $request, Child $child): JsonResponse
    {
        $this->ensureSameFamily($request, $child);
        $data = $this->validated($request, true);

        if ($request->hasFile('photo')) {
            PhotoStorage::delete($child->photo_path);
            $data['photo_path'] = PhotoStorage::store($request->file('photo'), 'children');
        }
        unset($data['photo']);

        $child->update($data);

        return response()->json(['child' => $child->fresh('devices')]);
    }

    /** Menghapus anak juga menghapus semua perangkatnya; hanya kepala keluarga. */
    public function destroy(Request $request, Child $child): JsonResponse
    {
        $this->ensureSameFamily($request, $child);
        abort_unless($request->user()->isHeadOfFamily(), 403, 'Hanya kepala keluarga yang dapat menghapus data anak.');

        foreach ($child->devices as $device) {
            $device->tokens()->delete();
        }
        PhotoStorage::delete($child->photo_path);
        $child->delete();

        return response()->json(['message' => 'Data anak dihapus.']);
    }

    private function validated(Request $request, bool $partial = false): array
    {
        $req = $partial ? 'sometimes' : 'required';
        $year = (int) now()->format('Y');

        return $request->validate([
            'name' => [$req, 'string', 'max:100'],
            'birth_year' => ['nullable', 'integer', 'between:'.($year - 25).','.$year],
            'daily_limit_minutes' => ['sometimes', 'integer', 'between:0,1440'],
            'photo' => ['nullable', ...PhotoStorage::RULES],
        ], PhotoStorage::MESSAGES);
    }

    private function ensureSameFamily(Request $request, Child $child): void
    {
        abort_unless((int) $child->family_id === (int) $request->user()->family_id, 404);
    }
}
