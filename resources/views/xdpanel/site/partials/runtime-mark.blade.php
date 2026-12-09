@php
    // XD Panel: logo runtime. Pemetaan egg -> logo ada di resources/xdpanel/runtimes.json (dipakai juga oleh
    // panel React). SVG di public/xdpanel/runtimes/ (Simple Icons CC0; Lavalink = ikon musik Font Awesome).
    static $xdRuntimes = null;
    $xdRuntimes ??= json_decode(file_get_contents(resource_path('xdpanel/runtimes.json')), true);
    $key = strtolower(preg_replace('/[^a-z0-9]/i', '', $name));
    $key = $xdRuntimes['aliases'][$key] ?? $key;
    $mark = $xdRuntimes['marks'][$key] ?? null;
    $svgPath = $mark ? public_path("xdpanel/runtimes/{$mark['file']}.svg") : null;
    $svg = $svgPath && is_file($svgPath) ? file_get_contents($svgPath) : null;
    if ($svg) {
        // Warna logo lewat currentColor; title bawaan dibuang (nama runtime sudah tertulis di sebelahnya).
        $size = (int) $mark['scale'] . '%';
        $svg = preg_replace('/<title>.*?<\/title>/s', '', $svg);
        $svg = str_replace('<svg ', '<svg aria-hidden="true" focusable="false" fill="currentColor" style="width:' . $size . ';height:' . $size . '" ', $svg);
    }
    $color = $mark['bg'] ?? '#8b5cf6';
    $ink = $mark['ink'] ?? '#ffffff';
@endphp
<span class="xs-runtime-mark {{ $svg ? 'has-logo' : '' }}" style="--mark: {{ $color }}; --ink: {{ $ink }}" title="{{ $name }}">@if ($svg){!! $svg !!}@else{{ mb_strtoupper(mb_substr($name, 0, 2)) }}@endif</span>
