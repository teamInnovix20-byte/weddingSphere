{{--
    On / off switch for the Settings pages.
    Plain CSS (.st-switch) so it matches profile-page.css without needing Tailwind.

    Usage:  <x-st-toggle name="two_factor" label="Authenticator App" :checked="true" />
--}}
@props(['name' => null, 'label' => 'Toggle', 'checked' => false])

@php
    $id = $attributes->get('id') ?? 'st_sw_'.Illuminate\Support\Str::random(6);
@endphp

<label class="st-switch" for="{{ $id }}">
    <input id="{{ $id }}" type="checkbox" aria-label="{{ $label }}"
           @if ($name) name="{{ $name }}" @endif
           @checked($checked)
           {{ $attributes->except('id') }}>
    <i aria-hidden="true"></i>
</label>
