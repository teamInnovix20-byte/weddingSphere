{{--
    Round avatar with initials (or a photo when `src` is given).
    Usage: <x-ws.avatar name="Eleanor Bennett" tone="gold" size="9" :online="true" />
    tone = rose | gold | green | wine | gray
--}}
@props(['name' => '', 'src' => null, 'tone' => 'rose', 'size' => 9, 'online' => false])
@php
    $initials = collect(preg_split('/[\s&]+/', trim($name)))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    $tones = ['rose' => 'bg-[#f3d9d5] text-wine-dark', 'gold' => 'bg-[#fdebc9] text-[#7a5a14]', 'green' => 'bg-[#dcebdd] text-[#2f6a3c]', 'wine' => 'bg-wine text-white', 'gray' => 'bg-[#ece3e1] text-[#4a3a3f]'];
    $dims = ['6' => 'size-6 text-[9px]', '8' => 'size-8 text-[11px]', '9' => 'size-9 text-[11.5px]', '10' => 'size-10 text-xs', '12' => 'size-12 text-sm', '16' => 'size-16 text-lg', '20' => 'size-20 text-2xl'][(string) $size] ?? 'size-9 text-[11.5px]';
@endphp
<span {{ $attributes->class(['relative inline-flex shrink-0 items-center justify-center rounded-full font-semibold', $dims, $tones[$tone] ?? $tones['rose']]) }}>
    @if ($src)
        <img src="{{ asset($src) }}" alt="{{ $name }}" class="size-full rounded-full object-cover" onerror="this.remove()">
    @endif
    @unless ($src){{ $initials }}@endunless
    @if ($online)<span class="absolute -bottom-0.5 -right-0.5 size-2.5 rounded-full border-2 border-white bg-[#2f9e5b]"></span>@endif
</span>
