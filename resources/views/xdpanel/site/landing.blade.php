@extends('xdpanel.site.layout')

@section('title', 'Panel Server untuk Bot, Web & Minecraft')

@php
    $fmt = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $appNames = optional($runtimeGroups->get('Bot & Aplikasi'))->pluck('name');
    $runtimeNames = collect($appNames)
        ->when($runtimeGroups->has('Minecraft'), fn ($c) => $c->push('server Minecraft Java & Bedrock'))
        ->when($runtimeGroups->has('Web Hosting'), fn ($c) => $c->push('website PHP/statis'))
        ->implode(', ');
@endphp

@section('content')
{{-- HERO --}}
<section class="xs-hero">
    <div class="xs-container xs-hero-grid">
        <div class="xs-hero-copy">
            <span class="xs-eyebrow"><span class="xs-pulse"></span> Panel Server</span>
            <h1>Jalankan bot, web &amp; Minecraft <span class="xs-gradient-text">tanpa ribet urus server.</span></h1>
            <p class="xs-lead">
                Deploy {{ $runtimeNames ?: 'aplikasi kamu' }} di server terisolasi.
                Kelola semuanya dari satu panel: console real-time, file manager, backup, dan jadwal otomatis.
            </p>
            <div class="xs-hero-cta">
                <a href="{{ route('xd.plans') }}" class="xs-btn xs-btn-primary xs-btn-lg">
                    Lihat Paket @if($startingPrice) &mdash; mulai {{ $fmt($startingPrice) }}/bln @endif
                    @include('xdpanel.site.partials.icon', ['name' => 'arrow'])
                </a>
                @auth
                    <a href="{{ route('index') }}" class="xs-btn xs-btn-ghost xs-btn-lg">Buka Dashboard</a>
                @else
                    <a href="{{ route('auth.login') }}" class="xs-btn xs-btn-ghost xs-btn-lg">Masuk ke Panel</a>
                @endauth
            </div>
            <ul class="xs-hero-points">
                <li>@include('xdpanel.site.partials.icon', ['name' => 'check']) Harga dalam Rupiah</li>
                <li>@include('xdpanel.site.partials.icon', ['name' => 'check']) Akses SFTP &amp; console</li>
                <li>@include('xdpanel.site.partials.icon', ['name' => 'check']) Resource terisolasi per server</li>
            </ul>
        </div>

        {{-- Ilustrasi tampilan panel (bukan data live) --}}
        <div class="xs-hero-visual" aria-hidden="true">
            <div class="xs-window">
                <div class="xs-window-bar">
                    <span></span><span></span><span></span>
                    <em>panel &middot; my-discord-bot</em>
                </div>
                <div class="xs-window-body">
                    <div class="xs-window-head">
                        <div>
                            <strong>my-discord-bot</strong>
                            <small>NodeJS &middot; XD Micro</small>
                        </div>
                        <span class="xs-status"><i></i> Running</span>
                    </div>
                    <div class="xs-term">
                        <p><b>container@xdpanel~</b> npm install --omit=dev</p>
                        <p class="dim">added 84 packages in 3s</p>
                        <p><b>container@xdpanel~</b> node index.js</p>
                        <p class="ok">✔ Logged in as MyBot#0420</p>
                        <p class="ok">✔ Slash commands registered</p>
                        <p class="dim">Listening for events…<span class="xs-caret"></span></p>
                    </div>
                    <div class="xs-window-meters">
                        <div><small>CPU</small><span class="xs-bar"><i style="width:34%"></i></span></div>
                        <div><small>RAM</small><span class="xs-bar"><i style="width:52%"></i></span></div>
                        <div><small>Disk</small><span class="xs-bar"><i style="width:21%"></i></span></div>
                    </div>
                    <div class="xs-window-actions">
                        <span class="is-on">Start</span><span>Restart</span><span class="is-danger">Stop</span>
                    </div>
                </div>
            </div>
            <div class="xs-glow"></div>
        </div>
    </div>
</section>

