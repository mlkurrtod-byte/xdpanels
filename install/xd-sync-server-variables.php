<?php

/**
 * Tambahkan variabel egg baru ke server yang sudah ada; opsional set WEB_MODE=1 untuk sample web.
 *
 *   php install/xd-sync-server-variables.php
 *   php install/xd-sync-server-variables.php --web-mode-nodejs
 */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;

$webModeNodejs = in_array('--web-mode-nodejs', $argv ?? [], true);

$servers = Server::query()->with('variables')->get();
$added = 0;
$webSet = 0;

foreach ($servers as $server) {
    $egg = Egg::query()->find($server->egg_id);
    $eggVars = EggVariable::query()->where('egg_id', $server->egg_id)->get();

    $startVar = $eggVars->firstWhere('env_variable', 'START_COMMAND');
    $startCmd = $startVar
        ? ServerVariable::query()->where('server_id', $server->id)->where('variable_id', $startVar->id)->value('variable_value')
        : null;

    foreach ($eggVars as $ev) {
        $exists = ServerVariable::query()
            ->where('server_id', $server->id)
            ->where('variable_id', $ev->id)
            ->exists();

        $value = $ev->default_value;
        if ($egg && $egg->name === 'NodeJS' && $ev->env_variable === 'NPM_FLAGS' && !$exists) {
            $value = '--legacy-peer-deps';
        }
        if ($webModeNodejs && $ev->env_variable === 'WEB_MODE' && $egg && $egg->name === 'NodeJS') {
            if ($startCmd === null || $startCmd === '') {
                $value = '1';
                ++$webSet;
            }
        }

        if (!$exists) {
            ServerVariable::query()->create([
                'server_id' => $server->id,
                'variable_id' => $ev->id,
                'variable_value' => $value,
            ]);
            ++$added;
        } elseif ($webModeNodejs && $ev->env_variable === 'WEB_MODE' && $value === '1') {
            ServerVariable::query()
                ->where('server_id', $server->id)
                ->where('variable_id', $ev->id)
                ->update(['variable_value' => '1']);
        }
    }
}

echo "Added {$added} server variable row(s).";
if ($webModeNodejs) {
    echo " WEB_MODE=1 for {$webSet} NodeJS sample web server(s).";
}
echo PHP_EOL;