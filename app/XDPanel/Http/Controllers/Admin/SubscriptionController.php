<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Admin;

use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\XDPanel\Models\Plan;
use Illuminate\Database\Eloquent\Builder;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Models\Subscription;
use Pterodactyl\XDPanel\Models\Domain;
use Pterodactyl\XDPanel\Models\DomainSettings;
use Pterodactyl\XDPanel\Services\SubscriptionService;
use Pterodactyl\XDPanel\Http\Requests\SubscriptionFormRequest;

/**
 * Admin: pasang paket ke server, atur masa berlaku, perpanjang.
 */
class SubscriptionController extends Controller
{
    public const FILTERS = [
        'all' => 'All',
        'active' => 'Active',
        'expiring' => 'Expiring soon',
        'expired' => 'Expired',
        'none' => 'No plan',
    ];

    public function __construct(private AlertsMessageBag $alert, private SubscriptionService $service)
    {
    }

    public function index(Request $request): View
    {
        $filter = array_key_exists($request->query('status'), self::FILTERS) ? $request->query('status') : 'all';

        $counts = [];
        foreach (array_keys(self::FILTERS) as $key) {
            $counts[$key] = $this->filtered(Server::query(), $key)->count();
        }

        $servers = $this->filtered(Server::query()->with('user'), $filter)
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        $subscriptions = Subscription::query()
            ->whereIn('server_id', $servers->pluck('id'))
            ->get()
            ->keyBy('server_id');

        return view('admin.xdpanel.subscriptions.index', [
            'servers' => $servers,
            'subscriptions' => $subscriptions,
            'filter' => $filter,
            'filters' => self::FILTERS,
            'counts' => $counts,
        ]);
    }

    public function edit(Server $server): View
    {
        $subscription = Subscription::query()->where('server_id', $server->id)->first();
        $plans = Plan::query()->orderBy('sort')->orderBy('price')->get();
        $today = CarbonImmutable::today();
        $defaultPlan = $subscription?->plan ?? $plans->firstWhere('is_active', true) ?? $plans->first();

        return view('admin.xdpanel.subscriptions.form', [
            'server' => $server->loadMissing('user'),
            'subscription' => $subscription,
            'plans' => $plans,
            'selectedPlanId' => old('plan_id', $subscription?->plan_id ?? $defaultPlan?->id),
            'startsAt' => old('starts_at', ($subscription?->starts_at ?? $today)->format('Y-m-d')),
            'expiresAt' => old('expires_at', $subscription
                ? $subscription->expires_at?->format('Y-m-d')
                : ($defaultPlan ? Subscription::addPeriods($today, $defaultPlan->billing_period)->format('Y-m-d') : null)),
            'noExpiry' => (bool) old('no_expiry', $subscription && is_null($subscription->expires_at)),
            'domainSettings' => DomainSettings::forServer($server),
            'domains' => Domain::query()->where('server_id', $server->id)->orderBy('domain')->get(),
        ]);
    }

    public function update(SubscriptionFormRequest $request, Server $server): RedirectResponse
    {
        /** @var Plan $plan */
        $plan = Plan::query()->findOrFail($request->integer('plan_id'));
        $subscription = $this->service->assign($server, $plan, $request->startsAt(), $request->expiresAt());

        $this->alert->success("Plan {$plan->name} saved for server {$server->name}.")->flash();
        $this->syncServer($subscription);

        return redirect()->route('admin.xd.subscriptions.edit', $server->id);
    }

    public function renew(Request $request, Server $server): RedirectResponse
    {
        $subscription = Subscription::query()->where('server_id', $server->id)->firstOrFail();
        $periods = max(1, min(12, (int) $request->input('periods', 1)));

        try {
            $this->service->renew($subscription, $periods);
            $this->alert->success("Subscription for {$server->name} renewed until " . Subscription::formatDate($subscription->expires_at) . '.')->flash();
        } catch (\Throwable $exception) {
            $this->alert->warning(
                "Subscription for {$server->name} was renewed, but the server could not be reactivated yet ({$this->reason($exception)}). The system will retry automatically."
            )->flash();
        }

        return redirect()->back();
    }

    public function destroy(Server $server): RedirectResponse
    {
        $subscription = Subscription::query()->where('server_id', $server->id)->first();

        if ($subscription) {
            if ($subscription->suspended_at) {
                $this->alert->info('The server is still suspended. Unsuspend it manually from the server page if needed.')->flash();
            }
            $subscription->delete();
            $this->alert->success("Plan removed from server {$server->name}.")->flash();
        }

        return redirect()->route('admin.xd.subscriptions');
    }

    private function syncServer(Subscription $subscription): void
    {
        try {
            $result = $this->service->reconcile($subscription);

            if ($result === SubscriptionService::RESULT_SUSPENDED) {
                $this->alert->warning('The expiry date has already passed, so the server was suspended immediately.')->flash();
            } elseif ($result === SubscriptionService::RESULT_UNSUSPENDED) {
                $this->alert->success('Server diaktifkan kembali.')->flash();
            }
        } catch (\Throwable $exception) {
            $this->alert->warning(
                "The server status could not be updated yet ({$this->reason($exception)}). The system will retry automatically."
            )->flash();
        }
    }

    private function reason(\Throwable $exception): string
    {
        return str_contains(strtolower($exception->getMessage()), 'connect') || str_contains(class_basename($exception), 'Daemon')
            ? 'Wings is unreachable'
            : $exception->getMessage();
    }

    private function filtered(Builder $query, string $filter): Builder
    {
        $now = CarbonImmutable::now();
        $soon = $now->addDays(Subscription::EXPIRING_DAYS);
        $ids = fn (callable $scope) => $scope(Subscription::query())->select('server_id');

        return match ($filter) {
            'none' => $query->whereNotIn('id', Subscription::query()->select('server_id')),
            'expired' => $query->whereIn('id', $ids(fn ($q) => $q->where('expires_at', '<=', $now))),
            'expiring' => $query->whereIn('id', $ids(fn ($q) => $q->where('expires_at', '>', $now)->where('expires_at', '<=', $soon))),
            'active' => $query->whereIn('id', $ids(fn ($q) => $q->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', $soon)))),
            default => $query,
        };
    }
}
