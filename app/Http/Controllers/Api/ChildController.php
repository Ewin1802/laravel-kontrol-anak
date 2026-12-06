<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AppUsage;
use App\Models\Child;
use App\Models\Device;
use App\Support\PhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Collection;

class ChildController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $children = Child::where('family_id', $request->user()->family_id)
            ->with(['devices' => fn ($q) => $q->orderBy('name')])
            ->orderBy('name')
            ->get();

        $this->attachUsage($children, $this->usageDate($request));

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
        $child->load('devices');
        $this->attachUsage(collect([$child]), $this->usageDate($request));

        return response()->json(['child' => $child]);
    }

    public function update(Request $request, Child $child): JsonResponse
    {
        $this->ensureSameFamily($request, $child);
        $data = $this->validated($request, true);

        // Kunci dan Bebas adalah fitur SafeKid Premium.
        if (isset($data['time_mode']) && $data['time_mode'] !== Child::MODE_AUTO
            && ! $request->user()->family?->isPremium()) {
            return response()->json([
                'message' => 'Mode Kunci dan Bebas adalah fitur SafeKid Premium. Berlangganan untuk memakainya.',
                'code' => 'premium_required',
            ], 402);
        }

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
            'time_mode' => ['sometimes', Rule::in(Child::MODES)],
            'photo' => ['nullable', ...PhotoStorage::RULES],
        ], PhotoStorage::MESSAGES);
    }

    /** Tanggal "hari ini" menurut HP orang tua (?date=YYYY-MM-DD), bawaan: tanggal server. */
    private function usageDate(Request $request): string
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        return $request->query('date', now()->toDateString());
    }

    /**
     * Tambahkan pemakaian hari itu:
     * - child.usage_today_minutes : total yang memotong jatah (counted)
     * - child.top_apps            : 5 aplikasi terlama (semua perangkat anak itu)
     * - device.usage_today_minutes: total counted per perangkat
     */
    private function attachUsage(Collection $children, string $date): void
    {
        $usages = AppUsage::whereIn('child_id', $children->pluck('id'))
            ->whereDate('usage_date', $date)
            ->get();

        foreach ($children as $child) {
            // Hanya perangkat yang masih aktif. Pemakaian HP yang sudah dilepas tetap tersimpan,
            // tetapi tidak dihitung ke jatah hari ini.
            $activeIds = $child->devices->where('status', Device::STATUS_APPROVED)->pluck('id')->all();
            $rows = $usages->where('child_id', $child->id)->whereIn('device_id', $activeIds);

            $limitToday = $child->effectiveLimitOn($date);
            // Mode yang benar-benar berlaku (tanpa Premium selalu Otomatis).
            $child->setAttribute('time_mode', $child->effectiveTimeMode());
            $child->setAttribute('usage_date', $date);
            $child->setAttribute('bonus_today_minutes', max(0, $limitToday - $child->daily_limit_minutes));
            $child->setAttribute('limit_today_minutes', $limitToday);
            // Jatah digabung: "terpakai" = jumlah semua HP anak yang aktif.
            $child->setAttribute('usage_today_minutes', (int) $rows->where('counted', true)->sum('minutes'));
            $child->setAttribute('top_apps', $rows
                ->groupBy('package_name')
                ->map(fn ($g) => [
                    'package' => $g->first()->package_name,
                    'name' => $g->first()->app_name ?? $g->first()->package_name,
                    'minutes' => (int) $g->sum('minutes'),
                    'counted' => (bool) $g->first()->counted,
                ])
                ->sortByDesc('minutes')
                ->take(5)
                ->values());

            foreach ($child->devices as $device) {
                $device->setAttribute('usage_today_minutes', (int) $rows
                    ->where('device_id', $device->id)
                    ->where('counted', true)
                    ->sum('minutes'));
                // Menit saat HP ini dipakai orang tua (tidak memotong jatah).
                $device->setAttribute('parent_today_minutes', (int) $usages
                    ->where('device_id', $device->id)
                    ->sum('parent_minutes'));
            }
        }
    }

    private function ensureSameFamily(Request $request, Child $child): void
    {
        abort_unless((int) $child->family_id === (int) $request->user()->family_id, 404);
    }
}
