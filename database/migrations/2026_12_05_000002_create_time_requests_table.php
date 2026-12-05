<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penyesuaian jatah harian anak:
 * - kind "request": anak minta tambahan waktu, orang tua menyetujui/menolak;
 * - kind "grant"  : orang tua langsung menambah waktu;
 * - kind "reset"  : orang tua mereset hitungan hari ini (jatah penuh lagi mulai saat itu).
 *
 * Jatah efektif dihitung berurutan dari yang disetujui:
 *   jatah = max(jatah, floor_minutes) + granted_minutes
 * floor_minutes = pemakaian anak saat disetujui, sehingga tambahan selalu berlaku
 * mulai dari pemakaian saat itu, bukan dari batas awal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('device_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20)->default('request')->index();
            // Tanggal menurut jam HP anak; penyesuaian hanya berlaku hari itu.
            $table->date('request_date');
            $table->unsignedSmallInteger('minutes');
            $table->string('reason')->nullable();
            // Pemakaian (menit) menurut HP anak saat permintaan dikirim.
            $table->unsignedSmallInteger('used_minutes')->nullable();
            // pending -> approved | rejected | cancelled
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedSmallInteger('granted_minutes')->default(0);
            // Pemakaian yang dijadikan titik awal tambahan saat disetujui.
            $table->unsignedSmallInteger('floor_minutes')->default(0);
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->index(['child_id', 'request_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_requests');
    }
};
