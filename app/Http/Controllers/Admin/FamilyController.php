<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Family;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FamilyController extends Controller
{
    public function index(Request $request): View
    {
        $families = Family::with('head')
            ->withCount(['members', 'children', 'devices'])
            ->when($request->q, fn ($query, $q) => $query->where('name', 'like', "%{$q}%"))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.families.index', compact('families'));
    }

    public function show(Family $family): View
    {
        $family->load(['head', 'members', 'children.devices.approver']);

        return view('admin.families.show', compact('family'));
    }
}
