{{--
    Title block at the top of every dashboard page: small gold eyebrow, serif title, description,
    and an action-button area on the right (the default slot).
    Usage:
      <x-ws.page-header eyebrow="Nekath & Ceremony Timeline Engine" title="Wedding Planning Checklist" subtitle="...">
          <button class="btn-sm">+ Add New Task</button>
      </x-ws.page-header>
--}}
@props(['eyebrow' => null, 'title', 'subtitle' => null, 'live' => false])
<div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
    <div class="max-w-3xl">
        @if ($eyebrow)
            <p class="mb-1.5 inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
                @if ($live)<span class="size-1.5 animate-pulse rounded-full bg-[#2f9e5b]"></span>@endif
                {{ $eyebrow }}
            </p>
        @endif
        <h1 class="font-serif text-[28px] font-semibold leading-tight tracking-tight text-wine-dark sm:text-[32px]">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">{{ $subtitle }}</p>@endif
    </div>
    <div class="flex flex-wrap items-center gap-2.5">{{ $slot }}</div>
</div>
