<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Client;

use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Server;
use Pterodactyl\Facades\Activity;
use Pterodactyl\XDPanel\Models\Domain;
use Pterodactyl\XDPanel\Models\DomainSettings;
use Pterodactyl\XDPanel\Services\DomainService;
use Pterodactyl\Http\Controllers\Controller;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Pterodactyl\XDPanel\Http\Requests\Domains\GetDomainsRequest;
use Pterodactyl\XDPanel\Http\Requests\Domains\StoreDomainRequest;
use Pterodactyl\XDPanel\Http\Requests\Domains\DeleteDomainRequest;
use Pterodactyl\XDPanel\Http\Requests\Domains\UpdateDomainRequest;
use Pterodactyl\XDPanel\Http\Requests\Domains\DomainSettingsRequest;

/**
 * XD Panel: custom domain milik server.
 * Prefix: /api/client/xd/servers/{server}/domains
 */
class DomainController extends Controller
{
    public function __construct(private DomainService $service)
    {
    }

    public function index(GetDomainsRequest $request, Server $server): JsonResponse
    {
        $settings = DomainSettings::forServer($server);
        $domains = Domain::query()->with(['server.node', 'server.allocation', 'allocation'])
            ->where('server_id', $server->id)
            ->orderBy('domain')
            ->get();
        $target = $this->service->proxyTarget($server->node);

        return new JsonResponse([
            'data' => $domains->map(fn (Domain $d) => $this->present($d, $settings, $target))->values(),
            'meta' => [
                'enabled' => $settings->enabled,
                'limit' => $settings->limit(),
                'used' => $domains->count(),
                'proxy_ip' => $target['ip'],
                'proxy_host' => $target['host'],
            ],
        ]);
    }

    public function view(GetDomainsRequest $request, Server $server, int $domain): JsonResponse
    {
        $model = $this->find($server, $domain);

        return new JsonResponse(['data' => $this->present($model)]);
    }

    public function settings(DomainSettingsRequest $request, Server $server): JsonResponse
    {
        $settings = DomainSettings::forServer($server);
        $settings->enabled = $request->boolean('enabled');
        $settings->save();

        Activity::event($settings->enabled ? 'server:domain.enable' : 'server:domain.disable')->log();

        return new JsonResponse(['enabled' => $settings->enabled]);
    }

    public function store(StoreDomainRequest $request, Server $server): JsonResponse
    {
        $domain = $this->service->create($server, $request->validated());

        Activity::event('server:domain.create')->property('domain', $domain->domain)->log();

        return new JsonResponse(['data' => $this->present($domain->fresh())], Response::HTTP_CREATED);
    }

    public function update(UpdateDomainRequest $request, Server $server, int $domain): JsonResponse
    {
        $model = $this->service->update($this->find($server, $domain), $request->validated());

        Activity::event('server:domain.update')->property('domain', $model->domain)->log();

        return new JsonResponse(['data' => $this->present($model->fresh())]);
    }

    public function check(UpdateDomainRequest $request, Server $server, int $domain): JsonResponse
    {
        $model = $this->service->check($this->find($server, $domain));

        return new JsonResponse(['data' => $this->present($model)]);
    }

    public function delete(DeleteDomainRequest $request, Server $server, int $domain): Response
    {
        $model = $this->find($server, $domain);
        $model->delete();

        Activity::event('server:domain.delete')->property('domain', $model->domain)->log();

        return response()->noContent();
    }

    private function find(Server $server, int $id): Domain
    {
        $domain = Domain::query()->where('server_id', $server->id)->find($id);
        if (!$domain) {
            throw new NotFoundHttpException('The requested domain was not found for this server.');
        }

        return $domain;
    }

    private function present(Domain $domain, ?DomainSettings $settings = null, ?array $target = null): array
    {
        $settings ??= DomainSettings::forServer($domain->server);
        $target ??= $this->service->proxyTarget($domain->server->node);
        $allocation = $domain->targetAllocation();

        return [
            'id' => $domain->id,
            'domain' => $domain->domain,
            'status' => $domain->status($settings->enabled),
            'allocation_id' => $allocation?->id,
            'target' => $allocation ? ($allocation->alias ?: $allocation->ip) . ':' . $allocation->port : null,
            'force_https' => $domain->force_https,
            'hsts' => $domain->hsts,
            'dns' => [
                'a' => ['name' => $domain->domain, 'value' => $target['ip']],
                'cname' => ['name' => $domain->domain, 'value' => $target['host']],
                'txt' => ['name' => $domain->txtName(), 'value' => $domain->txtValue()],
            ],
            'dns_ok' => $domain->dns_ok_at !== null,
            'verified' => $domain->verified_at !== null,
            'ssl_active' => $domain->ssl_active_at !== null,
            'last_checked_at' => $domain->last_checked_at?->toAtomString(),
            'last_error' => $domain->last_error,
            'created_at' => $domain->created_at->toAtomString(),
        ];
    }
}
