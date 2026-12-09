<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('platform_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('platform_orders', 'account_user_id')) {
                $table->unsignedInteger('account_user_id')->nullable()->after('user_id');
                $table->foreign('account_user_id')->references('id')->on('users')->nullOnDelete();
            }
        });

        if (Schema::hasColumn('platform_orders', 'account_user_id')) {
            \Illuminate\Support\Facades\DB::table('platform_orders')
                ->whereIn('status', ['draft', 'pending_payment', 'paid'])
                ->whereNotNull('user_id')
                ->whereNull('account_user_id')
                ->orderBy('id')
                ->chunkById(100, function ($rows) {
                    foreach ($rows as $row) {
                        $keepUser = in_array($row->status, ['completed', 'provisioning', 'failed'], true);
                        if ($keepUser) {
                            continue;
                        }
                        \Illuminate\Support\Facades\DB::table('platform_orders')
                            ->where('id', $row->id)
                            ->update([
                                'account_user_id' => $row->user_id,
                                'user_id' => null,
                            ]);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('platform_orders', function (Blueprint $table) {
            if (Schema::hasColumn('platform_orders', 'account_user_id')) {
                $table->dropForeign(['account_user_id']);
                $table->dropColumn('account_user_id');
            }
        });
    }
};