<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Child;
use App\Models\Device;
use App\Models\Family;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $parents = User::where('role', User::ROLE_PARENT);

        $stats = [
            'parents' => (clone $parents)->count(),
            'parents_today' => (clone $parents)->whereDate('created_at', today())->count(),
            'suspended' => (clone $parents)->where('status', User::STATUS_SUSPENDED)->count(),
            'families' => Family::count(),
            'premium' => Family::where('premium_until', '>', now())->count(),
            'children' => Child::count(),
            'devices_approved' => Device::where('status', Device::STATUS_APPROVED)->count(),
            'devices_pending' => Device::where('status', Device::STATUS_PENDING)->count(),
            'devices_online' => Device::where('status', Device::STATUS_APPROVED)
                ->where('last_seen_at', '>=', now()->subMinutes(15))->count(),
        ];

        $latestUsers = User::where('role', User::ROLE_PARENT)->with('family')->latest()->take(8)->get();
        $pendingDevices = Device::where('status', Device::STATUS_PENDING)
            ->with(['child:id,name', 'family:id,name'])->latest()->take(8)->get();

        return view('admin.dashboard', compact('stats', 'latestUsers', 'pendingDevices'));
    }
}
