<?php

/** Set server bot NodeJS: kosongkan Start Command, set MAIN_FILE (parkervcp-style, PORT tetap ada tapi bot abaikan). */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Server;
use Pterodactyl\Models\EggVariable;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

$serverId = (int) ($argv[1] ?? 0);
$mainFile = $argv[2] ?? 'main.js';
if ($serverId < 1) {
    fwrite(STDERR, "Usage: php install/xd-server-runtime-bot.php <server_id> [main.js]\n");
    exit(1);
}

$server = Server::query()->findOrFail($serverId);
$set = [
    'MAIN_FILE' => $mainFile,
    'START_COMMAND' => '',
];

foreach ($set as $env => $val) {
    $ev = EggVariable::query()->where('egg_id', $server->egg_id)->where('env_variable', $env)->first();
    if (!$ev) {
        continue;
    }
    ServerVariable::query()->updateOrCreate(
        ['server_id' => $server->id, 'variable_id' => $ev->id],
        ['variable_value' => $val]
    );
}

$egg = $server->egg()->first();
if ($egg && $server->startup !== $egg->startup) {
    $server->forceFill(['startup' => $egg->startup])->save();
}

try {
    $app->make(DaemonServerRepository::class)->setServer($server->fresh())->sync();
} catch (\Throwable $e) {
    echo 'Wings sync warning: ' . $e->getMessage() . PHP_EOL;
}

echo "Server #{$serverId}: bot mode MAIN_FILE={$mainFile}, START_COMMAND cleared." . PHP_EOL;