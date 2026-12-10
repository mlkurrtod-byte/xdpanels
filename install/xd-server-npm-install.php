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

$roots = array_filter([
    config('pterodactyl.filesystems.disks.server.root') ?? null,
    '/var/lib/pterodactyl/volumes',
]);
$volume = null;
foreach ($roots as $root) {
    $candidate = rtrim((string) $root, '/') . '/' . $uuid;
    if (is_dir($candidate) || is_dir($candidate = rtrim((string) $root, '/') . '/' . $server->uuidShort)) {
        $volume = $candidate;
        break;
    }
}
if ($volume === null) {
    $glob = glob('/var/lib/pterodactyl/volumes/' . $server->uuidShort . '*');
    $volume = $glob[0] ?? null;
}
if ($volume === null || !is_dir($volume)) {
    fwrite(STDERR, "Volume tidak ditemukan untuk server {$server->uuidShort}. Cek path di node daemonBase.\n");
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
$image = $server->image ?: 'ghcr.io/parkervcp/yolks:nodejs_24';
if ($container !== '') {
    $cmd = sprintf(
        'docker exec -w /home/container %s npm install --omit=dev %s --no-audit --no-fund 2>&1 || docker exec -w /home/container %s npm install --omit=dev %s --force --no-audit --no-fund 2>&1',
        escapeshellarg($container),
        $flags,
        escapeshellarg($container),
        $flags
    );
} else {
    $uid = trim((string) shell_exec('id -u pterodactyl 2>/dev/null') ?: '1000');
    $gid = trim((string) shell_exec('id -g pterodactyl 2>/dev/null') ?: '1000');
    $user = escapeshellarg($uid . ':' . $gid);
    $cmd = sprintf(
        'docker run --rm -u %s -v %s:/home/container -w /home/container %s npm install --omit=dev %s --no-audit --no-fund 2>&1 || docker run --rm -u %s -v %s:/home/container -w /home/container %s npm install --omit=dev %s --force --no-audit --no-fund 2>&1',
        $user,
        escapeshellarg($volume),
        escapeshellarg($image),
        $flags,
        $user,
        escapeshellarg($volume),
        escapeshellarg($image),
        $flags
    );
}
echo shell_exec($cmd);
echo "Selesai npm install untuk server #{$serverId} ({$container}).\n";