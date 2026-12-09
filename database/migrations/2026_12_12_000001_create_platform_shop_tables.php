<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('platform_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_plans', 'egg_id')) {
                $table->unsignedInteger('egg_id')->nullable()->after('sort');
            }
            if (!Schema::hasColumn('platform_plans', 'location_id')) {
                $table->unsignedInteger('location_id')->nullable()->after('egg_id');
            }
            if (!Schema::hasColumn('platform_plans', 'node_id')) {
                $table->unsignedInteger('node_id')->nullable()->after('location_id');
            }
            if (!Schema::hasColumn('platform_plans', 'server_name_template')) {
                $table->string('server_name_template', 64)->nullable()->after('node_id');
            }
        });

        if (!Schema::hasTable('platform_shop_settings')) {
            Schema::create('platform_shop_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('shop_enabled')->default(false);
            $table->string('cekpay_base_url', 191)->default('https://cekpay.kurrxdstore.my.id');
            $table->text('cekpay_api_key')->nullable();
            $table->text('ptero_application_api_key')->nullable();
            $table->text('ptero_client_api_key')->nullable();
            $table->text('cekpay_webhook_secret')->nullable();
            $table->unsignedInteger('default_egg_id')->nullable();
            $table->unsignedInteger('default_location_id')->nullable();
            $table->unsignedInteger('default_node_id')->nullable();
            $table->timestamps();
            });
        }

        if (Schema::hasTable('platform_orders')) {
            Schema::drop('platform_orders');
        }

        Schema::create('platform_orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('plan_id');
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('status', 32)->index();
            $table->string('requested_username', 191)->nullable();
            $table->text('guest_password_encrypted')->nullable();
            $table->string('guest_email', 191)->nullable();
            $table->string('server_name', 191)->nullable();
            $table->unsignedInteger('server_id')->nullable()->index();
            $table->text('failure_reason')->nullable();
            $table->string('cekpay_transaction_id', 64)->nullable()->index();
            $table->string('payment_method_id', 64)->nullable();
            $table->string('payment_method_label', 128)->nullable();
            $table->unsignedInteger('amount')->default(0);
            $table->unsignedInteger('expected_amount')->nullable();
            $table->integer('unique_code')->nullable();
            $table->string('idempotency_key', 64)->nullable()->unique();
            $table->string('checkout_url', 512)->nullable();
            $table->json('payment_display')->nullable();
            $table->json('payment_payload')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('provisioned_at')->nullable();
            $table->timestamps();

            $table->foreign('plan_id')->references('id')->on('platform_plans')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('server_id')->references('id')->on('servers')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_orders');
        Schema::dropIfExists('platform_shop_settings');
        Schema::table('platform_plans', function (Blueprint $table) {
            $table->dropColumn(['egg_id', 'location_id', 'node_id', 'server_name_template']);
        });
    }
};