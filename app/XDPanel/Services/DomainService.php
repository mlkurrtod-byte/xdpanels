<?php

namespace Pterodactyl\XDPanel\Services;

use Carbon\CarbonImmutable;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Allocation;
use Illuminate\Support\Collection;
use Pterodactyl\XDPanel\Models\Domain;
use Pterodactyl\XDPanel\Models\DomainSettings;
use Pterodactyl\Exceptions\DisplayException;

/**
 * XD Panel: logika custom domain (validasi, limit, cek DNS, data untuk agen Caddy di node).
 */
class DomainService
{
    /**
     * IP publik yang harus dipakai record A, dan host untuk CNAME.
     *
     * @return array{ip: string|null, host: string}
     */
    public function proxyTarget(Node $node): array
    {
        $ip = config('xdpanel.domains.proxy_ip');
        if (empty($ip)) {
            $ip = filter_var($node->fqdn, FILTER_VALIDATE_IP) ? $node->fqdn : null;
            if (!$ip) {
                $resolved = @gethostbyname($node->fqdn);
                $ip = $resolved !== $node->fqdn ? $resolved : null;
            }
        }

        return ['ip' => $ip, 'host' => $node->fqdn];
    }

    /**
     * @throws DisplayException
     */
    public function create(Server $server, array $data): Domain
    {
        $settings = DomainSettings::forServer($server);
        if (!$settings->enabled) {
            throw new DisplayException('Custom domains are turned off for this server. Turn them on first.');
        }
        if ($server->isSuspended()) {
            throw new DisplayException('This server is suspended.');
        }
        if (Domain::query()->where('server_id', $server->id)->count() >= $settings->limit()) {
            throw new DisplayException('This server has reached its custom domain limit.');
        }

        $name = $this->validateName($data['domain'] ?? '');

        $domain = new Domain();
        $domain->server_id = $server->id;
        $domain->domain = $name;
        $domain->allocation_id = $this->validateAllocation($server, $data['allocation_id'] ?? null);
        $domain->force_https = (bool) ($data['force_https'] ?? true);
        $domain->hsts = $domain->force_https && (bool) ($data['hsts'] ?? false);
        $domain->save();

        return $domain;
    }

    /**
     * @throws DisplayException
     */
    public function update(Domain $domain, array $data): Domain
    {
        if (array_key_exists('allocation_id', $data)) {
            $domain->allocation_id = $this->validateAllocation($domain->server, $data['allocation_id']);
        }
        if (array_key_exists('force_https', $data)) {
            $domain->force_https = (bool) $data['force_https'];
        }
        if (array_key_exists('hsts', $data)) {
            $domain->hsts = (bool) $data['hsts'];
        }
        // HSTS hanya masuk akal bila HTTPS dipaksa.
        if (!$domain->force_https) {
            $domain->hsts = false;
        }
        $domain->save();

        return $domain;
    }

    /**
     * Cek record DNS sungguhan: A/CNAME harus mengarah ke node, TXT harus berisi token verifikasi.
     */
    public function check(Domain $domain): Domain
    {
        $target = $this->proxyTarget($domain->server->node);
        $now = CarbonImmutable::now();
        $errors = [];

        $ips = $this->resolveIps($domain->domain);
        $cnames = $this->records($domain->domain, DNS_CNAME, 'target');
        $pointsToNode = ($target['ip'] && in_array($target['ip'], $ips, true))
            || in_array(strtolower($target['host']), array_map('strtolower', $cnames), true);

        if (!$pointsToNode) {
            $errors[] = empty($ips)
                ? 'No A record found for ' . $domain->domain . '.'
                : 'The A record points to ' . implode(', ', $ips) . ' instead of ' . ($target['ip'] ?? $target['host']) . '.';
        }

        $txt = $this->records($domain->txtName(), DNS_TXT, 'txt');
        $ownershipOk = in_array($domain->txtValue(), array_map('trim', $txt), true);
        if (!$ownershipOk) {
            $errors[] = 'The TXT record ' . $domain->txtName() . ' was not found or has the wrong value.';
        }

        $domain->dns_ok_at = $pointsToNode ? ($domain->dns_ok_at ?? $now) : null;
        $domain->verified_at = $pointsToNode && $ownershipOk ? ($domain->verified_at ?? $now) : null;
        if (!$domain->verified_at) {
            // Tanpa verifikasi, node tidak lagi melayani domain ini.
            $domain->ssl_active_at = null;
        }
        $domain->last_checked_at = $now;
        $domain->last_error = $errors ? mb_substr(implode(' ', $errors), 0, 255) : null;
        $domain->save();

        return $domain;
    }

