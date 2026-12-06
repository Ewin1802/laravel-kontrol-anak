<?php

use App\Http\Controllers\Api\Agent\DeviceStatusController;
use App\Http\Controllers\Api\Agent\PairController;
use App\Http\Controllers\Api\Agent\TimeRequestController as AgentTimeRequestController;
use App\Http\Controllers\Api\Agent\UsageController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingController;
use App\Http\Controllers\Api\ChildController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\FamilyController;
use App\Http\Controllers\Api\PairingCodeController;
use App\Http\Controllers\Api\TimeRequestController;
use Illuminate\Support\Facades\Route;

/*
| Semua endpoint diawali /api (misalnya https://domain-anda/api/auth/register).
*/

Route::prefix('v1')->group(function () {
    // ---------- Publik ----------
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('auth/register', [AuthController::class, 'register']);
        Route::post('auth/login', [AuthController::class, 'login']);
        Route::post('agent/pair', [PairController::class, 'pair']);
    });

    // Notifikasi langganan dari Google Play (Pub/Sub push, dilindungi token di URL).
    Route::post('billing/rtdn', [BillingController::class, 'rtdn'])->middleware('throttle:120,1');

    // ---------- Aplikasi orang tua ----------
    Route::middleware(['auth:sanctum', 'parent'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/photo', [AuthController::class, 'updatePhoto']);
        Route::post('auth/delete-account', [AuthController::class, 'deleteAccount'])->middleware('throttle:5,1');

        // SafeKid Premium
        Route::get('billing/status', [BillingController::class, 'status']);
        Route::post('billing/verify', [BillingController::class, 'verify'])->middleware('throttle:20,1');

        Route::get('family', [FamilyController::class, 'show']);
        Route::patch('family', [FamilyController::class, 'update']);
        Route::post('family/invite-code', [FamilyController::class, 'regenerateInvite']);
        Route::delete('family/members/{member}', [FamilyController::class, 'removeMember']);

        Route::get('children', [ChildController::class, 'index']);
        Route::post('children', [ChildController::class, 'store']);
        Route::get('children/{child}', [ChildController::class, 'show']);
        // POST (bukan PATCH) agar unggah foto multipart dari Flutter mudah.
        Route::post('children/{child}', [ChildController::class, 'update']);
        Route::delete('children/{child}', [ChildController::class, 'destroy']);
        Route::post('children/{child}/pairing-code', [PairingCodeController::class, 'store']);

        Route::get('devices', [DeviceController::class, 'index']);
        Route::post('devices/{device}/approve', [DeviceController::class, 'approve']);
        Route::post('devices/{device}/reject', [DeviceController::class, 'reject']);
        Route::post('devices/{device}/revoke', [DeviceController::class, 'revoke']);
        Route::post('devices/{device}/parent-use', [DeviceController::class, 'parentUse']);
        Route::post('devices/{device}/release/approve', [DeviceController::class, 'approveRelease']);
        Route::post('devices/{device}/release/reject', [DeviceController::class, 'rejectRelease']);

        // Permintaan tambahan waktu dari anak (semua orang tua di keluarga boleh menjawab).
        Route::get('time-requests', [TimeRequestController::class, 'index']);
        Route::post('time-requests/{timeRequest}/approve', [TimeRequestController::class, 'approve']);
        Route::post('time-requests/{timeRequest}/reject', [TimeRequestController::class, 'reject']);
        // Orang tua langsung menambah waktu atau mereset hitungan hari ini.
        Route::post('children/{child}/time', [TimeRequestController::class, 'adjust']);
    });

    // ---------- Aplikasi agen di HP anak ----------
    Route::middleware(['auth:sanctum', 'device'])->prefix('agent')->group(function () {
        Route::get('status', [DeviceStatusController::class, 'status']);
        Route::post('heartbeat', [DeviceStatusController::class, 'heartbeat'])->middleware('device:approved');
        // Laporan pemakaian aplikasi hari ini (dikirim agen tiap beberapa menit).
        Route::post('usage', [UsageController::class, 'store'])->middleware('device:approved');
        // Minta tambahan waktu / batalkan permintaan yang belum dijawab.
        Route::post('time-requests', [AgentTimeRequestController::class, 'store'])->middleware('device:approved');
        Route::delete('time-requests/{timeRequest}', [AgentTimeRequestController::class, 'cancel'])->middleware('device:approved');
        // Keluar dari mode anak (butuh persetujuan kepala keluarga bila sudah aktif).
        Route::post('release-request', [DeviceStatusController::class, 'requestRelease']);
        Route::delete('release-request', [DeviceStatusController::class, 'cancelRelease'])->middleware('device:approved');
    });
});
