{{--
    Small circular progress ring with the percentage in the middle.
    Usage: <x-ws.ring :value="58" :size="44" />
--}}
@props(['value' => 0, 'size' => 44, 'stroke' => 4, 'tone' => 'wine'])
@php
    $r = ($size - $stroke) / 2; $c = 2 * M_PI * $r; $off = $c * (1 - max(0, min(100, $value)) / 100);
    $color = ['wine' => '#732f46', 'green' => '#2f7544', 'gold' => '#c08628'][$tone] ?? '#732f46';
@endphp
<span {{ $attributes->class(['relative inline-flex shrink-0 items-center justify-center']) }} style="width: {{ $size }}px; height: {{ $size }}px" role="img" aria-label="{{ $value }} percent">
    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" class="-rotate-90" aria-hidden="true">
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="#efe0dc" stroke-width="{{ $stroke }}" />
        <circle cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $r }}" fill="none" stroke="{{ $color }}" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-dasharray="{{ $c }}" stroke-dashoffset="{{ $off }}" />
    </svg>
    <span class="absolute text-[10px] font-bold text-ink">{{ $value }}%</span>
</span>
