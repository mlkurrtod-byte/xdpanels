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
            'runtimeNests' => $this->runtimeNests($this->runtimeGroups()),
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
            ->map(function (array $group) {
                // Bentuk lama ['name' => 'Nest'] tetap didukung.
                $names = $group['nests'] ?? [$group['name'] ?? ''];

                return Egg::query()
                    ->with('nest:id,name')
                    ->whereHas('nest', function ($q) use ($names, $group) {
                        $q->whereIn('name', $names);
                        if (!empty($group['author'])) {
                            $q->where('author', $group['author']);
                        }
                    })
                    ->get(['id', 'nest_id', 'name', 'description'])
                    // Urut sesuai urutan nest di config, lalu nama egg.
                    ->sortBy([
                        fn (Egg $a, Egg $b) => array_search($a->nest->name, $names) <=> array_search($b->nest->name, $names),
                        fn (Egg $a, Egg $b) => strcasecmp($a->name, $b->name),
                    ])
                    ->values();
            })
            ->filter(fn (Collection $eggs) => $eggs->isNotEmpty());
    }

    /**
     * Nama nest yang punya egg, urut sesuai config (untuk chip di halaman paket).
     */
    private function runtimeNests(Collection $groups): Collection
    {
        return $groups->flatten(1)->map(fn (Egg $egg) => $egg->nest->name)->unique()->values();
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
