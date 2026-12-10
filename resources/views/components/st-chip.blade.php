{{--
    Status label in the Profile & Identity style (.pp-chip).

    Usage:  <x-st-chip tone="green" icon="circle-check">Active</x-st-chip>
    tone = green | gold | gray | wine | red | blue
--}}
@props(['tone' => 'gray', 'icon' => null])

<span {{ $attributes->class(['pp-chip', 'pp-chip--'.$tone]) }}>
    @if ($icon)
        <x-pf-icon :name="$icon" :size="10" />
    @endif{{ $slot }}
</span>
