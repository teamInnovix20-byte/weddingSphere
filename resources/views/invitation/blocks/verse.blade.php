@php
    $widths = ['sm' => 'max-w-xl', 'md' => 'max-w-2xl', 'lg' => 'max-w-4xl'];
    $maxWidth = $widths[$props['max_width'] ?? 'md'] ?? $widths['md'];
    $hasSecondary = ($theme['languages']['secondary'] ?? 'none') !== 'none';
@endphp

<x-invitation.block :settings="$settings">
    <div class="relative mx-auto {{ $maxWidth }}">
        <span class="absolute -left-3 -top-4 text-[40px] leading-none opacity-20" style="color: var(--inv-accent); font-family: var(--inv-display)">&ldquo;</span>
        <p class="text-[14px] leading-[1.9] text-[var(--inv-ink)]/80 sm:text-[15px]">
            {{ $props['text'] }}
        </p>
        @if ($hasSecondary && $props['text_secondary'])
            <p class="mt-3 text-[13px] leading-[1.9] text-[var(--inv-ink)]/65" style="font-family: var(--inv-secondary)">
                {{ $props['text_secondary'] }}
            </p>
        @endif
    </div>
</x-invitation.block>
