<?php

use App\Models\Family;
use App\Models\PairingCode;
use App\Models\Subscription;
use App\Support\GooglePlay;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Bersihkan kode penyambungan yang sudah lewat lebih dari sehari.
Schedule::call(function () {
    PairingCode::where('expires_at', '<', now()->subDay())->delete();
})->daily()->name('prune-pairing-codes')->withoutOverlapping();

// SafeKid Premium: keluarga yang premiumnya berakhir dikembalikan ke fitur gratis
// (anak ke mode Otomatis, "Dipakai orang tua" dimatikan).
Artisan::command('safekid:premium-sweep', function () {
    // 1) Langganan otomatis-perpanjang yang baru lewat masa berlakunya: tanyakan ulang ke Google,
    //    berjaga-jaga bila notifikasi perpanjangan (RTDN) tidak sampai.
    Subscription::where('auto_renewing', true)
        ->whereBetween('expires_at', [now()->subDays(3), now()])
        ->get()
        ->each(function (Subscription $sub) {
            try {
                app(GooglePlay::class)->sync($sub->purchase_token, $sub->family);
            } catch (\Throwable $e) {
                $this->warn("Langganan #{$sub->id}: {$e->getMessage()}");
            }
        });

    // 2) Keluarga tanpa Premium yang masih memakai fitur Premium: kembalikan ke fitur gratis.
    $count = 0;
    Family::where(fn ($q) => $q->whereNull('premium_until')->orWhere('premium_until', '<=', now()))
        ->where(fn ($q) => $q
            ->whereHas('children', fn ($c) => $c->where('time_mode', '!=', 'auto'))
            ->orWhereHas('devices', fn ($d) => $d->whereNotNull('parent_use_started_at')))
        ->chunkById(200, function ($families) use (&$count) {
            foreach ($families as $family) {
                $family->recalculatePremium();
                $count++;
            }
        });
    $this->info("Dikembalikan ke fitur gratis: {$count} keluarga.");
})->purpose('Matikan fitur Premium untuk keluarga yang langganannya berakhir');

Schedule::command('safekid:premium-sweep')->everyFifteenMinutes()->withoutOverlapping();
