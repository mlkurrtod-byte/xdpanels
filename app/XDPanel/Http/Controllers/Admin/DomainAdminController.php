<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\XDPanel\Models\Domain;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Models\DomainSettings;

/**
 * Admin: atur custom domain per server (limit override, ON/OFF, hapus domain).
 * Ditampilkan di halaman Subscriptions > server.
 */
class DomainAdminController extends Controller
{
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    public function update(Request $request, Server $server): RedirectResponse
    {
        $data = $request->validate([
            'domain_limit' => 'nullable|integer|min:0|max:100',
            'domains_enabled' => 'required|boolean',
        ]);

        $settings = DomainSettings::forServer($server);
        $settings->domain_limit = $data['domain_limit'] ?? null;
        $settings->enabled = (bool) $data['domains_enabled'];
        $settings->save();

        $this->alert->success("Custom domain settings saved for {$server->name}.")->flash();

        return redirect()->route('admin.xd.subscriptions.edit', $server->id);
    }

    public function destroy(Server $server, int $domain): RedirectResponse
    {
        $model = Domain::query()->where('server_id', $server->id)->findOrFail($domain);
        $model->delete();

        $this->alert->success("Domain {$model->domain} removed from {$server->name}.")->flash();

        return redirect()->route('admin.xd.subscriptions.edit', $server->id);
    }
}
