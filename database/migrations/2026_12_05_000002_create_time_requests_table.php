<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Permintaan tambahan waktu dari anak.
 * Bila disetujui, granted_minutes menambah jatah anak pada request_date saja.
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
            // Tanggal menurut jam HP anak; bonus hanya berlaku hari itu.
            $table->date('request_date');
            $table->unsignedSmallInteger('minutes');
            $table->string('reason')->nullable();
            // pending -> approved | rejected | cancelled
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedSmallInteger('granted_minutes')->default(0);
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
