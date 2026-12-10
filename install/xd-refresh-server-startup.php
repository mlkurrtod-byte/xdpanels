<?php

/**
 * Salin ulang startup dari egg ke server (setelah egg di-update) + sync Wings.
 *
 *   php install/xd-refresh-server-startup.php
 */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Server;
use Database\Seeders\XDPanelEggSeeder;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

$daemon = $app->make(DaemonServerRepository::class);
$updated = 0;
$synced = 0;

foreach (
    Server::query()
        ->with('egg')
        ->whereHas('egg', fn ($q) => $q->where('author', XDPanelEggSeeder::NEST_AUTHOR))
        ->get() as $server
) {
    $egg = $server->egg;
    if (!$egg || $egg->startup === $server->startup) {
        continue;
    }
    $server->forceFill(['startup' => $egg->startup])->save();
    ++$updated;
    try {
        $daemon->setServer($server)->sync();
        ++$synced;
    } catch (\Throwable $e) {
        echo "Sync gagal server #{$server->id}: {$e->getMessage()}" . PHP_EOL;
    }
}

echo "Startup diperbarui: {$updated} server, Wings sync: {$synced}." . PHP_EOL;