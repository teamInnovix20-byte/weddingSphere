{{--
    Studio colour picker.

    Renders one hidden `data-path` input (so the existing schema serialiser keeps
    working untouched) plus a swatch trigger that opens a curated palette, a hex
    field and the native picker as an advanced fallback.

    Usage:  <x-studio.color-input path="theme.palette.accent" :value="$hex" label="Accent" />
--}}
@props(['path', 'value' => '#000000', 'label' => null])

@php
    $hex = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $value) ? strtolower((string) $value) : '#000000';
    $swatches = config('invitation.swatches', []);
@endphp

<div {{ $attributes->class(['relative block text-[10px]']) }} data-color-field>
    @if ($label)
        <span class="mb-1 block font-medium text-muted">{{ $label }}</span>
    @endif

    <input type="hidden" data-path="{{ $path }}" data-type="string" value="{{ $hex }}" data-color-value>

    <button type="button" data-color-trigger aria-haspopup="dialog" aria-expanded="false"
            class="flex h-9 w-full items-center gap-1.5 rounded-lg bg-[#fbf1ef] px-2 text-left outline-none transition hover:bg-[#f6e9e6] focus-visible:ring-2 focus-visible:ring-wine/20">
        <span data-color-swatch class="size-6 shrink-0 rounded-md border border-black/10" style="background: {{ $hex }}"></span>
        <span data-color-hex class="font-mono text-[9px] uppercase text-muted">{{ $hex }}</span>
    </button>

    <div data-color-popover hidden
         class="absolute left-0 z-40 mt-1 w-60 rounded-xl border border-line bg-white p-3 shadow-xl shadow-wine/10">
        <p class="mb-2 text-[10px] font-semibold text-ink">Curated palette</p>

        <div class="grid grid-cols-6 gap-1.5">
            @foreach ($swatches as $swatch)
                <button type="button" data-color-option="{{ $swatch }}" title="{{ $swatch }}" aria-label="{{ $swatch }}"
                        class="size-7 rounded-md border border-black/10 transition hover:scale-110"
                        style="background: {{ $swatch }}"></button>
            @endforeach
        </div>

        <label class="mt-3 block text-[10px] font-medium text-muted">
            Hex value
            <input type="text" data-color-text value="{{ $hex }}" maxlength="7" spellcheck="false" autocomplete="off"
                   class="mt-1 h-8 w-full rounded-md bg-[#fbf1ef] px-2 font-mono text-[11px] uppercase text-ink outline-none focus:ring-2 focus:ring-wine/15">
        </label>

        <label class="mt-2 flex items-center justify-between rounded-md bg-[#fbf1ef] px-2 py-1.5 text-[10px] font-medium text-muted">
            Advanced picker
            <input type="color" data-color-native value="{{ $hex }}" class="size-6 cursor-pointer rounded border-0 bg-transparent p-0">
        </label>
    </div>
</div>
