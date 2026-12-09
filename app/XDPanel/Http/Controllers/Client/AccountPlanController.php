<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Models\Server;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Models\Subscription;

/**
 * Paket & masa berlaku untuk server MILIK user yang login (subuser tidak melihat info tagihan).
 */
class AccountPlanController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $servers = Server::query()
            ->where('owner_id', $request->user()->id)
            ->orderBy('name')
            ->get();

        $subscriptions = Subscription::query()
            ->whereIn('server_id', $servers->pluck('id'))
            ->get()
            ->keyBy('server_id');

        return new JsonResponse([
            'data' => $servers->map(function (Server $server) use ($subscriptions) {
                $sub = $subscriptions->get($server->id);

                return [
                    'server' => [
                        'identifier' => $server->uuidShort,
                        'name' => $server->name,
                        'status' => $server->status,
                        'limits' => [
                            'memory' => $server->memory,
                            'cpu' => $server->cpu,
                            'disk' => $server->disk,
                            'databases' => $server->database_limit,
                            'backups' => $server->backup_limit,
                            'allocations' => $server->allocation_limit,
                        ],
                    ],
                    'subscription' => $sub ? [
                        'plan_name' => $sub->plan_name,
                        'price' => $sub->price,
                        'price_label' => $sub->formattedPrice(),
                        'period_label' => $sub->periodLabel(),
                        'billing_period' => $sub->billing_period,
                        'starts_at' => $sub->starts_at?->toAtomString(),
                        'expires_at' => $sub->expires_at?->toAtomString(),
                        'days_left' => $sub->daysLeft(),
                        'status' => $sub->status(),
                        'status_label' => Subscription::statusLabel($sub->status()),
                    ] : null,
                ];
            })->values(),
            'meta' => [
                'expiring_days' => Subscription::EXPIRING_DAYS,
                'plans_url' => route('xd.plans'),
            ],
        ]);
    }
}
