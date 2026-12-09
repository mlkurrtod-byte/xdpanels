<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * XD Panel: custom domain per server (tabel baru, tidak mengubah tabel bawaan Pterodactyl).
 *
 * - platform_domains          domain milik server + target port + status verifikasi/SSL
 * - platform_domain_settings  ON/OFF fitur & limit domain per server (tanpa baris = OFF, limit default config)
 * - platform_plans.domains    jumlah custom domain yang termasuk di paket
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('platform_domains', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('server_id');
            $table->unsignedInteger('allocation_id')->nullable(); // null = allocation utama server
            $table->string('domain', 253)->unique();
            $table->boolean('force_https')->default(true);
            $table->boolean('hsts')->default(false);
            $table->string('verify_token', 64);
            $table->timestamp('dns_ok_at')->nullable();       // A/CNAME sudah mengarah ke node
            $table->timestamp('verified_at')->nullable();     // TXT kepemilikan cocok
            $table->timestamp('ssl_active_at')->nullable();   // dilaporkan agen di node (Caddy)
            $table->timestamp('last_checked_at')->nullable();
            $table->string('last_error', 255)->nullable();
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
            $table->foreign('allocation_id')->references('id')->on('allocations')->nullOnDelete();
            $table->index('server_id');
        });

        Schema::create('platform_domain_settings', function (Blueprint $table) {
            $table->unsignedInteger('server_id')->primary();
            $table->boolean('enabled')->default(false);
            $table->unsignedInteger('domain_limit')->nullable(); // null = config('xdpanel.domains.default_limit')
            $table->timestamps();

            $table->foreign('server_id')->references('id')->on('servers')->cascadeOnDelete();
        });

        Schema::table('platform_plans', function (Blueprint $table) {
            $table->unsignedInteger('domains')->default(1)->after('allocations');
        });
    }

    public function down(): void
    {
        Schema::table('platform_plans', function (Blueprint $table) {
            $table->dropColumn('domains');
        });
        Schema::dropIfExists('platform_domain_settings');
        Schema::dropIfExists('platform_domains');
    }
};
