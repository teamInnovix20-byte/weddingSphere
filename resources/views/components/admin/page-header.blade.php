{{--
    Admin page header card: breadcrumb, serif title, supporting description and
    an optional action area on the right (the default slot).

    Usage:
      <x-admin.page-header
          crumb="Overview"
          title="Executive Administration & Platform"
          description="...">
          <x-slot:status> ... optional breadcrumb-row content ... </x-slot:status>
          <x-slot:badge> ... optional pill next to the heading ... </x-slot:badge>
          <button type="button">Action</button>
      </x-admin.page-header>

    The default slot is intentionally NOT wrapped in overflow-hidden so absolute
    dropdown menus inside header actions are never clipped.
--}}
@props(['title', 'crumb' => null, 'description' => null])

<section {{ $attributes->class(['rounded-xl border border-line/70 bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5']) }}>
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-1">
        <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
            <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <strong class="font-semibold text-wine-dark">{{ $crumb ?? $title }}</strong>
        </nav>

        @isset($status)
            {{ $status }}
        @endisset
    </div>

    <div class="mt-2 flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
        <div class="min-w-0 max-w-[720px]">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <h1 class="font-serif text-[24px] font-semibold leading-[1.2] text-wine-dark sm:text-[26px]">{{ $title }}</h1>
                @isset($badge)
                    {{ $badge }}
                @endisset
            </div>

            @if ($description)
                <p class="mt-1.5 text-[12px] leading-relaxed text-muted">{{ $description }}</p>
            @endif
        </div>

        @if ($slot->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 xl:shrink-0">
                {{ $slot }}
            </div>
        @endif
    </div>
</section>