{{-- STAT STRIP (data nyata) --}}
<section class="xs-container">
    <div class="xs-strip">
        <div><strong>{{ $runtimes->count() }}</strong><span>Runtime siap pakai</span></div>
        <div><strong>{{ $planCount }}</strong><span>Pilihan paket</span></div>
        @if ($startingPrice)
            <div><strong>{{ $fmt($startingPrice) }}</strong><span>Harga mulai / bulan</span></div>
        @endif
        @foreach ($stats as $label => $value)
            <div><strong>{{ number_format($value, 0, ',', '.') }}</strong><span>{{ $label }}</span></div>
        @endforeach
    </div>
</section>

{{-- FEATURES --}}
<section id="fitur" class="xs-section">
    <div class="xs-container">
        <div class="xs-section-head">
            <span class="xs-kicker">Fitur panel</span>
            <h2>Semua yang kamu butuh untuk mengelola server</h2>
            <p>Semua alat pengelolaan server ada dalam satu panel.</p>
        </div>
        <div class="xs-features">
            @foreach ([
                ['console', 'Console real-time', 'Lihat log dan kirim perintah langsung ke aplikasi, plus tombol start, restart, dan stop.'],
                ['folder', 'File manager & SFTP', 'Upload, edit, ekstrak arsip dari browser, atau sambungkan lewat SFTP.'],
                ['backup', 'Backup sekali klik', 'Simpan snapshot server dan pulihkan kapan saja sesuai kuota paket.'],
                ['clock', 'Jadwal otomatis', 'Restart harian, jalankan perintah, atau backup terjadwal dengan cron.'],
                ['db', 'Database MySQL', 'Buat database untuk aplikasi kamu langsung dari panel.'],
                ['users', 'Subuser & API', 'Bagikan akses ke tim dengan izin terpisah, atau otomatisasi lewat API.'],
            ] as [$icon, $title, $text])
                <div class="xs-feature">
                    <div class="xs-feature-icon">@include('xdpanel.site.partials.icon', ['name' => $icon])</div>
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- RUNTIMES (dari egg yang tersedia) --}}
@if ($runtimes->isNotEmpty())
<section id="runtime" class="xs-section xs-section-alt">
    <div class="xs-container">
        <div class="xs-section-head">
            <span class="xs-kicker">Runtime</span>
            <h2>Bot, web app, atau Minecraft</h2>
            <p>Setiap paket bisa memakai runtime mana saja di bawah ini.</p>
        </div>
        @foreach ($runtimeGroups as $groupName => $eggs)
            <h3 class="xs-group-title">{{ $groupName }}</h3>
            <div class="xs-runtimes">
                @foreach ($eggs as $egg)
                    <div class="xs-runtime">
                        @include('xdpanel.site.partials.runtime-mark', ['name' => $egg->name])
                        <div>
                            <h3>{{ $egg->name }}</h3>
                            <p>{{ \Illuminate\Support\Str::limit($egg->description, 110) }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>
@endif

{{-- PRICING PREVIEW --}}
@if ($featuredPlans->isNotEmpty())
<section class="xs-section">
    <div class="xs-container">
        <div class="xs-section-head">
            <span class="xs-kicker">Harga</span>
            <h2>Paket populer, harga Rupiah</h2>
            <p>Bayar bulanan. Spesifikasi jelas, tanpa biaya tersembunyi.</p>
        </div>
        <div class="xs-plans xs-plans-3">
            @foreach ($featuredPlans as $plan)
                @include('xdpanel.site.partials.plan-card', ['plan' => $plan])
            @endforeach
        </div>
        <div class="xs-center">
            <a href="{{ route('xd.plans') }}" class="xs-btn xs-btn-ghost">Lihat semua {{ $planCount }} paket @include('xdpanel.site.partials.icon', ['name' => 'arrow'])</a>
        </div>
    </div>
</section>
@endif

{{-- CTA --}}
<section class="xs-container">
    <div class="xs-cta">
        <div>
            <h2>Siap online hari ini?</h2>
            <p>Pilih paket yang pas, lalu kelola server kamu dari {{ config('xdpanel.name') }}.</p>
        </div>
        <a href="{{ route('xd.plans') }}" class="xs-btn xs-btn-light xs-btn-lg">Lihat Paket</a>
    </div>
</section>
@endsection
