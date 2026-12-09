@extends('xdpanel.site.layout')

@section('title', 'Paket & Harga')

@php
    $rows = [
        ['Harga / bulan', fn ($p) => $p->formattedPrice()],
        ['RAM', fn ($p) => \Pterodactyl\XDPanel\Models\Plan::formatSize($p->memory)],
        ['CPU', fn ($p) => $p->cpuLabel()],
        ['Disk', fn ($p) => \Pterodactyl\XDPanel\Models\Plan::formatSize($p->disk)],
        ['Database MySQL', fn ($p) => $p->databases ?: '—'],
        ['Slot backup', fn ($p) => $p->backups ?: '—'],
        ['Port', fn ($p) => $p->allocations],
        ['Custom domain + SSL', fn ($p) => $p->domains ?: '—'],
    ];
@endphp

@section('content')
<section class="xs-page-head">
    <div class="xs-container">
        <span class="xs-kicker">Paket &amp; Harga</span>
        <h1>Pilih paket sesuai kebutuhan</h1>
        <p class="xs-lead">Semua harga dalam Rupiah per bulan. Setiap paket bisa menjalankan runtime apa pun yang tersedia.</p>
        @if ($runtimeNests->isNotEmpty())
            <div class="xs-chips">
                @foreach ($runtimeNests as $nestName)
                    <span class="xs-chip">@include('xdpanel.site.partials.runtime-mark', ['name' => $nestName]) {{ $nestName }}</span>
                @endforeach
            </div>
        @endif
    </div>
</section>

<section class="xs-section xs-section-tight">
    <div class="xs-container">
        @if ($plans->isEmpty())
            <div class="xs-empty">Belum ada paket aktif. Silakan cek kembali nanti.</div>
        @else
            <div class="xs-plans">
                @foreach ($plans as $plan)
                    @include('xdpanel.site.partials.plan-card', ['plan' => $plan])
                @endforeach
            </div>
        @endif
    </div>
</section>

@if ($plans->isNotEmpty())
<section class="xs-section xs-section-tight">
    <div class="xs-container">
        <div class="xs-section-head xs-left">
            <h2>Bandingkan paket</h2>
        </div>
        <div class="xs-table-wrap">
            <table class="xs-compare">
                <thead>
                    <tr>
                        <th></th>
                        @foreach ($plans as $plan)
                            <th class="{{ $plan->featured ? 'is-featured' : '' }}">{{ $plan->name }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as [$label, $value])
                        <tr>
                            <th>{{ $label }}</th>
                            @foreach ($plans as $plan)
                                <td class="{{ $plan->featured ? 'is-featured' : '' }}">{{ $value($plan) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

<section class="xs-section xs-section-tight">
    <div class="xs-container">
        <div class="xs-included">
            <h3>Termasuk di semua paket</h3>
            <ul>
                @foreach (['Console real-time & kontrol power', 'File manager di browser & akses SFTP', 'Jadwal otomatis (cron)', 'Subuser dengan izin terpisah', 'Akses API client', 'Web app jalan di IP:port server, bisa pakai domain sendiri', 'Pilih runtime: ' . ($runtimeNests->implode(', ') ?: '-')] as $item)
                    <li>@include('xdpanel.site.partials.icon', ['name' => 'check']) {{ $item }}</li>
                @endforeach
            </ul>
            @php $shopOpen = \Pterodactyl\XDPanel\Shop\Models\ShopSettings::instance()->isOpen(); @endphp
            @unless ($shopOpen || config('xdpanel.order_url'))
                <p class="xs-note">Pemesanan otomatis sedang tidak aktif. Admin dapat mengaktifkannya di Shop settings.</p>
            @endunless
        </div>
    </div>
</section>
@endif
@endsection
