@php
    $hasSecondary = ($theme['languages']['secondary'] ?? 'none') !== 'none';
@endphp

<x-invitation.block :settings="$settings">
    <p class="mx-auto max-w-xl text-[13px] leading-relaxed text-[var(--inv-ink)]/75">{{ $props['text'] }}</p>

    @if ($hasSecondary && $props['text_secondary'])
        <p class="mx-auto mt-2 max-w-xl text-[12px] leading-relaxed text-[var(--inv-ink)]/60" style="font-family: var(--inv-secondary)">
            {{ $props['text_secondary'] }}
        </p>
    @endif

    @if ($props['monogram'])
        <span class="mx-auto mt-5 flex size-12 items-center justify-center rounded-full border border-[var(--inv-metallic)]/50 text-[14px] font-semibold"
              style="font-family: var(--inv-display); color: var(--inv-accent)">
            {{ $props['monogram'] }}
        </span>
    @endif

    @if ($props['hashtag'])
        <p class="mt-3 text-[10px] font-semibold uppercase tracking-[.18em]" style="color: var(--inv-accent)">
            {{ $props['hashtag'] }}
        </p>
    @endif
</x-invitation.block>
