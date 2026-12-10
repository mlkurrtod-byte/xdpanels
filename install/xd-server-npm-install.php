<?php

/**
 * Jalankan npm install di container server (perbaikan bot/deps di VPS).
 *
 *   php install/xd-server-npm-install.php <server_id>
 */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Server;
use Pterodactyl\Models\ServerVariable;
use Pterodactyl\Models\EggVariable;

$serverId = (int) ($argv[1] ?? 0);
if ($serverId < 1) {
    fwrite(STDERR, "Usage: php install/xd-server-npm-install.php <server_id>\n");
    exit(1);
}

$server = Server::query()->findOrFail($serverId);
$uuid = $server->uuid;
$flags = '--legacy-peer-deps';
$npmVar = EggVariable::query()->where('egg_id', $server->egg_id)->where('env_variable', 'NPM_FLAGS')->first();
if ($npmVar) {
    $sv = ServerVariable::query()->where('server_id', $server->id)->where('variable_id', $npmVar->id)->value('variable_value');
    if (is_string($sv) && $sv !== '') {
        $flags = $sv;
    }
}

$volume = '/var/lib/pterodactyl/volumes/' . $uuid;
if (!is_dir($volume)) {
    fwrite(STDERR, "Volume tidak ditemukan: {$volume}\n");
    exit(1);
}

$container = '';
$short = $server->uuidShort;
foreach (preg_split('/\R/', trim((string) shell_exec('docker ps --format "{{.Names}}"') ?: '')) as $name) {
    if ($name !== '' && str_starts_with($name, $short)) {
        $container = $name;
        break;
    }
}
if ($container === '') {
    fwrite(STDERR, "Container tidak running. Start server dulu atau install manual lewat Console panel.\n");
    exit(1);
}

$cmd = sprintf(
    'docker exec -w /home/container %s npm install --omit=dev %s --no-audit --no-fund 2>&1 || docker exec -w /home/container %s npm install --omit=dev %s --force --no-audit --no-fund 2>&1',
    escapeshellarg($container),
    $flags,
    escapeshellarg($container),
    $flags
);
echo shell_exec($cmd);
echo "Selesai npm install untuk server #{$serverId} ({$container}).\n";