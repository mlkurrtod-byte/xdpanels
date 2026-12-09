@php
    /** @var \Pterodactyl\XDPanel\Models\Plan $plan */
    $shopOpen = \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance()->isOpen();
    $externalOrder = config('xdpanel.order_url');
    $btnClass = 'xs-btn ' . ($plan->featured ? 'xs-btn-primary' : 'xs-btn-outline') . ' xs-btn-block';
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
    @if ($shopOpen)
        @auth
            <form method="POST" action="{{ route('xd.shop.order.store', $plan) }}">
                @csrf
                <button type="submit" class="{{ $btnClass }}">Pesan {{ $plan->name }}</button>
            </form>
        @else
            <a href="{{ route('xd.shop.order', $plan) }}" class="{{ $btnClass }}">Pesan {{ $plan->name }}</a>
        @endauth
    @elseif ($externalOrder)
        <a href="{{ $externalOrder }}" target="_blank" rel="noopener" class="{{ $btnClass }}">Pesan {{ $plan->name }}</a>
    @else
        <span class="xs-btn xs-btn-disabled xs-btn-block" title="Aktifkan shop di Admin → Shop">Segera hadir</span>
    @endif
</article>