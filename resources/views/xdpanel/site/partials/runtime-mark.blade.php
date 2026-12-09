@php
    // XD Panel: logo runtime. SVG ada di public/xdpanel/runtimes/ (Simple Icons, CC0; Lavalink = ikon musik
    // Font Awesome). Tambah runtime baru: taruh {slug}.svg di folder itu + daftar di sini.
    // [file, warna tile (brand), warna logo di atas tile] — kontras tinggi supaya jelas di tema gelap.
    $marks = [
        'nodejs' => ['nodedotjs', '#417e38', '#ffffff'],
        'bun' => ['bun', '#fbf0df', '#14151a'],
        'python' => ['python', '#3776ab', '#ffd43b'],
        'golang' => ['go', '#00add8', '#ffffff'],
        'go' => ['go', '#00add8', '#ffffff'],
        'lavalink' => ['lavalink', '#dc2626', '#ffffff'],
    ];
    $key = strtolower(preg_replace('/[^a-z]/i', '', $name));
    [$file, $color, $ink] = $marks[$key] ?? [null, '#8b5cf6', '#ffffff'];
    $svgPath = $file ? public_path("xdpanel/runtimes/{$file}.svg") : null;
    $svg = $svgPath && is_file($svgPath) ? file_get_contents($svgPath) : null;
    if ($svg) {
        // Warna brand lewat currentColor; title bawaan dibuang (nama runtime sudah tertulis di sebelahnya).
        $svg = preg_replace('/<title>.*?<\/title>/s', '', $svg);
        $svg = str_replace('<svg ', '<svg aria-hidden="true" focusable="false" fill="currentColor" ', $svg);
    }
@endphp
<span class="xs-runtime-mark {{ $svg ? 'has-logo xs-rt-'.$file : '' }}" style="--mark: {{ $color }}; --ink: {{ $ink }}" title="{{ $name }}">@if ($svg){!! $svg !!}@else{{ mb_strtoupper(mb_substr($name, 0, 2)) }}@endif</span>
