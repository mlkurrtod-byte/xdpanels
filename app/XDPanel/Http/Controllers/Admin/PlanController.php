<?php

namespace Pterodactyl\XDPanel\Http\Controllers\Admin;

use Illuminate\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Location;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\XDPanel\Http\Requests\PlanFormRequest;

/**
 * Admin CRUD paket hosting (tabel platform_plans) — tampil di landing & /plans.
 */
class PlanController extends Controller
{
    public function __construct(private AlertsMessageBag $alert)
    {
    }

    public function index(): View
    {
        return view('admin.xdpanel.plans.index', [
            'plans' => Plan::query()->orderBy('sort')->orderBy('price')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.xdpanel.plans.form', array_merge($this->planFormLookups(), [
            'plan' => new Plan([
                'billing_period' => 'monthly',
                'cpu' => 100,
                'swap' => 0,
                'io' => 500,
                'databases' => 1,
                'backups' => 1,
                'allocations' => 1,
                'domains' => 1,
                'is_active' => true,
                'sort' => (int) Plan::query()->max('sort') + 10,
            ]),
        ]));
    }

    public function store(PlanFormRequest $request): RedirectResponse
    {
        $plan = Plan::query()->create($request->planData());
        $this->alert->success("Plan {$plan->name} created.")->flash();

        return redirect()->route('admin.xd.plans');
    }

    public function edit(Plan $plan): View
    {
        return view('admin.xdpanel.plans.form', array_merge($this->planFormLookups(), ['plan' => $plan]));
    }

    private function planFormLookups(): array
    {
        return [
            'eggs' => Egg::query()->with('nest')->orderBy('name')->get(),
            'nodes' => Node::query()->orderBy('name')->get(),
            'locations' => Location::query()->orderBy('short')->get(),
        ];
    }

    public function update(PlanFormRequest $request, Plan $plan): RedirectResponse
    {
        $plan->update($request->planData());
        $this->alert->success("Plan {$plan->name} updated.")->flash();

        return redirect()->route('admin.xd.plans');
    }

    public function toggle(Plan $plan): RedirectResponse
    {
        $plan->update(['is_active' => !$plan->is_active]);
        $this->alert->success("Plan {$plan->name} is now " . ($plan->is_active ? 'active (shown on the website).' : 'inactive (hidden).'))->flash();

        return redirect()->route('admin.xd.plans');
    }

    /**
     * Tukar urutan dengan paket di atas/bawahnya. Urutan dinormalisasi (10, 20, 30, ...)
     * supaya nilai sort yang sama/acak tetap menghasilkan perpindahan yang benar.
     */
    public function move(Plan $plan, string $direction): RedirectResponse
    {
        DB::transaction(function () use ($plan, $direction) {
            $ordered = Plan::query()->orderBy('sort')->orderBy('price')->orderBy('id')->lockForUpdate()->get()->values();
            $index = $ordered->search(fn (Plan $p) => $p->id === $plan->id);
            $target = $direction === 'up' ? $index - 1 : $index + 1;

            if ($index === false || $target < 0 || $target >= $ordered->count()) {
                return;
            }

            $items = $ordered->all();
            [$items[$index], $items[$target]] = [$items[$target], $items[$index]];

            foreach (array_values($items) as $position => $item) {
                $item->update(['sort' => ($position + 1) * 10]);
            }
        });

        return redirect()->route('admin.xd.plans');
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $name = $plan->name;
        $plan->delete();
        $this->alert->success("Plan {$name} deleted.")->flash();

        return redirect()->route('admin.xd.plans');
    }
}
