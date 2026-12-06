<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeviceController;
use App\Http\Controllers\Admin\FamilyController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

/*
| Login, logout, verifikasi dua langkah (2FA), konfirmasi sandi, dan ganti sandi
| ditangani Laravel Fortify (lihat config/fortify.php, prefix "admin"):
|   GET/POST /admin/login             -> nama rute "login"
|   POST     /admin/logout            -> nama rute "logout"
|   GET/POST /admin/two-factor-challenge
|   PUT      /admin/user/password     -> "user-password.update"
|   POST     /admin/user/two-factor-authentication ... dst.
*/

Route::redirect('/', '/admin');

// Halaman publik untuk Google Play (wajib): kebijakan privasi & penghapusan akun.
Route::view('privasi', 'public.privacy')->name('privacy');
Route::view('hapus-akun', 'public.delete-account')->name('delete-account');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::view('keamanan', 'admin.security')->name('security');

    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::get('users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::post('users/{user}/suspend', [UserController::class, 'suspend'])->name('users.suspend');
    Route::post('users/{user}/activate', [UserController::class, 'activate'])->name('users.activate');
    Route::post('users/{user}/photo', [UserController::class, 'updatePhoto'])->name('users.photo');

    Route::get('families', [FamilyController::class, 'index'])->name('families.index');
    Route::get('families/{family}', [FamilyController::class, 'show'])->name('families.show');
    Route::post('families/{family}/premium', [FamilyController::class, 'grantPremium'])->name('families.premium.grant');
    Route::delete('families/{family}/premium', [FamilyController::class, 'revokePremium'])->name('families.premium.revoke');

    Route::get('devices', [DeviceController::class, 'index'])->name('devices.index');
    Route::post('devices/{device}/revoke', [DeviceController::class, 'revoke'])->name('devices.revoke');
});
