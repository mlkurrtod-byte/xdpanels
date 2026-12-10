<?php

namespace Pterodactyl\XDPanel\Services\Allocations;

use Pterodactyl\Models\Node;
use Pterodactyl\Models\Allocation;
use Illuminate\Database\ConnectionInterface;
use Pterodactyl\Contracts\Repository\AllocationRepositoryInterface;
use Pterodactyl\Services\Allocations\AssignmentService;
use Pterodactyl\Exceptions\Service\Deployment\NoViableAllocationException;

/**
 * Port on-demand: pakai allocation kosong yang ada atau buat port acak baru.
 */
class DynamicAllocationService
{
    public function __construct(
        private AllocationRepositoryInterface $allocationRepository,
        private ConnectionInterface $connection,
    ) {
    }

    public function isEnabled(): bool
    {
        return (bool) config('xdpanel.nodes.auto_allocate', true);
    }

    /**
     * @throws NoViableAllocationException
     */
    public function acquireForNode(Node $node): Allocation
    {
        $existing = $this->allocationRepository->getRandomAllocation([$node->id], [], false);
        if ($existing instanceof Allocation) {
            return $existing;
        }

        if (!$this->isEnabled()) {
            throw new NoViableAllocationException(trans('exceptions.deployment.no_viable_allocations'));
        }

        $allocation = $this->createRandomPort($node);
        if ($allocation instanceof Allocation) {
            return $allocation;
        }

        throw new NoViableAllocationException(trans('exceptions.deployment.no_viable_allocations'));
    }

    /**
     * @return int[] allocation IDs (tanpa primary)
     *
     * @throws NoViableAllocationException
     */
    public function acquireAdditional(Node $node, int $count, int $excludeAllocationId): array
    {
        if ($count < 1) {
            return [];
        }

        $ids = [];
        for ($i = 0; $i < $count; ++$i) {
            $allocation = $this->acquireForNode($node);
            if ($allocation->id === $excludeAllocationId || in_array($allocation->id, $ids, true)) {
                --$i;
                continue;
            }
            $ids[] = $allocation->id;
        }

        return $ids;
    }

    public function resolveNodeIp(Node $node): string
    {
        $fromDb = Allocation::query()
            ->where('node_id', $node->id)
            ->orderBy('id')
            ->value('ip');

        if (is_string($fromDb) && $fromDb !== '') {
            return $fromDb;
        }

        $resolved = gethostbyname($node->fqdn);
        if ($resolved !== $node->fqdn && filter_var($resolved, FILTER_VALIDATE_IP)) {
            return $resolved;
        }

        return $node->fqdn;
    }

    private function createRandomPort(Node $node): ?Allocation
    {
        $portMin = (int) config('xdpanel.nodes.port_min', 1025);
        $portMax = (int) config('xdpanel.nodes.port_max', 65535);
        $attempts = (int) config('xdpanel.nodes.dynamic_port_attempts', 64);
        $floor = AssignmentService::PORT_FLOOR + 1;
        if ($portMin < $floor) {
            $portMin = $floor;
        }
        if ($portMax > 65535) {
            $portMax = 65535;
        }

        $ip = $this->resolveNodeIp($node);
        $alias = filter_var($node->fqdn, FILTER_VALIDATE_IP) ? null : $node->fqdn;

        for ($i = 0; $i < $attempts; ++$i) {
            $port = random_int($portMin, $portMax);
            $inserted = $this->connection->table('allocations')->insertOrIgnore([
                'node_id' => $node->id,
                'ip' => $ip,
                'port' => $port,
                'ip_alias' => $alias,
                'server_id' => null,
            ]);

            if ($inserted === 0) {
                continue;
            }

            return Allocation::query()
                ->where('node_id', $node->id)
                ->where('ip', $ip)
                ->where('port', $port)
                ->whereNull('server_id')
                ->first();
        }

        return null;
    }
}