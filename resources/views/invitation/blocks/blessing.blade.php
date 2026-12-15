@php
    $styles = [
        'serif' => 'font-serif not-italic',
        'italic' => 'font-serif italic',
        'script' => '',
    ];
    $styleClass = $styles[$props['style'] ?? 'italic'] ?? $styles['italic'];
    $hasSecondary = ($theme['languages']['secondary'] ?? 'none') !== 'none';
@endphp

<x-invitation.block :settings="$settings">
    <p class="mx-auto max-w-2xl text-[15px] leading-relaxed text-[var(--inv-ink)]/80 {{ $styleClass }}"
       @if (($props['style'] ?? '') === 'script') style="font-family: var(--inv-script); font-size: 20px;" @endif>
        {{ $props['text'] }}
    </p>

    @if ($hasSecondary && $props['text_secondary'])
        <p class="mx-auto mt-2 max-w-2xl text-[13px] leading-relaxed text-[var(--inv-ink)]/65" style="font-family: var(--inv-secondary)">
            {{ $props['text_secondary'] }}
        </p>
    @endif
</x-invitation.block>
