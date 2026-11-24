{{-- Serif card heading with optional small caption.  Usage: <x-ws.section-title title="Escrow Milestone Plan" sub="Structured 3-tier custody" /> --}}
@props(['title', 'sub' => null, 'bar' => false])
<div {{ $attributes->class(['min-w-0']) }}>
    <h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold leading-snug text-wine-dark">
        @if ($bar)<span class="h-5 w-1 rounded-full bg-wine"></span>@endif{{ $title }}
    </h2>
    @if ($sub)<p class="mt-0.5 text-[11px] text-muted">{{ $sub }}</p>@endif
</div>
