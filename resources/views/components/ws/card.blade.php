{{-- White rounded panel used by every new page.  Usage: <x-ws.card class="p-5"> ... </x-ws.card> --}}
@props(['hover' => false])
<div {{ $attributes->class(['rounded-xl border border-line/80 bg-white shadow-2xs', 'transition-all duration-200 hover:-translate-y-0.5 hover:border-wine/30 hover:shadow-md' => $hover]) }}>{{ $slot }}</div>
