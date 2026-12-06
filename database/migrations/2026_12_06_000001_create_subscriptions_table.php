<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Langganan SafeKid Premium dari Google Play (satu baris per purchase token). */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('family_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_id', 100);
            $table->text('purchase_token');
            // sha256 dari purchase_token: unik, supaya satu pembelian tidak dipakai dua keluarga.
            $table->char('token_hash', 64)->unique();
            $table->text('linked_purchase_token')->nullable();
            $table->string('order_id', 100)->nullable();
            // SUBSCRIPTION_STATE_ACTIVE | IN_GRACE_PERIOD | ON_HOLD | PAUSED | CANCELED | EXPIRED | PENDING ...
            $table->string('state', 60);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('auto_renewing')->default(false);
            $table->boolean('acknowledged')->default(false);
            $table->boolean('test_purchase')->default(false);
            $table->json('raw')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['family_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
