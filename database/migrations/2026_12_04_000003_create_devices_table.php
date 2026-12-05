<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perangkat anak, lengkap dengan alur persetujuan dan "keluar dari mode anak".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('manufacturer', 60)->nullable();
            $table->string('model', 100)->nullable();
            // ID pemasangan dari HP anak, dipakai untuk mengenali pemasangan ulang.
            $table->string('android_id', 64);
            $table->string('os_version', 20)->nullable();
            $table->string('app_version', 20)->nullable();

            // pending -> approved | rejected; approved -> revoked | released
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejected_reason')->nullable();

            // Anak minta keluar dari mode anak -> disetujui kepala keluarga -> "released".
            $table->timestamp('release_requested_at')->nullable();
            $table->string('release_reason')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();

            // "Dipakai orang tua": HP ini tidak dikunci dan pemakaiannya tidak memotong jatah anak.
            // started_at terisi = aktif; until kosong = sampai dimatikan.
            $table->timestamp('parent_use_started_at')->nullable();
            $table->timestamp('parent_use_until')->nullable();
            $table->foreignId('parent_use_by')->nullable()->constrained('users')->nullOnDelete();

            $table->text('fcm_token')->nullable();
            $table->unsignedTinyInteger('battery_level')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->unique(['family_id', 'android_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};
