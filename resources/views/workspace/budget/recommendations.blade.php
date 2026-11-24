@extends('layouts.dashboard')

@section('title', 'Budget-Based Nuptial Recommendations — WeddingSphere')
@section('nav', 'Budget & Expenses')

@section('content')
@php
    // Frontend only: sample data. Drop vendor photos into public/images/vendors/ — until then a gradient shows.
    $params = [['Budget Ceiling', 'LKR 3.50M'], ['Wedding Date', 'Dec 18 (184d)'], ['Guest Volume', '280 Pax'], ['Location Scope', 'Nuwara Eliya / CMB'], ['Ceremony Style', 'Poruwa + Gala'], ['Active Sectors', '6 Selected']];
    $split = [['Venue (45%)', 45, 'bg-wine-dark'], ['Photo/Cinema (18%)', 18, 'bg-[#8a5a1d]'], ['Poruwa & Floral (14%)', 14, 'bg-[#8a3a55]'], ['Bridal Styling (10%)', 10, 'bg-[#f0cf8a]'], ['Buffer (8.2%)', 8.2, 'bg-[#c9d6cb]']];
    $vendors = [
        ['tag' => 'Venue & Banqueting', 'name' => 'Heritance Tea Factory Grand Ballroom & Highland Lawn', 'sub' => 'Starting banqueting package @ LKR 8,500/plate (280 Pax)', 'alloc' => 'ALLOCATED BUDGET (45%)', 'price' => 'LKR 1,575,000', 'price_note' => 'Includes Lawn Hire & Heating',
         'why' => 'Accommodates 280 pax with dedicated morning Nekath Poruwa lawn and climate-controlled ballroom reception. Overhang heating units included at zero surcharge.',
         'alt' => 'The Grand Hotel Nuwara Eliya', 'alt_price' => 'LKR 1,620,000 (+LKR 45,000)', 'swaps' => 1, 'img' => 'images/vendors/heritance.jpg', 'grad' => 'from-[#5a6b4f] to-[#2d3a2a]', 'meta' => [['map-pin', 'Nuwara Eliya'], ['award', 'Hill-country specialist']],
         'primary' => ['Proceed to Package Builder', 'LKR 3,215,000'], 'locked' => false],
        ['tag' => 'Photo & Cinema', 'name' => 'Golden Moments Photography & Films', 'sub' => 'Signature Royal Kandyan & Western 2-Day Package', 'alloc' => 'PACKAGE QUOTE (18% ALLOCATED)', 'price' => 'LKR 185,000', 'price_note' => 'Budget Pool: LKR 630,000 max',
         'why' => 'Proven expertise with Nuwara Eliya misty morning lighting and Nekath ceremony pacing. Includes 2 senior photographers, 2 cinematographers, 4K aerial drone, and heirloom Italian leatherette albums.',
         'alt' => 'Serendib Heritage Studios', 'alt_price' => 'LKR 220,000 (+LKR 35,000)', 'swaps' => 3, 'img' => 'images/vendors/golden-moments.jpg', 'grad' => 'from-[#b9803a] to-[#5c3a1a]', 'rating' => '4.92 (128 reviews)', 'meta' => [['award', 'Super Vendor 2025'], ['plane', 'Free Nuwara Eliya Travel']],
         'actions' => ['View Profile & Sample Albums', 'Direct Contact']],
        ['tag' => 'Poruwa & Floral', 'name' => 'Mayura Botanical Floral Architects', 'sub' => 'Upcountry Heritage Poruwa & Gold Ballroom Styling', 'alloc' => 'PACKAGE COST (14% ALLOCATED)', 'price' => 'LKR 420,000', 'price_note' => 'LKR 70,000 under max threshold',
         'why' => 'Crafted with authentic hill-country fresh flora, wooden hand-carved Kandyan poruwa, carved brass oil lamps, head-table floral arch, and 28 table centerpieces tailored for cool highland climate.',
         'alt' => 'Lanka Floral Symphony', 'alt_price' => 'LKR 480,000 (+LKR 60,000)', 'swaps' => 2, 'img' => 'images/vendors/mayura.jpg', 'grad' => 'from-[#8a6a4a] to-[#3d2a1c]', 'rating' => '4.89 (74 reviews)', 'meta' => [['map-pin', 'Kandy & Nuwara Eliya'], ['tag', 'Saved LKR 70,000']],
         'actions' => ['View Moodboard', 'Direct Contact']],
        ['tag' => 'Bridal & MUA', 'name' => 'Studio Purna Bridal & Kandyan Dressing', 'sub' => 'Heritage 7-Piece Kandyan Dressing + Western Veiling & Trial', 'alloc' => 'PACKAGE COST (10% ALLOCATED)', 'price' => 'LKR 165,000', 'price_note' => 'Includes Groom Nilame Attire Consultation',
         'why' => 'Master-certified Kandyan draper with authentic antique 24K gold-plated heirloom jewelry sets. Includes pre-wedding skin prep trial, bridal dressing at Nuwara Eliya venue at 5:45 AM, and touch-up assistant for Western evening transition.',
         'alt' => 'Salon Chandani Haute Bride', 'alt_price' => 'LKR 190,000 (+LKR 25,000)', 'swaps' => 2, 'img' => 'images/vendors/purna.jpg', 'grad' => 'from-[#a03a4a] to-[#4a1424]', 'rating' => '4.97 (110 reviews)', 'meta' => [['badge-check', 'Master Draper Certified'], ['clock', '05:45 AM Nekath Slot']],
         'actions' => ['View Portfolio & Jewelry', 'Direct Contact']],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="reco-app">

    {{-- Top strip: breadcrumb + target ceiling --}}
    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
        <div class="space-y-1.5">
            <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2"><a href="{{ route('workspace.guests') }}" class="hover:text-wine">Bride &amp; Groom Workspace</a> <x-ws.icon name="chevron-right" :size="10" /> <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.budget') ? route('workspace.budget') : '#' }}" class="hover:text-wine">Budget Intelligence</a> <x-ws.icon name="chevron-right" :size="10" /> <span class="font-semibold text-wine">Recommendation Engine</span></p>
            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">Shenali &amp; Dinuka’s Nuptial Blueprint
                <x-ws.badge tone="gold" class="ml-2 align-middle normal-case">Dec 18, 2025 • Nuwara Eliya &amp; Colombo</x-ws.badge></h2>
        </div>
        <x-ws.card class="flex items-center gap-4 px-4 py-2.5">
            <div><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Target Budget Ceiling</p><p class="font-serif text-[20px] font-semibold text-wine-dark">LKR 3,500,000</p></div>
            <span class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine"><x-ws.icon name="banknote" :size="15" /></span>
        </x-ws.card>
    </div>

    {{-- Hero --}}
    <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white via-white to-[#fdf0d4] p-6 sm:p-8">
        <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
            <div class="max-w-2xl">
                <x-ws.badge tone="gray" icon="sparkles" class="normal-case">Nekath &amp; Fiscal Calibration</x-ws.badge>
                <h1 class="mt-3 font-serif text-[34px] font-semibold leading-[1.1] text-wine-dark sm:text-[42px]">Budget-Based Nuptial Recommendations</h1>
                <p class="mt-3 text-[12.5px] leading-relaxed text-muted">AI-calibrated vendor suites curated to your LKR 3.5M ceiling, guest volume, and cultural Nekath timeline across Nuwara Eliya &amp; Colombo.</p>
            </div>
            <x-ws.btn icon="sliders" onclick="showToast('Opening parameter editor…', 'info')">Adjust Parameters</x-ws.btn>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($params as [$k, $v])
                <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">{{ $k }}</dt><dd class="text-[12.5px] font-semibold {{ $k === 'Active Sectors' ? 'text-wine' : 'text-ink' }}">{{ $v }}</dd></div>
            @endforeach
        </dl>
    </x-ws.card>

    {{-- Distribution + fit --}}
    <div class="grid gap-5 lg:grid-cols-[1.7fr_1fr]">
        <x-ws.card class="p-5 sm:p-6">
            <div class="flex items-center justify-between"><h2 class="flex items-center gap-2 font-serif text-[17px] font-semibold text-wine-dark">Suite Fiscal Distribution <x-ws.badge tone="green" class="normal-case">Under Budget</x-ws.badge></h2><span class="text-[10.5px] text-muted">Target: LKR 3,500,000</span></div>
            <div class="mt-4 flex h-3.5 overflow-hidden rounded-full bg-[#f1e4e1]">@foreach ($split as [$l, $w, $c])<div class="{{ $c }}" style="width: {{ $w }}%" title="{{ $l }}"></div>@endforeach</div>
            <ul class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[10.5px] text-muted">@foreach ($split as [$l, $w, $c])<li class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full {{ $c }}"></span>{{ $l }}</li>@endforeach</ul>
            <div class="mt-5 grid gap-3 sm:grid-cols-3">
                <div class="rounded-lg bg-[#fbf3f1] p-3.5"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Recommended Sum</p><p class="mt-1 font-serif text-[22px] font-semibold text-wine-dark">LKR 3,215,000</p><p class="text-[10.5px] text-muted">91.8% of planned budget</p></div>
                <div class="rounded-lg bg-[#eaf3ec] p-3.5"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#2f7544]">Safe Cushion Reserve</p><p class="mt-1 font-serif text-[22px] font-semibold text-[#2f7544]">+LKR 285,000</p><p class="text-[10.5px] text-muted">8.2% emergency buffer</p></div>
                <div class="rounded-lg bg-[#fdf1d6] p-3.5"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-[#8a6410]">AI Match Score</p><p class="mt-1 font-serif text-[22px] font-semibold text-[#7a5a14]">98% High Affinity</p><p class="text-[10.5px] text-muted">Cultural Nekath compatible</p></div>
            </div>
        </x-ws.card>

        <div class="space-y-4">
            <x-ws.card class="p-5">
                <div class="flex items-start gap-3"><span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-chip text-wine"><x-ws.icon name="shield-check" :size="16" /></span>
                    <div><h3 class="text-[13px] font-bold text-ink">Audited Cultural Fit</h3><p class="mt-0.5 text-[11px] leading-relaxed text-muted">Every vendor in this suite is certified for Nuwara Eliya logistics, hill-country climate backup, and auspicious Poruwa ceremonies.</p></div></div>
                <p class="mt-3 flex items-start gap-2 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[10.5px] text-muted"><x-ws.icon name="info" :size="12" class="mt-0.5 shrink-0 text-[#a77a1f]" /><span><b class="text-ink">Notice:</b> Recommendations represent budget-aware suggestions based on standard package rates. Final quotes confirmed directly upon inquiry.</span></p>
            </x-ws.card>
            <div class="flex items-center justify-between rounded-xl bg-wine-dark px-5 py-4 text-white shadow-lg shadow-wine/20">
                <div><p class="text-[9px] font-bold uppercase tracking-[.1em] text-white/70">Locked Vendor Value</p><p class="font-serif text-[20px] font-semibold"><span id="locked-count">4</span> of 6 Tiers Locked</p></div>
                <div class="flex -space-x-2">@foreach (['HT', 'GM', 'MB'] as $i)<x-ws.avatar :name="$i" size="8" tone="gold" class="ring-2 ring-wine-dark" />@endforeach<span class="inline-flex size-8 items-center justify-center rounded-full bg-white/20 text-[10px] font-bold ring-2 ring-wine-dark">+2</span></div>
            </div>
        </div>
    </div>

    {{-- Curated list --}}
    <section class="space-y-4">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div><h2 class="font-serif text-[24px] font-semibold text-wine-dark">Curated Vendor Selections</h2><p class="text-[11.5px] text-muted">4 Core Pillars optimized for price, date availability, and highland venue protocols.</p></div>
            <p class="text-[11px] text-muted">Sort by: <b class="text-wine">Recommended Value (High-Low)</b></p>
        </div>

        @foreach ($vendors as $v)
            <x-ws.card class="overflow-hidden p-4 sm:p-5" data-vendor>
                <div class="grid gap-5 md:grid-cols-[250px_1fr]">
                    <div>
                        <div class="group relative h-44 overflow-hidden rounded-xl bg-gradient-to-br {{ $v['grad'] }}">
                            <x-bg-image :src="$v['img']" />
                            <span class="absolute left-2.5 top-2.5 rounded-full bg-wine-dark px-2.5 py-1 text-[9.5px] font-bold text-white">{{ $v['tag'] }}</span>
                            @isset($v['rating'])<span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-bold text-ink shadow"><x-ws.icon name="star" :size="10" class="fill-[#e0a030] text-[#e0a030]" /> {{ $v['rating'] }}</span>@endisset
                        </div>
                        <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-[10.5px] text-muted">@foreach ($v['meta'] as [$ic, $tx])<span class="inline-flex items-center gap-1"><x-ws.icon :name="$ic" :size="11" class="text-wine" />{{ $tx }}</span>@endforeach</p>
                    </div>

                    <div class="flex min-w-0 flex-col">
                        <div class="flex flex-col justify-between gap-2 sm:flex-row">
                            <div class="min-w-0"><h3 class="font-serif text-[20px] font-semibold leading-snug text-wine-dark">{{ $v['name'] }}</h3><p class="text-[12px] font-medium text-[#8a6410]">{{ $v['sub'] }}</p></div>
                            <div class="shrink-0 sm:text-right"><p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">{{ $v['alloc'] }}</p><p class="font-serif text-[22px] font-semibold leading-tight text-wine-dark">{{ $v['price'] }}</p><p class="text-[10.5px] text-[#2f7544]">{{ $v['price_note'] }}</p></div>
                        </div>

                        <p class="mt-3 flex items-start gap-2 rounded-lg bg-[#fbf3f1] px-3 py-2.5 text-[11.5px] leading-relaxed text-muted"><x-ws.icon name="map-pin" :size="12" class="mt-0.5 shrink-0 text-wine" /><span><b class="text-ink">Why Recommended:</b> {{ $v['why'] }}</span></p>

                        <div class="mt-2 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[11px]">
                            <span><span class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Alternative Option</span> <b class="ml-2 text-ink">{{ $v['alt'] }}</b> <span class="ml-1 text-muted">{{ $v['alt_price'] }}</span></span>
                            <button type="button" onclick="showToast('Showing {{ $v['swaps'] }} alternative vendor(s)…', 'info')" class="font-semibold text-wine hover:underline">Swap Alternative ({{ $v['swaps'] }} available) →</button>
                        </div>

                        <div class="mt-auto flex flex-wrap items-center justify-between gap-2 pt-3">
                            <button type="button" data-lock class="inline-flex items-center gap-2 text-[11.5px] font-semibold text-ink hover:text-wine"><span class="flex size-4 items-center justify-center rounded border border-wine bg-wine text-white" data-lock-box><x-ws.icon name="check" :size="10" /></span> Lock in Blueprint Plan</button>
                            <div class="flex flex-wrap gap-2">
                                @if (isset($v['actions']))
                                    <x-ws.btn variant="soft" size="sm" onclick="showToast('Opening…', 'info')">{{ $v['actions'][0] }}</x-ws.btn>
                                    <x-ws.btn variant="primary" size="sm" onclick="showToast('Opening direct message to vendor…', 'info')">{{ $v['actions'][1] }}</x-ws.btn>
                                @else
                                    <x-ws.btn variant="soft" size="sm" icon="heart" onclick="showToast('Suite saved to wishlist')">Save Suite to Wishlist</x-ws.btn>
                                    <x-ws.btn variant="soft" size="sm" onclick="showToast('Requesting 6 independent quotes…', 'info')">Request 6 Independent Quotes</x-ws.btn>
                                    <x-ws.btn variant="primary" size="sm" iconRight="arrow-right">{{ $v['primary'][0] }} <span class="rounded bg-white/15 px-1.5 py-0.5 text-[10px]">{{ $v['primary'][1] }}</span></x-ws.btn>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </x-ws.card>
        @endforeach
    </section>
</div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-lock]').forEach(btn => btn.addEventListener('click', () => {
    const box = btn.querySelector('[data-lock-box]');
    const locked = box.classList.toggle('bg-wine');
    box.classList.toggle('text-white', locked); box.classList.toggle('text-transparent', !locked); box.classList.toggle('bg-white', !locked);
    const counter = document.getElementById('locked-count');
    counter.textContent = Math.max(0, Number(counter.textContent) + (locked ? 1 : -1));
    showToast(locked ? 'Vendor locked into your blueprint' : 'Vendor removed from blueprint', locked ? 'success' : 'info');
}));
</script>
@endpush
