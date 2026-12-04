<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\PhotoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::where('role', User::ROLE_PARENT)
            ->with('family')
            ->when($request->q, function ($query, $q) {
                $query->where(fn ($w) => $w->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%"));
            })
            ->when($request->status, fn ($query, $s) => $query->where('status', $s))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user): View
    {
        abort_unless($user->isParent(), 404);
        $user->load(['family.members', 'family.children.devices']);

        return view('admin.users.show', compact('user'));
    }

    /** Nonaktifkan akun: semua token API dicabut, aplikasi otomatis keluar. */
    public function suspend(User $user): RedirectResponse
    {
        abort_unless($user->isParent(), 404);
        $user->tokens()->delete();
        $user->update(['status' => User::STATUS_SUSPENDED]);

        return back()->with('status', "Akun {$user->name} dinonaktifkan.");
    }

    public function activate(User $user): RedirectResponse
    {
        abort_unless($user->isParent(), 404);
        $user->update(['status' => User::STATUS_ACTIVE]);

        return back()->with('status', "Akun {$user->name} diaktifkan kembali.");
    }

    /** Admin bisa mengganti foto (misalnya foto tidak pantas), tetapi tidak bisa mengosongkannya. */
    public function updatePhoto(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isParent(), 404);
        $request->validate(['photo' => ['required', ...PhotoStorage::RULES]], PhotoStorage::MESSAGES);

        $old = $user->photo_path;
        $user->update(['photo_path' => PhotoStorage::store($request->file('photo'), 'users')]);
        PhotoStorage::delete($old);

        return back()->with('status', 'Foto diperbarui.');
    }
}
