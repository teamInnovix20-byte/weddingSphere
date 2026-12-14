{{--
    Studio colour picker.

    Renders one hidden `data-path` input (so the existing schema serialiser keeps
    working untouched) plus a swatch trigger that opens an in-app picker: curated
    palette, saturation/brightness square, hue rail and a hex field.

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
         class="absolute left-0 z-40 mt-1 w-56 rounded-xl border border-line bg-white p-3 shadow-xl shadow-wine/10">
        <p class="mb-2 text-[10px] font-semibold text-ink">Curated palette</p>

        <div class="grid grid-cols-8 gap-[3px]">
            @foreach ($swatches as $swatch)
                <button type="button" data-color-option="{{ $swatch }}" title="{{ $swatch }}" aria-label="{{ $swatch }}"
                        class="size-[22px] rounded border border-black/10 transition hover:scale-110"
                        style="background: {{ $swatch }}"></button>
            @endforeach
        </div>

        <div class="mt-2.5">
            <p class="mb-1.5 text-[10px] font-medium text-muted">Custom tint</p>
            <div data-color-sv tabindex="0" role="slider" aria-label="Saturation and brightness" aria-valuetext="{{ $hex }}"
                 class="relative h-16 w-full cursor-crosshair touch-none rounded-md border border-black/10 outline-none focus-visible:ring-2 focus-visible:ring-wine/25">
                <span data-color-sv-dot class="pointer-events-none absolute size-3.5 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow-md"></span>
            </div>

            <div class="mt-2 flex items-center gap-2">
                <div data-color-hue tabindex="0" role="slider" aria-label="Hue" aria-valuemin="0" aria-valuemax="360" aria-valuenow="0"
                     class="relative h-3 flex-1 cursor-pointer touch-none rounded-full border border-black/5 outline-none focus-visible:ring-2 focus-visible:ring-wine/25"
                     style="background: linear-gradient(90deg, #ff0000, #ffff00, #00ff00, #00ffff, #0000ff, #ff00ff, #ff0000)">
                    <span data-color-hue-dot class="pointer-events-none absolute top-1/2 size-4 -translate-x-1/2 -translate-y-1/2 rounded-full border-2 border-white shadow-md"></span>
                </div>

                <input type="text" data-color-text value="{{ $hex }}" maxlength="7" spellcheck="false" autocomplete="off"
                       aria-label="Hex colour value"
                       class="h-7 w-[74px] shrink-0 rounded-md bg-[#fbf1ef] px-1.5 font-mono text-[10px] uppercase text-ink outline-none focus:ring-2 focus:ring-wine/15">
            </div>
        </div>
    </div>
</div>
