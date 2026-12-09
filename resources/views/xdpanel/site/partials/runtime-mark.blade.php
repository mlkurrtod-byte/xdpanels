@php
    // XD Panel: logo runtime. SVG ada di public/xdpanel/runtimes/ (Simple Icons, CC0; Lavalink = ikon musik
    // Font Awesome). Tambah runtime baru: taruh {slug}.svg di folder itu + daftar di sini.
    $marks = [
        'nodejs' => ['nodedotjs', '#5fa04e'],
        'bun' => ['bun', '#fbf0df'],
        'python' => ['python', '#3776ab'],
        'golang' => ['go', '#00add8'],
        'go' => ['go', '#00add8'],
        'lavalink' => ['lavalink', '#ef4444'],
    ];
    $key = strtolower(preg_replace('/[^a-z]/i', '', $name));
    [$file, $color] = $marks[$key] ?? [null, '#8b5cf6'];
    $svgPath = $file ? public_path("xdpanel/runtimes/{$file}.svg") : null;
    $svg = $svgPath && is_file($svgPath) ? file_get_contents($svgPath) : null;
    if ($svg) {
        // Warna brand lewat currentColor; title bawaan dibuang (nama runtime sudah tertulis di sebelahnya).
        $svg = preg_replace('/<title>.*?<\/title>/s', '', $svg);
        $svg = str_replace('<svg ', '<svg aria-hidden="true" focusable="false" fill="currentColor" ', $svg);
    }
@endphp
<span class="xs-runtime-mark {{ $svg ? 'has-logo' : '' }}" style="--mark: {{ $color }}" title="{{ $name }}">@if ($svg){!! $svg !!}@else{{ mb_strtoupper(mb_substr($name, 0, 2)) }}@endif</span>
