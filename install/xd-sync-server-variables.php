<?php

/**
 * Tambahkan variabel egg baru ke server yang sudah ada (setelah rebuild egg).
 *
 *   php install/xd-sync-server-variables.php
 */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;

$servers = Server::query()->with('variables')->get();
$added = 0;

foreach ($servers as $server) {
    $egg = Egg::query()->find($server->egg_id);
    $eggVars = EggVariable::query()->where('egg_id', $server->egg_id)->get();

    foreach ($eggVars as $ev) {
        $exists = ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $ev->id)
            ->exists();

        $value = $ev->default_value;

        if (!$exists) {
            ServerVariable::query()->create([
                'server_id' => $server->id,
                'variable_id' => $ev->id,
                'variable_value' => $value,
            ]);
            ++$added;
        }
    }
}

echo "Added {$added} server variable row(s)." . PHP_EOL;