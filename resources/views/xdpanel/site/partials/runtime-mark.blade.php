@php
    $marks = [
        'nodejs' => ['JS', '#3c873a'],
        'bun' => ['Bun', '#c9a16b'],
        'python' => ['Py', '#3776ab'],
        'golang' => ['Go', '#00add8'],
        'lavalink' => ['LL', '#ef4444'],
    ];
    $key = strtolower(preg_replace('/[^a-z]/i', '', $name));
    [$text, $color] = $marks[$key] ?? [mb_strtoupper(mb_substr($name, 0, 2)), '#8b5cf6'];
@endphp
<span class="xs-runtime-mark" style="--mark: {{ $color }}">{{ $text }}</span>
