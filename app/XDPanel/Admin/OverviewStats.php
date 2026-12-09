<?php

namespace Pterodactyl\XDPanel\Admin;

use Carbon\CarbonImmutable;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Location;
use Pterodactyl\Models\Allocation;
use Pterodactyl\Models\ActivityLog;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\ServerTransfer;

/**
 * XD Panel: statistik read-only untuk halaman Admin Overview.
 *
 * Semua angka diambil dari database panel. Tidak ada data dummy.
 * Pemakaian CPU/RAM/network host TIDAK tersedia di Panel/Wings,
 * sehingga tidak dihitung di sini (lihat docs/platform-plan/AUDIT_AND_PLAN.md bagian D).
 */
class OverviewStats
{
    public function servers(): array
    {
        $byStatus = Server::query()
            ->selectRaw('COALESCE(status, "installed") as s, COUNT(*) as c')
            ->groupBy('s')
            ->pluck('c', 's');

        return [
            'total' => (int) $byStatus->sum(),
            'installed' => (int) ($byStatus['installed'] ?? 0),
            'installing' => (int) ($byStatus[Server::STATUS_INSTALLING] ?? 0),
            'failed' => (int) (($byStatus[Server::STATUS_INSTALL_FAILED] ?? 0) + ($byStatus[Server::STATUS_REINSTALL_FAILED] ?? 0)),
            'suspended' => (int) ($byStatus[Server::STATUS_SUSPENDED] ?? 0),
            'restoring' => (int) ($byStatus[Server::STATUS_RESTORING_BACKUP] ?? 0),
            'transferring' => ServerTransfer::query()->whereNull('successful')->count(),
        ];
    }

    public function counts(): array
    {
        return [
            'users' => User::query()->count(),
            'admins' => User::query()->where('root_admin', true)->count(),
            'nodes' => Node::query()->count(),
            'locations' => Location::query()->count(),
            'eggs' => Egg::query()->count(),
            'allocations_total' => Allocation::query()->count(),
            'allocations_used' => Allocation::query()->whereNotNull('server_id')->count(),
        ];
    }

    /**
     * Kapasitas yang DIALOKASIKAN ke server (bukan pemakaian real-time).
     */
    public function nodes(): array
    {
        return Node::query()
            ->with('location')
            ->withCount('servers')
            ->withSum('servers as memory_allocated', 'memory')
            ->withSum('servers as disk_allocated', 'disk')
            ->withCount(['allocations', 'allocations as allocations_used' => fn ($q) => $q->whereNotNull('server_id')])
            ->orderBy('name')
            ->get()
            ->map(fn (Node $node) => [
                'id' => $node->id,
                'name' => $node->name,
                'fqdn' => $node->fqdn,
                'location' => $node->location?->short,
                'maintenance' => (bool) $node->maintenance_mode,
                'servers' => (int) $node->servers_count,
                'memory_total' => (int) $node->memory,
                'memory_allocated' => (int) ($node->memory_allocated ?? 0),
                'disk_total' => (int) $node->disk,
                'disk_allocated' => (int) ($node->disk_allocated ?? 0),
                'allocations' => (int) $node->allocations_count,
                'allocations_used' => (int) $node->allocations_used,
            ])
            ->all();
    }

    /**
     * Jumlah server & user baru per hari, N hari terakhir.
     */
    public function growth(int $days = 14): array
    {
        $start = CarbonImmutable::now()->subDays($days - 1)->startOfDay();
        $labels = [];
        for ($i = 0; $i < $days; ++$i) {
            $labels[] = $start->addDays($i)->format('Y-m-d');
        }

        $count = fn (string $table) => DB::table($table)
            ->selectRaw('DATE(created_at) as d, COUNT(*) as c')
            ->where('created_at', '>=', $start)
            ->groupBy('d')
            ->pluck('c', 'd');

        $servers = $count('servers');
        $users = $count('users');

        return [
            'labels' => array_map(fn ($d) => CarbonImmutable::parse($d)->format('d M'), $labels),
            'servers' => array_map(fn ($d) => (int) ($servers[$d] ?? 0), $labels),
            'users' => array_map(fn ($d) => (int) ($users[$d] ?? 0), $labels),
        ];
    }

    public function recentActivity(int $limit = 8)
    {
        return ActivityLog::query()
            ->with('actor')
            ->orderByDesc('timestamp')
            ->limit($limit)
            ->get();
    }

    /**
     * Cek koneksi database. Hasil hanya "ok" jika query benar-benar berhasil.
     */
    public function databaseHealthy(): bool
    {
        try {
            DB::select('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
