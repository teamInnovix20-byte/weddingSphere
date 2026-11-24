{{--
    Card heading used on the dashboard: rounded icon tile + serif title + small caption,
    with anything you put in the slot aligned to the right (a link, a badge, a button).
    Usage:
      <x-ws.card-header icon="clipboard-check" title="Upcoming Task Checklist" sub="Priority items...">
          <a href="#">View All (14) →</a>
      </x-ws.card-header>
    tone = rose | gold | green | gray
--}}
@props(['icon' => null, 'title', 'sub' => null, 'tone' => 'rose'])
@php $tones = ['rose' => 'bg-[#f3dfdc] text-wine', 'gold' => 'bg-[#fdebc9] text-[#8a6410]', 'green' => 'bg-[#e0efe2] text-[#2f7544]', 'gray' => 'bg-[#efe6e4] text-[#5b4a4f]']; @endphp
<div {{ $attributes->class(['flex items-start justify-between gap-3']) }}>
    <div class="flex min-w-0 items-center gap-3">
        @if ($icon)<span class="flex size-9 shrink-0 items-center justify-center rounded-xl {{ $tones[$tone] ?? $tones['rose'] }}"><x-ws.icon :name="$icon" :size="17" /></span>@endif
        <div class="min-w-0"><h2 class="font-serif text-[19px] font-semibold leading-tight text-wine-dark">{{ $title }}</h2>@if ($sub)<p class="text-[11px] text-muted">{{ $sub }}</p>@endif</div>
    </div>
    <div class="shrink-0 text-[11.5px] font-semibold">{{ $slot }}</div>
</div>
