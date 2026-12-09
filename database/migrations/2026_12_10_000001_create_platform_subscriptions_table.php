<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * XD Panel: langganan paket per server (tabel baru, tabel bawaan Pterodactyl tidak diubah).
 *
 * Nama, harga & periode paket disalin (snapshot) saat paket dipasang, supaya perubahan harga
 * atau penghapusan paket di katalog tidak mengubah langganan yang sudah berjalan.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_subscriptions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('server_id')->unique();
            $table->unsignedInteger('plan_id')->nullable();
            $table->string('plan_name', 64);
            $table->unsignedInteger('price');                  // Rupiah per periode
            $table->string('billing_period', 16);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();       // null = tanpa batas waktu
            $table->timestamp('suspended_at')->nullable();     // diisi saat server di-suspend OTOMATIS karena kedaluwarsa
            $table->timestamp('last_renewed_at')->nullable();
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->foreign('plan_id')->references('id')->on('platform_plans')->nullOnDelete();
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_subscriptions');
    }
};
