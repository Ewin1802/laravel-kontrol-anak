<?php

use App\Models\PairingCode;
use Illuminate\Support\Facades\Schedule;

// Bersihkan kode penyambungan yang sudah lewat lebih dari sehari.
Schedule::call(function () {
    PairingCode::where('expires_at', '<', now()->subDay())->delete();
})->daily()->name('prune-pairing-codes')->withoutOverlapping();
