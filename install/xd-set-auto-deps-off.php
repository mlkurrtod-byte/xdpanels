<?php

/** Legacy: hapus baris server variable untuk env egg lama (AUTO_DEPS, WEB_MODE, NPM_FLAGS). Jalankan sekali setelah upgrade egg. */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;
use Database\Seeders\XDPanelEggSeeder;

$n = 0;
foreach (
    Server::query()->whereHas('egg', fn ($q) => $q->where('author', XDPanelEggSeeder::NEST_AUTHOR))->get() as $server
) {
    foreach (['AUTO_DEPS', 'WEB_MODE', 'NPM_FLAGS'] as $env) {
        $ev = EggVariable::query()->where('egg_id', $server->egg_id)->where('env_variable', $env)->first();
        if (!$ev) {
            continue;
        }
        $deleted = ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $ev->id)
            ->delete();
        $n += $deleted;
    }
}

echo "Removed {$n} legacy server variable row(s).\n";