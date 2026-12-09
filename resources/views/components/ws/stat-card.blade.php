{{--
    KPI card used at the top of most pages.
    Usage:
      <x-ws.stat-card label="Total Dispatched" value="138" suffix="/ 140 Queued" icon="mail"
                      sub="98.6% capacity launched" subTone="green" :progress="98.6" progressTone="wine" />
    value is rendered in the serif font; `prefix` is shown small before it (e.g. "LKR").
--}}
@props(['label', 'value', 'prefix' => null, 'suffix' => null, 'sub' => null, 'subTone' => 'muted', 'icon' => null, 'iconTone' => 'rose',
        'progress' => null, 'progressTone' => 'wine', 'valueTone' => 'wine'])
@php
    $subColors = ['muted' => 'text-muted', 'green' => 'text-[#2f7544]', 'gold' => 'text-[#8a6410]', 'red' => 'text-[#c43d4b]', 'wine' => 'text-wine'];
    $iconColors = ['rose' => 'bg-[#f6e3e0] text-wine', 'gold' => 'bg-[#fdebc9] text-[#8a6410]', 'green' => 'bg-[#e0efe2] text-[#2f7544]', 'red' => 'bg-[#fde0e0] text-[#c43d4b]', 'gray' => 'bg-[#efe6e4] text-[#5b4a4f]'];
    $valColors = ['wine' => 'text-wine-dark', 'green' => 'text-[#2f7544]', 'gold' => 'text-[#8a6410]', 'ink' => 'text-ink', 'red' => 'text-[#c43d4b]'];
@endphp
<x-ws.card {{ $attributes->class(['p-4']) }} hover>
    <div class="flex items-start justify-between gap-2">
        <p class="text-[10px] font-semibold uppercase tracking-[.08em] text-muted">{{ $label }}</p>
        @if ($icon)
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $iconColors[$iconTone] ?? $iconColors['rose'] }}"><x-ws.icon :name="$icon" :size="15" /></span>
        @endif
    </div>
    <p class="mt-2 flex items-baseline gap-1.5 leading-none">
        @if ($prefix)<span class="text-[13px] font-medium text-muted">{{ $prefix }}</span>@endif
        <span class="font-serif text-[26px] font-semibold {{ $valColors[$valueTone] ?? $valColors['wine'] }}">{{ $value }}</span>
        @if ($suffix)<span class="text-[11px] text-muted">{{ $suffix }}</span>@endif
    </p>
    @if ($sub)<p class="mt-1.5 text-[10.5px] font-medium {{ $subColors[$subTone] ?? $subColors['muted'] }}">{{ $sub }}</p>@endif
    @if ($progress !== null)<x-ws.progress :value="$progress" :tone="$progressTone" class="mt-2.5" />@endif
    {{ $slot }}
</x-ws.card>
