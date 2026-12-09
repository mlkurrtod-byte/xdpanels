<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * XD Panel: hanya nest "XD Panel Apps" yang di-seed. NestSeeder/EggSeeder bawaan Pterodactyl
     * (Minecraft, Source Engine, Voice Servers, Rust) sengaja tidak dipanggil — file-nya tetap ada
     * di database/Seeders agar merge upstream tidak konflik.
     */
    public function run()
    {
        $this->call(XDPanelEggSeeder::class);
    }
}
