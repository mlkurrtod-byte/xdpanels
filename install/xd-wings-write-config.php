<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Node;
use Symfony\Component\Yaml\Yaml;

$nodeId = (int) ($argv[1] ?? getenv('NODE_ID') ?: 1);
$remote = (string) (getenv('XD_WINGS_PANEL_REMOTE') ?: 'http://127.0.0.1');
$node = Node::query()->findOrFail($nodeId);

$config = $node->getConfiguration();
$config['remote'] = $remote;
$origins = array_values(array_unique(array_filter(array_merge(
    $node->websocketAllowedOrigins(),
    [rtrim((string) config('app.url'), '/')]
))));
$config['allowed_origins'] = $origins;

echo Yaml::dump($config, 4, 2, Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE);