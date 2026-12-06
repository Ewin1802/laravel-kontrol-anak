<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('families', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            // Kepala keluarga: satu-satunya yang boleh menyetujui perangkat anak.
            $table->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
            // Kode untuk mengundang orang tua kedua (misalnya pasangan) ke keluarga ini.
            $table->string('invite_code', 12)->unique();
            // SafeKid Premium: premium_until = berlaku sampai (gabungan langganan Google Play dan
            // pemberian admin). admin_premium_until = pemberian gratis dari admin.
            $table->timestamp('premium_until')->nullable()->index();
            $table->timestamp('admin_premium_until')->nullable();
            $table->string('admin_premium_note', 160)->nullable();
            $table->timestamps();
        });

        // users <-> families saling merujuk, jadi foreign key users.family_id
        // baru bisa dipasang setelah tabel families ada. Kolomnya sendiri
        // sudah dibuat di migrasi users.
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('family_id')->references('id')->on('families')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['family_id']);
        });

        Schema::dropIfExists('families');
    }
};
