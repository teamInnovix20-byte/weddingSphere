{{--
    Round filter tab ("All (138)", "Opened (118)" ...).
    Usage: <x-ws.pill :active="true" data-filter="all">All <span>(138)</span></x-ws.pill>
--}}
@props(['active' => false])
<button type="button" {{ $attributes->class(['rounded-full px-3 py-1.5 text-[11.5px] font-medium transition duration-150 cursor-pointer', $active ? 'bg-wine-dark text-white shadow-xs' : 'bg-chip text-[#4e3c42] hover:bg-[#ecdcd9] hover:text-wine']) }}>{{ $slot }}</button>
