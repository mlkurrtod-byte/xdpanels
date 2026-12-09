@php
    /** @var \Pterodactyl\XDPanel\Models\Plan $plan */
    $shopOn = \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance()->isReady();
    $orderUrl = $shopOn ? route('xd.shop.order', $plan) : config('xdpanel.order_url');
    $specs = [
        ['ram', 'RAM', \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->memory)],
        ['cpu', 'CPU', $plan->cpuLabel() . ' (' . $plan->cpu . '%)'],
        ['disk', 'Disk', \Pterodactyl\XDPanel\Models\Plan::formatSize($plan->disk)],
        ['db', 'Database', $plan->databases ? $plan->databases . ' MySQL' : '—'],
        ['backup', 'Backup', $plan->backups ? $plan->backups . ' slot' : '—'],
        ['port', 'Port', $plan->allocations . ' port'],
        ['globe', 'Domain', $plan->domains ? $plan->domains . ' custom + SSL' : '—'],
    ];
@endphp
<article class="xs-plan {{ $plan->featured ? 'is-featured' : '' }}">
    @if ($plan->featured)
        <span class="xs-plan-badge">Rekomendasi</span>
    @endif
    <header>
        <h3>{{ $plan->name }}</h3>
        @if ($plan->tagline)<p class="xs-plan-tagline">{{ $plan->tagline }}</p>@endif
    </header>
    <div class="xs-plan-price">
        <strong>{{ $plan->formattedPrice() }}</strong><span>{{ $plan->periodLabel() }}</span>
    </div>
    <ul class="xs-plan-specs">
        @foreach ($specs as [$icon, $label, $value])
            <li>
                <span class="xs-spec-label">@include('xdpanel.site.partials.icon', ['name' => $icon]){{ $label }}</span>
                <span class="xs-spec-value">{{ $value }}</span>
            </li>
        @endforeach
    </ul>
    @if (!empty($plan->features))
        <ul class="xs-plan-features">
            @foreach ($plan->features as $feature)
                <li>@include('xdpanel.site.partials.icon', ['name' => 'check']){{ $feature }}</li>
            @endforeach
        </ul>
    @endif
    @if ($shopOn)
        <a href="{{ route('xd.shop.order', $plan) }}" class="xs-btn {{ $plan->featured ? 'xs-btn-primary' : 'xs-btn-outline' }} xs-btn-block">Pesan {{ $plan->name }}</a>
    @elseif ($orderUrl)
        <a href="{{ $orderUrl }}" target="_blank" rel="noopener" class="xs-btn {{ $plan->featured ? 'xs-btn-primary' : 'xs-btn-outline' }} xs-btn-block">Pesan {{ $plan->name }}</a>
    @else
        <span class="xs-btn xs-btn-disabled xs-btn-block" title="Aktifkan shop di Admin">Segera hadir</span>
    @endif
</article>
