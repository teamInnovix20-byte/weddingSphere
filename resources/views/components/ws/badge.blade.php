{{--
    Small status label (extends the idea of <x-pf-chip> with more colours).
    tone = green | gold | red | wine | gray | blue | outline
    Usage: <x-ws.badge tone="green" icon="check">Delivered</x-ws.badge>
--}}
@props(['tone' => 'gray', 'icon' => null, 'dot' => false])
@php
    $tones = [
        'green'   => 'bg-[#dcf3dc] text-[#1f5a2c]',
        'gold'    => 'bg-[#fdebc9] text-[#7a5a14]',
        'red'     => 'bg-[#fde3e3] text-[#b3262f]',
        'wine'    => 'bg-wine-dark text-white',
        'gray'    => 'bg-[#efe5e3] text-[#4a3a3f]',
        'blue'    => 'bg-[#e1ecf8] text-[#25507a]',
        'outline' => 'border border-line bg-white text-muted',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-[3px] text-[9.5px] font-bold uppercase leading-none tracking-[.03em]', $tones[$tone] ?? $tones['gray']]) }}>
    @if ($dot)<span class="size-1.5 rounded-full bg-current"></span>@endif
    @if ($icon)<x-ws.icon :name="$icon" :size="10" />@endif
    {{ $slot }}
</span>
