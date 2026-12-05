<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemakaian aplikasi per hari, dilaporkan agen di HP anak.
 * Satu baris = satu aplikasi, di satu perangkat, pada satu tanggal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            // Tanggal menurut jam HP anak.
            $table->date('usage_date');
            $table->string('package_name', 150);
            $table->string('app_name', 100)->nullable();
            // Menit yang dipakai anak (memotong jatah bila counted).
            $table->unsignedSmallInteger('minutes')->default(0);
            // Menit saat HP "Dipakai orang tua" (tidak memotong jatah).
            $table->unsignedSmallInteger('parent_minutes')->default(0);
            // false = aplikasi yang selalu boleh (WhatsApp, telepon), tidak memotong jatah.
            $table->boolean('counted')->default(true);
            $table->timestamps();

            $table->unique(['device_id', 'usage_date', 'package_name']);
            $table->index(['child_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_usages');
    }
};
