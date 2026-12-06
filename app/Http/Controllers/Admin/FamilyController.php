<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(Request $request): View
    {
        $families = Family::with('head')
            ->withCount(['members', 'children', 'devices'])
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->when($request->premium === '1', fn ($query) => $query->where('premium_until', '>', now()))
            ->when($request->premium === '0', fn ($query) => $query->where(fn ($w) => $w->whereNull('premium_until')->orWhere('premium_until', '<=', now())))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.families.index', compact('families'));
    }

    public function show(Family $family): View
    {
        $family->load(['head', 'members', 'children.devices.approver', 'subscriptions' => fn ($q) => $q->latest()->with('user')]);

        return view('admin.families.show', compact('family'));
    }

    /** Beri SafeKid Premium gratis (penguji, keluarga sendiri, promo). Tidak menerima uang di luar Google. */
    public function grantPremium(Request $request, Family $family): RedirectResponse
    {
        $data = $request->validate([
            'days' => ['required', 'integer', 'in:7,30,90,365'],
            'note' => ['nullable', 'string', 'max:160'],
        ]);

        $base = $family->admin_premium_until && $family->admin_premium_until->isFuture()
            ? $family->admin_premium_until
            : now();
        $family->forceFill([
            'admin_premium_until' => $base->copy()->addDays((int) $data['days']),
            'admin_premium_note' => $data['note'] ?? null,
        ])->save();
        $family->recalculatePremium();

        return back()->with('status', "Premium gratis {$data['days']} hari diberikan ke {$family->name}.");
    }

    /** Cabut pemberian admin. Langganan Google Play (bila ada) tetap berlaku. */
    public function revokePremium(Family $family): RedirectResponse
    {
        $family->forceFill(['admin_premium_until' => null, 'admin_premium_note' => null])->save();
        $family->recalculatePremium();

        return back()->with('status', $family->isPremium()
            ? 'Pemberian admin dicabut. Keluarga ini masih premium dari langganan Google Play.'
            : 'Pemberian admin dicabut. Keluarga ini kembali ke fitur gratis.');
    }
}
