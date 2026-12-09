<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('xdpanel.name')) | {{ config('xdpanel.name') }}</title>
    <meta name="description" content="@yield('description', config('xdpanel.name') . ' — ' . config('xdpanel.tagline'))">
    @include('xdpanel.head')
    <link rel="stylesheet" href="/xdpanel/site.css?v={{ @filemtime(public_path('xdpanel/site.css')) }}">
</head>
<body class="xs-body">
    <div class="xs-bg" aria-hidden="true"></div>

    <header class="xs-nav">
        <div class="xs-container xs-nav-inner">
            <a href="{{ route('xd.landing') }}" class="xs-brand">
                <img src="{{ config('xdpanel.logo_mark') }}" alt="">
                <span>{{ config('xdpanel.name') }}</span>
            </a>
            <input type="checkbox" id="xs-menu" class="xs-menu-toggle" aria-label="Menu">
            <label for="xs-menu" class="xs-burger" aria-hidden="true"><span></span><span></span><span></span></label>
            <nav class="xs-links">
                <a href="{{ route('xd.landing') }}#fitur">Fitur</a>
                <a href="{{ route('xd.landing') }}#runtime">Runtime</a>
                <a href="{{ route('xd.plans') }}" class="{{ request()->routeIs('xd.plans') ? 'is-active' : '' }}">Harga</a>
                <span class="xs-links-sep"></span>
                @auth
                    <a href="{{ route('index') }}" class="xs-btn xs-btn-primary xs-btn-sm">Dashboard</a>
                @else
                    <a href="{{ route('auth.login') }}" class="xs-btn xs-btn-ghost xs-btn-sm">Masuk</a>
                    <a href="{{ route('xd.plans') }}" class="xs-btn xs-btn-primary xs-btn-sm">Lihat Paket</a>
                @endauth
            </nav>
        </div>
    </header>

    <main>
        @yield('content')
    </main>

    <footer class="xs-footer">
        <div class="xs-container xs-footer-inner">
            <div class="xs-footer-brand">
                <a href="{{ route('xd.landing') }}" class="xs-brand">
                    <img src="{{ config('xdpanel.logo_mark') }}" alt="">
                    <span>{{ config('xdpanel.name') }}</span>
                </a>
                <p>{{ config('xdpanel.tagline') }}</p>
            </div>
            <div class="xs-footer-links">
                <a href="{{ route('xd.plans') }}">Harga</a>
                <a href="{{ route('xd.landing') }}#runtime">Runtime</a>
                <a href="{{ route('auth.login') }}">Masuk Panel</a>
            </div>
        </div>
        <div class="xs-container xs-footer-bottom">
            <span>&copy; {{ date('Y') }} {{ config('xdpanel.name') }}</span>
            <span>Powered by <a href="https://pterodactyl.io" target="_blank" rel="noopener nofollow noreferrer">Pterodactyl&reg;</a></span>
        </div>
    </footer>
</body>
</html>
