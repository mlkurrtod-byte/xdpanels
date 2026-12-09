<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Pterodactyl\XDPanel\Models\Plan;

/**
 * XD Panel: paket awal (harga Rupiah per bulan). Aman dijalankan ulang (update by slug).
 *
 *   php artisan db:seed --class="Database\Seeders\XDPanelPlanSeeder" --force
 *
 * Harga & spesifikasi di sini hanya nilai awal; ubah sesuai kapasitas node kamu.
 */
class XDPanelPlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['slug' => 'nano', 'name' => 'XD Nano', 'tagline' => 'Bot ringan & script kecil', 'price' => 10000, 'memory' => 1024, 'cpu' => 50, 'disk' => 5120, 'databases' => 1, 'backups' => 1, 'allocations' => 1],
            ['slug' => 'micro', 'name' => 'XD Micro', 'tagline' => 'Bot Discord/WhatsApp harian', 'price' => 18000, 'memory' => 2048, 'cpu' => 100, 'disk' => 10240, 'databases' => 1, 'backups' => 2, 'allocations' => 2],
            ['slug' => 'lite', 'name' => 'XD Lite', 'tagline' => 'API & web app kecil', 'price' => 25000, 'memory' => 3072, 'cpu' => 150, 'disk' => 15360, 'databases' => 2, 'backups' => 2, 'allocations' => 2],
            ['slug' => 'pro', 'name' => 'XD Pro', 'tagline' => 'Bot besar & multi-service', 'price' => 35000, 'memory' => 4096, 'cpu' => 200, 'disk' => 25600, 'databases' => 3, 'backups' => 3, 'allocations' => 3, 'featured' => true],
            ['slug' => 'ultra', 'name' => 'XD Ultra', 'tagline' => 'Aplikasi produksi', 'price' => 65000, 'memory' => 8192, 'cpu' => 300, 'disk' => 51200, 'databases' => 5, 'backups' => 5, 'allocations' => 4],
            ['slug' => 'max', 'name' => 'XD Max', 'tagline' => 'Beban berat & banyak proses', 'price' => 120000, 'memory' => 16384, 'cpu' => 400, 'disk' => 102400, 'databases' => 10, 'backups' => 10, 'allocations' => 5],
        ];

        foreach ($plans as $i => $plan) {
            Plan::query()->updateOrCreate(
                ['slug' => $plan['slug']],
                array_merge([
                    'billing_period' => 'monthly',
                    'featured' => false,
                    'is_active' => true,
                    'features' => null,
                    'sort' => $i + 1,
                ], $plan)
            );
        }

        $this->command?->info('Seeded ' . count($plans) . ' plans.');
    }
}
