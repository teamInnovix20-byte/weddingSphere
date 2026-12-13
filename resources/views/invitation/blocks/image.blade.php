@php
    $image = ! empty($props['asset_id']) ? ($assets[$props['asset_id']] ?? null) : null;
    $localSettings = $settings;

    if (! empty($props['full_bleed'])) {
        $localSettings['width'] = 'full';
        $localSettings['padding'] = 'none';
    }
@endphp

@if ($image)
    <x-invitation.block :settings="$localSettings">
        <figure class="{{ empty($props['full_bleed']) ? 'mx-auto max-w-3xl overflow-hidden rounded-3xl' : '' }}">
            <img src="{{ $image }}" alt="{{ $props['caption'] ?: 'Wedding photograph' }}" class="w-full object-cover {{ empty($props['full_bleed']) ? '' : 'max-h-[70vh]' }}">
            @if ($props['caption'])
                <figcaption class="mt-2 text-center text-[10.5px] italic text-[var(--inv-ink)]/55">{{ $props['caption'] }}</figcaption>
            @endif
        </figure>
    </x-invitation.block>
@endif
