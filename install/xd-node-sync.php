<?php

/**
 * Sinkron kapasitas node (Wings / fallback lokal) — dipakai installer & VPS repair.
 *
 *   php install/xd-node-sync.php
 *   php install/xd-node-sync.php --disk-mb=101962
 */
chdir(__DIR__ . '/..');
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$diskMb = null;
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--disk-mb=')) {
        $diskMb = (int) substr($arg, strlen('--disk-mb='));
    }
}

$exit = $app->make(\Illuminate\Contracts\Console\Kernel::class)->call('xdpanel:node-sync', array_filter([
    '--all' => true,
    '--disk-mb' => $diskMb,
]));

exit($exit);