<?php

/** Matikan AUTO_DEPS untuk semua server runtime XD (install manual di Console). */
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
    $ev = EggVariable::query()->where('egg_id', $server->egg_id)->where('env_variable', 'AUTO_DEPS')->first();
    if (!$ev) {
        continue;
    }
    ServerVariable::query()->updateOrCreate(
        ['server_id' => $server->id, 'variable_id' => $ev->id],
        ['variable_value' => '0']
    );
    ++$n;
}
echo "AUTO_DEPS=0 untuk {$n} server.\n";