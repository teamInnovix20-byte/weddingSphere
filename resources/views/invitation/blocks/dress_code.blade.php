@php
    $swatches = is_array($props['swatches'] ?? null) ? $props['swatches'] : [];
@endphp

<x-invitation.block :settings="$settings">
    <div class="mx-auto flex max-w-2xl flex-col items-center gap-3 rounded-2xl border border-[var(--inv-metallic)]/25 bg-[var(--inv-soft)] px-5 py-5">
        <span class="flex size-9 items-center justify-center rounded-full bg-white/70" style="color: var(--inv-accent)">
            <x-ws.icon name="palette" :size="15" />
        </span>
        <p class="text-[10px] font-bold uppercase tracking-[.18em]" style="color: var(--inv-accent)">Dress Code</p>
        <p class="max-w-lg text-[12.5px] leading-relaxed text-[var(--inv-ink)]/75">{{ $props['note'] }}</p>
        @if ($swatches)
            <div class="flex items-center gap-2">
                @foreach ($swatches as $swatch)
                    <span class="size-6 rounded-full border border-black/10 shadow-sm" style="background: {{ $swatch }}" title="{{ $swatch }}"></span>
                @endforeach
            </div>
        @endif
    </div>
</x-invitation.block>