    /**
     * Domain yang harus dilayani Caddy di node ini (sudah terverifikasi, fitur ON, server tidak disuspend).
     */
    public function routesForNode(Node $node): Collection
    {
        return Domain::query()
            ->with(['server.allocation', 'allocation'])
            ->whereNotNull('verified_at')
            ->whereHas('server', fn ($q) => $q->where('node_id', $node->id)->whereNull('status'))
            ->whereIn('server_id', DomainSettings::query()->where('enabled', true)->select('server_id'))
            ->orderBy('domain')
            ->get()
            ->map(function (Domain $domain) {
                $allocation = $domain->targetAllocation();
                if (!$allocation) {
                    return null;
                }

                return [
                    'domain' => $domain->domain,
                    'upstream' => $this->upstreamHost($allocation) . ':' . $allocation->port,
                    'force_https' => $domain->force_https,
                    'hsts' => $domain->hsts,
                ];
            })
            ->filter()
            ->values();
    }

    /**
     * Agen node melaporkan domain yang sertifikatnya sudah aktif.
     */
    public function reportSsl(Node $node, array $activeDomains): int
    {
        $active = array_map(fn ($d) => strtolower((string) $d), $activeDomains);
        $now = CarbonImmutable::now();
        $count = 0;

        Domain::query()
            ->whereHas('server', fn ($q) => $q->where('node_id', $node->id))
            ->get()
            ->each(function (Domain $domain) use ($active, $now, &$count) {
                $isActive = $domain->verified_at && in_array($domain->domain, $active, true);
                $domain->ssl_active_at = $isActive ? ($domain->ssl_active_at ?? $now) : null;
                if ($domain->isDirty('ssl_active_at')) {
                    $domain->save();
                }
                $count += $isActive ? 1 : 0;
            });

        return $count;
    }

    /**
     * @throws DisplayException
     */
    private function validateName(string $input): string
    {
        $name = Domain::normalize($input);
        if (!Domain::isValidHostname($name)) {
            throw new DisplayException('Enter a valid domain such as app.example.com (no http://, paths or wildcards).');
        }

        $blocked = array_map('strtolower', array_filter(array_merge(
            config('xdpanel.domains.blocked', []),
            [parse_url((string) config('app.url'), PHP_URL_HOST)],
            Node::query()->pluck('fqdn')->all(),
        )));
        foreach ($blocked as $b) {
            if ($name === $b || str_ends_with($name, '.' . $b)) {
                throw new DisplayException('This domain cannot be used.');
            }
        }

        $existing = Domain::query()->where('domain', $name)->first();
        if ($existing) {
            // Anti "squatting": domain yang tidak pernah diverifikasi lebih dari 24 jam boleh diklaim server lain.
            if ($existing->verified_at === null && $existing->created_at->lt(now()->subDay())) {
                $existing->delete();
            } else {
                throw new DisplayException('This domain is already in use.');
            }
        }

        return $name;
    }

    /**
     * @throws DisplayException
     */
    private function validateAllocation(Server $server, mixed $allocationId): ?int
    {
        if ($allocationId === null || $allocationId === '' || (int) $allocationId === $server->allocation_id) {
            return null; // ikut allocation utama
        }

        $exists = Allocation::query()->where('id', (int) $allocationId)->where('server_id', $server->id)->exists();
        if (!$exists) {
            throw new DisplayException('The selected port does not belong to this server.');
        }

        return (int) $allocationId;
    }

    private function upstreamHost(Allocation $allocation): string
    {
        return in_array($allocation->ip, ['0.0.0.0', '::', ''], true) ? '127.0.0.1' : $allocation->ip;
    }

    /** @return string[] */
    private function resolveIps(string $host): array
    {
        $ips = array_merge($this->records($host, DNS_A, 'ip'), $this->records($host, DNS_AAAA, 'ipv6'));

        return array_values(array_unique($ips));
    }

    /** @return string[] */
    private function records(string $host, int $type, string $field): array
    {
        $records = @dns_get_record($host, $type);

        return collect($records ?: [])->pluck($field)->filter()->map(fn ($v) => rtrim((string) $v, '.'))->values()->all();
    }
}
