@php
    $image = ! empty($props['image_asset_id']) ? ($assets[$props['image_asset_id']] ?? null) : null;
@endphp

<x-invitation.block :settings="$settings">
    <div class="mx-auto max-w-2xl overflow-hidden rounded-3xl border border-[var(--inv-metallic)]/30 bg-[var(--inv-soft)]">
        @if ($image)
            <div class="h-44 w-full bg-cover bg-center sm:h-56" style="background-image:url('{{ $image }}')"></div>
        @endif
        <div class="flex flex-col items-start gap-3 px-5 py-4 text-left sm:flex-row sm:items-center">
            <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-white/70" style="color: var(--inv-accent)">
                <x-ws.icon name="map-pin" :size="16" />
            </span>
            <div class="min-w-0 flex-1">
                <b class="block text-[15px] font-semibold" style="color: var(--inv-accent)">{{ $props['name'] }}</b>
                @if ($props['address'])
                    <p class="text-[11px] text-[var(--inv-ink)]/60">{{ $props['address'] }}</p>
                @endif
            </div>
            @if ($props['map_url'])
                <a href="{{ $props['map_url'] }}" target="_blank" rel="noopener noreferrer"
                   class="rounded-full px-4 py-2 text-[10.5px] font-semibold text-white shadow-sm"
                   style="background: var(--inv-accent)">
                    {{ $props['button_label'] ?: 'View Map' }}
                </a>
            @endif
        </div>
    </div>
</x-invitation.block>
