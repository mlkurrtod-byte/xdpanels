<?php

namespace Pterodactyl\XDPanel\Console;

use Pterodactyl\Models\Node;
use Illuminate\Console\Command;
use Pterodactyl\XDPanel\Services\Nodes\NodeCapacitySyncService;

class NodeSyncCommand extends Command
{
    protected $signature = 'xdpanel:node-sync
                            {node? : ID node (kosongkan dengan --all)}
                            {--all : Sinkron semua node}
                            {--disk-mb= : Fallback disk MiB bila Wings offline (mis. dari df)}';

    protected $description = 'Sinkron kapasitas node dari Wings + aktifkan unlimited overallocate (XD Panel).';

    public function handle(NodeCapacitySyncService $sync): int
    {
        $diskFallback = $this->option('disk-mb');
        $diskMiB = $diskFallback !== null ? (int) $diskFallback : null;

        if ($this->option('all')) {
            $n = $sync->syncAll($diskMiB);
            $this->info("Synced {$n} node(s).");

            return self::SUCCESS;
        }

        $nodeArg = $this->argument('node');
        if ($nodeArg === null) {
            $this->error('Berikan node ID atau --all.');

            return self::FAILURE;
        }

        $node = Node::query()->findOrFail($nodeArg);
        try {
            $sync->sync($node, $diskMiB);
        } catch (\Throwable $e) {
            if ($diskMiB !== null) {
                $sync->applyLocalFallback($node, $diskMiB);
                $this->warn('Wings offline; pakai fallback lokal.');
            } else {
                $this->error($e->getMessage());

                return self::FAILURE;
            }
        }

        $node->refresh();
        $this->info("Node {$node->name}: memory={$node->memory} MiB, disk={$node->disk} MiB, overallocate memory/disk={$node->memory_overallocate}/{$node->disk_overallocate}.");

        return self::SUCCESS;
    }
}