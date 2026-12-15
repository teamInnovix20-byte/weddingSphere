@php
    $background = ! empty($props['background_asset_id']) ? ($assets[$props['background_asset_id']] ?? null) : null;
    $overlay = max(0, min(90, (int) ($props['overlay'] ?? 30))) / 100;
    $hasSecondary = ($theme['languages']['secondary'] ?? 'none') !== 'none';
    $monogram = $props['monogram'] ?: mb_strtoupper(mb_substr($props['names'] ?? 'W', 0, 1));
@endphp

<x-invitation.block :settings="$settings">
    <div class="relative mx-auto max-w-[860px] overflow-hidden rounded-[26px] border border-[var(--inv-metallic)]/30 px-6 py-14 sm:px-12 sm:py-16"
         @if ($background) style="background-image:url('{{ $background }}'); background-size:cover; background-position:center;" @endif>
        @if ($background)
            <span class="absolute inset-0 bg-[#150d10]" style="opacity: {{ $overlay }}"></span>
        @endif

        <div class="relative">
            <span class="mx-auto flex size-16 items-center justify-center rounded-full border-2 border-[var(--inv-metallic)] bg-[var(--inv-soft)] font-serif text-[19px] font-semibold"
                  style="color: var(--inv-accent); font-family: var(--inv-display)">
                {{ $monogram }}
            </span>

            @if ($props['eyebrow'])
                <p class="mt-5 text-[9.5px] font-bold uppercase tracking-[.2em] {{ $background ? 'text-white/80' : 'text-[var(--inv-accent)]' }}">
                    {{ $props['eyebrow'] }}
                </p>
            @endif

            <h1 class="mt-3 text-[clamp(2.1rem,6vw,3.5rem)] font-semibold leading-[1.05] {{ $background ? 'text-white' : '' }}"
                style="font-family: var(--inv-display); color: {{ $background ? '#fff' : 'var(--inv-accent)' }}">
                {{ $props['names'] }}
            </h1>

            @if ($hasSecondary && $props['names_secondary'])
                <p class="mt-1 text-[18px] leading-snug {{ $background ? 'text-white/85' : 'text-[var(--inv-ink)]/80' }}"
                   style="font-family: var(--inv-secondary)">
                    {{ $props['names_secondary'] }}
                </p>
            @endif

            @if ($props['families'])
                <p class="mt-3 text-[10px] font-semibold uppercase tracking-[.18em] {{ $background ? 'text-white/75' : 'text-[var(--inv-ink)]/65' }}">
                    {{ $props['families'] }}
                </p>
            @endif

            @if ($hasSecondary && $props['families_secondary'])
                <p class="text-[11px] {{ $background ? 'text-white/70' : 'text-[var(--inv-ink)]/60' }}" style="font-family: var(--inv-secondary)">
                    {{ $props['families_secondary'] }}
                </p>
            @endif

            @if ($props['date_line'] || $props['venue_line'])
                <div class="mt-6 inline-flex flex-wrap items-center justify-center gap-x-3 gap-y-1 rounded-full px-5 py-2 text-[11px] font-semibold tracking-[.04em] {{ $background ? 'bg-white/15 text-white' : 'bg-[var(--inv-soft)]' }}"
                     style="{{ $background ? '' : 'color: var(--inv-accent)' }}">
                    @if ($props['date_line'])
                        <span>{{ $props['date_line'] }}</span>
                    @endif
                    @if ($props['date_line'] && $props['venue_line'])
                        <span class="opacity-50">•</span>
                    @endif
                    @if ($props['venue_line'])
                        <span>{{ $props['venue_line'] }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-invitation.block>
