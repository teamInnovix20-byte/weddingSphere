{{--
    Button / link button in the 3 styles used in the frames.
    variant = primary (wine) | soft (blush) | outline (white + border) | gold
    Usage: <x-ws.btn variant="outline" icon="download">Export</x-ws.btn>
           <x-ws.btn href="{{ route('...') }}">Go</x-ws.btn>
--}}
@props(['variant' => 'outline', 'icon' => null, 'href' => null, 'size' => 'md', 'iconRight' => null])
@php
    $v = [
        'primary' => 'bg-wine text-white shadow-xs hover:bg-wine-hover hover:shadow-md hover:shadow-wine/25',
        'soft'    => 'bg-chip-2 text-wine-dark hover:bg-[#efdfdc]',
        'outline' => 'border border-line bg-white text-ink shadow-2xs hover:border-wine/30 hover:bg-bg-soft hover:text-wine',
        'gold'    => 'bg-[#fdebc9] text-[#7a5a14] hover:bg-[#fbe0ab]',
    ][$variant] ?? '';
    $sz = ['sm' => 'px-2.5 py-1.5 text-[11px]', 'md' => 'px-3.5 py-2 text-[12px]', 'lg' => 'px-5 py-2.5 text-[13px]'][$size] ?? 'px-3.5 py-2 text-[12px]';
    $tag = $href ? 'a' : 'button';
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @elseif (! $attributes->has('type')) type="button" @endif {{ $attributes->class(["inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition duration-200 active:translate-y-px cursor-pointer", $v, $sz]) }}>
    @if ($icon)<x-ws.icon :name="$icon" :size="13" />@endif
    {{ $slot }}
    @if ($iconRight)<x-ws.icon :name="$iconRight" :size="13" />@endif
</{{ $tag }}>
