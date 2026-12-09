<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('platform_shop_settings')) {
            return;
        }

        \Illuminate\Support\Facades\DB::table('platform_shop_settings')->update(['shop_enabled' => true]);
    }

    public function down(): void
    {
        // no-op
    }
};