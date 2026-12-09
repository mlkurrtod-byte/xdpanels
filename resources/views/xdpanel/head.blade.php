{{-- XD Panel: favicon, font, dan CSS variables dari resources/xdpanel/tokens.json --}}
@php
    $xdTokens = json_decode(file_get_contents(resource_path('xdpanel/tokens.json')), true);
    $xdVars = [];
    foreach ($xdTokens['color']['gray'] as $k => $v) { $xdVars["--xd-gray-$k"] = $v; }
    foreach ($xdTokens['color']['accent'] as $k => $v) { $xdVars["--xd-accent-$k"] = $v; }
    foreach (['success', 'warning', 'danger', 'info', 'black'] as $k) { $xdVars["--xd-$k"] = $xdTokens['color'][$k]; }
    foreach ($xdTokens['surface'] as $k => $v) { $xdVars['--xd-' . \Illuminate\Support\Str::kebab($k)] = $v; }
    foreach ($xdTokens['radius'] as $k => $v) { $xdVars["--xd-radius-$k"] = $v; }
    foreach ($xdTokens['shadow'] as $k => $v) { $xdVars["--xd-shadow-$k"] = $v; }
    $xdVars['--xd-font-sans'] = collect($xdTokens['font']['sans'])->map(fn ($f) => str_contains($f, ' ') ? "\"$f\"" : $f)->implode(', ');
    $xdVars['--xd-font-mono'] = collect($xdTokens['font']['mono'])->map(fn ($f) => str_contains($f, ' ') ? "\"$f\"" : $f)->implode(', ');
@endphp
<link rel="icon" type="image/png" sizes="32x32" href="{{ config('xdpanel.favicon.32') }}">
<link rel="icon" type="image/png" sizes="16x16" href="{{ config('xdpanel.favicon.16') }}">
<link rel="apple-touch-icon" sizes="180x180" href="{{ config('xdpanel.favicon.180') }}">
<meta name="theme-color" content="{{ config('xdpanel.theme_color') }}">
<style>
    @font-face {
        font-family: 'Inter Variable';
        font-style: normal;
        font-display: swap;
        font-weight: 100 900;
        src: url('/xdpanel/fonts/inter-latin-wght-normal.woff2') format('woff2-variations');
    }
    :root {
@foreach ($xdVars as $name => $value)
        {{ $name }}: {!! strip_tags($value) !!};
@endforeach
    }
</style>
