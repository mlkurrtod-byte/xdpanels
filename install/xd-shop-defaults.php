<?php

/**
 * Set default egg / location / node for shop after fresh install or test.sh bootstrap.
 * Run: php install/xd-shop-defaults.php (as www-data from panel root)
 */
declare(strict_types=1);

$root = dirname(__DIR__);
if (!is_file($root . '/vendor/autoload.php')) {
    fwrite(STDERR, "Run from panel root.\n");
    exit(1);
}

require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Location;
use Pterodactyl\XDPanel\Shop\Models\ShopSettings;

$egg = Egg::query()->where('name', 'NodeJS')->orderBy('id')->first()
    ?? Egg::query()->orderBy('id')->first();
$location = Location::query()->orderBy('id')->first();
$node = Node::query()->orderBy('id')->first();

if (!$egg || !$location) {
    echo "skip: no egg or location yet\n";
    exit(0);
}

$settings = ShopSettings::instance();
$settings->shop_enabled = true;
$settings->default_egg_id = $egg->id;
$settings->default_location_id = $location->id;
$settings->default_node_id = $node?->id;
$settings->save();
ShopSettings::flushCache();

$planQuery = \Pterodactyl\XDPanel\Models\Plan::query()->whereNull('egg_id');
if ($node) {
    $planQuery->update([
        'egg_id' => $egg->id,
        'location_id' => $location->id,
        'node_id' => $node->id,
    ]);
} else {
    $planQuery->update([
        'egg_id' => $egg->id,
        'location_id' => $location->id,
    ]);
}

echo "ok egg={$egg->id} loc={$location->id} node=" . ($node?->id ?? 'null') . "\n";