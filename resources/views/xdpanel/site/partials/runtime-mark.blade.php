@php
    $marks = [
        'nodejs' => ['JS', '#3c873a'],
        'bun' => ['Bun', '#c9a16b'],
        'python' => ['Py', '#3776ab'],
        'golang' => ['Go', '#00add8'],
        'lavalink' => ['LL', '#ef4444'],
        // Minecraft
        'paper' => ['Pa', '#3fa34d'],
        'purpur' => ['Pu', '#a855f7'],
        'fabric' => ['Fa', '#d6b98c'],
        'forgeminecraft' => ['Fo', '#d97706'],
        'vanillaminecraft' => ['MC', '#62b33f'],
        'spongespongevanilla' => ['Sp', '#f7cf0d'],
        'bungeecord' => ['BC', '#e8a33b'],
    ];
    $key = strtolower(preg_replace('/[^a-z]/i', '', $name));
    [$text, $color] = $marks[$key] ?? [mb_strtoupper(mb_substr($name, 0, 2)), '#8b5cf6'];
@endphp
<span class="xs-runtime-mark" style="--mark: {{ $color }}">{{ $text }}</span>
