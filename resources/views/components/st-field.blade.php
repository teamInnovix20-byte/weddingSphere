{{--
    Labelled input in the Profile & Identity style (.pp-field: soft field, icon, focus ring).

    Usage:
        <x-st-field id="pw_new" label="New password" icon="lock" type="password" reveal />
        <x-st-field id="b_vat" label="VAT number" icon="id-card" placeholder="e.g. 134567890-7000" />

    reveal = shows the little eye button that switches the text on and off.
--}}
@props([
    'label' => null,
    'icon' => null,
    'id' => null,
    'name' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'autocomplete' => null,
    'reveal' => false,
    'hint' => null,
])

@php
    $id = $id ?? 'st_f_'.Illuminate\Support\Str::random(6);
    $name = $name ?? $id;
@endphp

<div class="st-field-wrap">
    @if ($label)
        <label for="{{ $id }}">{{ $label }}</label>
    @endif

    <div class="pp-field">
        @if ($icon)
            <x-pf-icon :name="$icon" :size="15" />
        @endif

        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}"
               @if ($value !== null) value="{{ $value }}" @endif
               @if ($placeholder) placeholder="{{ $placeholder }}" @endif
               @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
               {{ $attributes }}>

        @if ($reveal)
            {{-- Toggle button switches input type between password and text while swapping eye / eye-off icons --}}
            <button type="button" class="st-eye" data-reveal="{{ $id }}"
                    aria-label="Show password" aria-pressed="false">
                <span class="st-eye-show"><x-pf-icon name="eye" :size="16" /></span>
                <span class="st-eye-hide"><x-pf-icon name="eye-off" :size="16" /></span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p class="st-hint">{{ $hint }}</p>
    @endif
</div>
