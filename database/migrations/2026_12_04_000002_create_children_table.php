<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('children', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('daily_limit_minutes')->default(120);
            // Mode waktu yang diatur orang tua:
            // auto   = jatah harian berlaku (bawaan)
            // free   = waktu bebas, tidak dikunci walaupun jatah habis
            // locked = HP dikunci sekarang, walaupun jatah masih ada
            $table->string('time_mode', 10)->default('auto');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
