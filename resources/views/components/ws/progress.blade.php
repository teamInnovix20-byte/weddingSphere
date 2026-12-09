{{-- Thin progress bar.  Usage: <x-ws.progress :value="71" tone="wine" />  tone = wine | green | gold | red --}}
@props(['value' => 0, 'tone' => 'wine'])
@php $fill = ['wine' => 'bg-wine', 'green' => 'bg-[#2f7544]', 'gold' => 'bg-[#a77a1f]', 'red' => 'bg-[#c43d4b]', 'sand' => 'bg-[#e8c27a]'][$tone] ?? 'bg-wine'; @endphp
<div {{ $attributes->class(['h-1.5 w-full overflow-hidden rounded-full bg-[#f1e4e1]']) }} role="progressbar" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
    <div class="h-full rounded-full {{ $fill }} transition-all duration-500" style="width: {{ max(0, min(100, $value)) }}%"></div>
</div>
