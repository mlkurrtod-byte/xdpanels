<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * XD Panel: katalog paket hosting (tabel baru, tidak mengubah tabel bawaan Pterodactyl).
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_plans', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug', 64)->unique();
            $table->string('name', 64);
            $table->string('tagline', 191)->nullable();
            $table->unsignedInteger('price');               // Rupiah, tanpa desimal
            $table->string('billing_period', 16)->default('monthly');
            $table->unsignedInteger('memory');              // MB
            $table->unsignedInteger('cpu');                 // persen (100 = 1 vCPU)
            $table->unsignedInteger('disk');                // MB
            $table->unsignedInteger('swap')->default(0);    // MB
            $table->unsignedInteger('io')->default(500);
            $table->unsignedInteger('databases')->default(0);
            $table->unsignedInteger('backups')->default(0);
            $table->unsignedInteger('allocations')->default(1);
            $table->json('features')->nullable();           // baris fitur tambahan (teks bebas, diisi admin)
            $table->boolean('featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_plans');
    }
};
