<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Admin hanya memantau perangkat. Persetujuan tetap di tangan kepala keluarga;
 * admin hanya bisa mencabut perangkat bila ada penyalahgunaan.
 */
class DeviceController extends Controller
{
    public function index(Request $request): View
    {
        $devices = Device::with(['child:id,name', 'family:id,name', 'approver:id,name'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('model', 'like', "%{$q}%")
                    ->orWhere('manufacturer', 'like', "%{$q}%"));
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.devices.index', compact('devices'));
    }

    public function revoke(Device $device): RedirectResponse
    {
        $device->tokens()->delete();
        $device->update(['status' => Device::STATUS_REVOKED]);

        return back()->with('status', "Akses perangkat {$device->name} dicabut.");
    }
}
