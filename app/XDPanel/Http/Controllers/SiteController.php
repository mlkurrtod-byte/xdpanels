<?php

namespace Pterodactyl\XDPanel\Http\Controllers;

use Illuminate\View\View;
use Illuminate\Support\Collection;
use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Node;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Location;
use Pterodactyl\XDPanel\Models\Plan;
use Pterodactyl\Http\Controllers\Controller;

/**
 * XD Panel public website (landing & plans). Semua data dari database — tidak ada angka dummy.
 */
class SiteController extends Controller
{
    public function landing(): View
    {
        $plans = Plan::query()->active()->get();

        return view('xdpanel.site.landing', [
            'featuredPlans' => $this->pickFeatured($plans),
            'planCount' => $plans->count(),
            'startingPrice' => $plans->min('price'),
            'runtimeGroups' => $groups = $this->runtimeGroups(),
            'runtimes' => $groups->flatten(1),
            'stats' => $this->stats(),
        ]);
    }

    public function plans(): View
    {
        return view('xdpanel.site.plans', [
            'plans' => Plan::query()->active()->get(),
            'runtimes' => $this->runtimeGroups()->flatten(1),
        ]);
    }

    /**
     * Tiga paket untuk landing: featured di tengah, diapit paket di sekitarnya.
     */
    private function pickFeatured($plans)
    {
        if ($plans->count() <= 3) {
            return $plans;
        }

        $index = $plans->search(fn (Plan $p) => $p->featured);
        $index = $index === false ? 1 : $index;
        $start = max(0, min($index - 1, $plans->count() - 3));

        return $plans->slice($start, 3)->values();
    }

    /**
     * Runtime yang benar-benar tersedia, dikelompokkan sesuai config('xdpanel.runtime_groups').
     * Grup tanpa egg tidak ditampilkan.
     */
    private function runtimeGroups(): Collection
    {
        return collect(config('xdpanel.runtime_groups', []))
            ->map(fn (array $nest) => Egg::query()
                ->whereHas('nest', function ($q) use ($nest) {
                    $q->where('name', $nest['name']);
                    if (!empty($nest['author'])) {
                        $q->where('author', $nest['author']);
                    }
                })
                ->orderBy('name')
                ->get(['id', 'name', 'description']))
            ->filter(fn (Collection $eggs) => $eggs->isNotEmpty());
    }

    /**
     * Statistik nyata. Item bernilai 0 tidak ditampilkan di landing.
     */
    private function stats(): array
    {
        return array_filter([
            'Server aktif' => Server::query()->whereNull('status')->count(),
            'Node' => Node::query()->count(),
            'Lokasi' => Location::query()->count(),
        ]);
    }
}
