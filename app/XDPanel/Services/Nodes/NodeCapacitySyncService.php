<?php

namespace Pterodactyl\XDPanel\Services\Nodes;

use Illuminate\Support\Arr;
use Pterodactyl\Models\Node;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;
use Pterodactyl\Repositories\Wings\DaemonConfigurationRepository;

/**
 * Menyetel kapasitas node dari Wings (RAM host) + mode unlimited di panel.
 */
class NodeCapacitySyncService
{
    public function __construct(private DaemonConfigurationRepository $daemonConfiguration)
    {
    }

    /**
     * @throws DaemonConnectionException
     */
    public function sync(Node $node, ?int $diskFallbackMiB = null): Node
    {
        $memoryMiB = null;
        $diskMiB = $diskFallbackMiB;

        try {
            $info = $this->daemonConfiguration->setNode($node)->getSystemInformation(2);
            $memoryBytes = Arr::get($info, 'system.memory_bytes');
            if (is_numeric($memoryBytes) && (int) $memoryBytes > 0) {
                $memoryMiB = (int) floor((int) $memoryBytes / 1024 / 1024);
            }
        } catch (DaemonConnectionException $exception) {
            if ($diskFallbackMiB === null) {
                throw $exception;
            }
        }

        if ($memoryMiB === null && $diskFallbackMiB !== null) {
            $memoryMiB = $this->guessMemoryMiBFromProc();
        }

        $updates = [];
        if ($memoryMiB !== null && $memoryMiB > 0) {
            $updates['memory'] = $memoryMiB;
        }
        if ($diskMiB !== null && $diskMiB > 0) {
            $updates['disk'] = $diskMiB;
        }

        if (config('xdpanel.nodes.unlimited_overallocate', true)) {
            $updates['memory_overallocate'] = -1;
            $updates['disk_overallocate'] = -1;
        }

        if ($updates !== []) {
            $node->forceFill($updates)->save();
        }

        return $node->refresh();
    }

    public function syncAll(?int $diskFallbackMiB = null): int
    {
        $count = 0;
        foreach (Node::query()->get() as $node) {
            try {
                $this->sync($node, $diskFallbackMiB);
                ++$count;
            } catch (DaemonConnectionException) {
                if ($diskFallbackMiB !== null) {
                    $this->applyLocalFallback($node, $diskFallbackMiB);
                    ++$count;
                }
            }
        }

        return $count;
    }

    public function applyLocalFallback(Node $node, int $diskMiB): Node
    {
        $memoryMiB = $this->guessMemoryMiBFromProc();
        $updates = [
            'memory' => $memoryMiB > 0 ? $memoryMiB : $node->memory,
            'disk' => $diskMiB > 0 ? $diskMiB : $node->disk,
        ];
        if (config('xdpanel.nodes.unlimited_overallocate', true)) {
            $updates['memory_overallocate'] = -1;
            $updates['disk_overallocate'] = -1;
        }
        $node->forceFill($updates)->save();

        return $node->refresh();
    }

    private function guessMemoryMiBFromProc(): int
    {
        if (!is_readable('/proc/meminfo')) {
            return 0;
        }
        $contents = file_get_contents('/proc/meminfo');
        if ($contents === false || !preg_match('/MemTotal:\s+(\d+)\s+kB/i', $contents, $matches)) {
            return 0;
        }

        return (int) floor((int) $matches[1] / 1024);
    }
}