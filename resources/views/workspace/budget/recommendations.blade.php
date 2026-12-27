@extends('layouts.dashboard')

@section('title', 'Budget-Based Recommendations — WeddingSphere')
@section('nav', 'Budget & Expenses')

@section('content')
@php
    $currency = $wedding?->currency ?: 'LKR';
    $lkr = fn (float|int|string|null $n) => number_format((float) ($n ?? 0));
    $daysLeft = $wedding?->wedding_date ? max(0, (int) today()->diffInDays($wedding->wedding_date, false)) : null;
    $dateSummary = $wedding?->wedding_date
        ? $wedding->wedding_date->format('M j, Y').($daysLeft !== null ? ' ('.$daysLeft.'d)' : '')
        : 'Not set';
    $activeCount = count(array_filter($pillars, fn (array $p): bool => $p['primary'] !== null));
    $bufferPositive = $buffer >= 0;
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="reco-app">

    {{-- Top strip: breadcrumb + target ceiling --}}
    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
        <div class="space-y-1.5">
            <p class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted-2">
                <a href="{{ route('workspace.overview') }}" class="hover:text-wine">Dashboard</a>
                <x-ws.icon name="chevron-right" :size="10" />
                <a href="{{ route('workspace.budget') }}" class="hover:text-wine">Budget &amp; Expenses</a>
                <x-ws.icon name="chevron-right" :size="10" />
                <span class="font-semibold text-wine">Recommendations</span>
            </p>
            <h2 class="font-serif text-[19px] font-semibold text-wine-dark">
                {{ $coupleLabel }}’s Budget Guide
                @if ($wedding?->wedding_date || $wedding?->location)
                    <x-ws.badge tone="gold" class="ml-2 align-middle normal-case">
                        {{ implode(' • ', array_filter([$wedding?->wedding_date?->format('M j, Y'), $wedding?->location])) }}
                    </x-ws.badge>
                @endif
            </h2>
        </div>
        <x-ws.card class="flex items-center gap-4 px-4 py-2.5">
            <div>
                <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Target Budget Ceiling</p>
                <p class="font-serif text-[20px] font-semibold text-wine-dark">{{ $currency }} {{ $lkr($totalBudget) }}</p>
            </div>
            <span class="flex size-8 items-center justify-center rounded-lg bg-chip text-wine"><x-ws.icon name="banknote" :size="15" /></span>
        </x-ws.card>
    </div>

    {{-- Hero --}}
    <x-ws.card class="relative overflow-hidden bg-gradient-to-br from-white via-white to-[#fdf0d4] p-6 sm:p-8">
        <div class="flex flex-col justify-between gap-5 lg:flex-row lg:items-start">
            <div class="max-w-2xl">
                <x-ws.badge tone="gray" icon="sparkles" class="normal-case">Live Vendor Directory Match</x-ws.badge>
                <h1 class="mt-3 font-serif text-[32px] font-semibold leading-[1.1] text-wine-dark sm:text-[40px]">Budget-Based Vendor Recommendations</h1>
                <p class="mt-3 text-[12.5px] leading-relaxed text-muted">
                    Approved vendors from the WeddingSphere directory compared against your budget ceiling and recommended category shares.
                </p>
            </div>
            <x-ws.btn icon="sliders" :href="route('workspace.budget')">Adjust Budget</x-ws.btn>
        </div>
        <dl class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">Budget Ceiling</dt><dd class="text-[12.5px] font-semibold text-ink">{{ $currency }} {{ $lkr($totalBudget) }}</dd></div>
            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">Wedding Date</dt><dd class="text-[12.5px] font-semibold text-ink">{{ $dateSummary }}</dd></div>
            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">Guest Target</dt><dd class="text-[12.5px] font-semibold text-ink">{{ $wedding?->guest_count_target ? $wedding->guest_count_target.' Guests' : 'Not set' }}</dd></div>
            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">Location</dt><dd class="text-[12.5px] font-semibold text-ink">{{ $wedding?->location ?: 'Islandwide' }}</dd></div>
            <div class="rounded-lg bg-[#fbf3f1] px-3 py-2"><dt class="text-[9.5px] text-muted">Matched Pillars</dt><dd class="text-[12.5px] font-semibold text-wine">{{ $activeCount }} of {{ count($pillars) }}</dd></div>
        </dl>
    </x-ws.card>

    {{-- Summary strip --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-line/70 bg-white p-4">
            <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Estimated Suite Total</p>
            <p class="mt-1 font-serif text-[24px] font-semibold text-wine-dark">{{ $currency }} {{ $lkr($recommendedSum) }}</p>
            <p class="text-[10.5px] text-muted">Based on starting rates of matched vendors</p>
        </div>
        <div class="rounded-xl border border-line/70 p-4 {{ $bufferPositive ? 'bg-[#eaf3ec]' : 'bg-[#fdeef0]' }}">
            <p class="text-[9.5px] font-bold uppercase tracking-[.08em] {{ $bufferPositive ? 'text-[#2f7544]' : 'text-[#9c2b2e]' }}">
                {{ $totalBudget > 0 ? ($bufferPositive ? 'Remaining Cushion' : 'Over Ceiling By') : 'Set Your Ceiling' }}
            </p>
            <p class="mt-1 font-serif text-[24px] font-semibold {{ $bufferPositive ? 'text-[#2f7544]' : 'text-[#9c2b2e]' }}">
                {{ $totalBudget > 0 ? $currency.' '.$lkr(abs($buffer)) : '—' }}
            </p>
            <p class="text-[10.5px] text-muted">
                {{ $totalBudget > 0 ? 'Difference between target budget and starting rates' : 'Update total budget in Budget & Expenses' }}
            </p>
        </div>
        <div class="rounded-xl border border-line/70 bg-[#fdf1d6] p-4">
            <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-[#8a6410]">Pricing Note</p>
            <p class="mt-1 text-[12px] leading-relaxed text-[#7a5a14]">
                Recommendations use live vendor starting rates. Confirm final custom quotes directly on each vendor profile.
            </p>
        </div>
    </div>

    {{-- Live curated pillars --}}
    <section class="space-y-4">
        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-end">
            <div>
                <h2 class="font-serif text-[24px] font-semibold text-wine-dark">Vendor Suggestions by Category</h2>
                <p class="text-[11.5px] text-muted">Real approved listings matched to each category’s suggested budget share.</p>
            </div>
            <x-ws.btn variant="outline" size="sm" :href="route('vendors.explore')">Browse Full Directory</x-ws.btn>
        </div>

        @foreach ($pillars as $pillar)
            @php
                $vendor = $pillar['primary'];
                $alt = $pillar['alternative'];
                $isSaved = $vendor ? in_array($vendor->id, $savedVendorIds, true) : false;
            @endphp
            <x-ws.card class="overflow-hidden p-4 sm:p-5">
                @if (! $vendor)
                    <div class="flex flex-wrap items-center justify-between gap-3 py-3">
                        <div class="flex items-center gap-3">
                            <span class="flex size-10 items-center justify-center rounded-xl bg-chip text-wine">
                                <x-ws.icon :name="$pillar['icon']" :size="18" />
                            </span>
                            <div>
                                <h3 class="font-serif text-[18px] font-semibold text-wine-dark">{{ $pillar['label'] }}</h3>
                                <p class="text-[11.5px] text-muted">No approved vendors listed in this category yet.</p>
                            </div>
                        </div>
                        <x-ws.btn variant="outline" size="sm" :href="route('vendors.explore', ['category' => $pillar['slug']])">Check Directory</x-ws.btn>
                    </div>
                @else
                    <div class="grid gap-5 md:grid-cols-[240px_1fr]">
                        <div>
                            <div class="relative h-44 overflow-hidden rounded-xl bg-gradient-to-br from-[#a9808a] to-[#5c132e]">
                                @if ($vendor->cover_image_url)
                                    <img src="{{ $vendor->cover_image_url }}" alt="{{ $vendor->business_name }}" class="h-full w-full object-cover" onerror="this.style.display='none'">
                                @endif
                                <span class="absolute left-2.5 top-2.5 rounded-full bg-wine-dark px-2.5 py-1 text-[9.5px] font-bold text-white">{{ $pillar['label'] }}</span>
                                <span class="absolute bottom-2.5 right-2.5 inline-flex items-center gap-1 rounded-full bg-white/95 px-2 py-0.5 text-[10px] font-bold text-ink shadow">
                                    <x-ws.icon name="star" :size="10" class="fill-[#e0a030] text-[#e0a030]" />
                                    {{ number_format((float) $vendor->rating, 2) }} ({{ $vendor->reviews_count }})
                                </span>
                            </div>
                            <p class="mt-2 flex items-center gap-1.5 text-[10.5px] text-muted">
                                <x-ws.icon name="map-pin" :size="11" class="text-wine" />
                                {{ $vendor->location_label }}{{ $vendor->island_wide ? ' • Islandwide' : '' }}
                            </p>
                        </div>

                        <div class="flex min-w-0 flex-col">
                            <div class="flex flex-col justify-between gap-2 sm:flex-row">
                                <div class="min-w-0">
                                    <h3 class="font-serif text-[20px] font-semibold leading-snug text-wine-dark">{{ $vendor->business_name }}</h3>
                                    <p class="text-[12px] font-medium text-[#8a6410]">{{ $vendor->category_label }}</p>
                                </div>
                                <div class="shrink-0 sm:text-right">
                                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">
                                        Starting Rate ({{ $pillar['share_pct'] }}% pool{{ $pillar['pool'] > 0 ? ': '.$currency.' '.$lkr($pillar['pool']) : '' }})
                                    </p>
                                    <p class="font-serif text-[22px] font-semibold leading-tight text-wine-dark">
                                        {{ $currency }} {{ $lkr($vendor->starting_price) }}
                                    </p>
                                    @if ($pillar['within_budget'] !== null)
                                        <p class="text-[10.5px] font-medium {{ $pillar['within_budget'] ? 'text-[#2f7544]' : 'text-[#b3262f]' }}">
                                            {{ $pillar['within_budget'] ? 'Within suggested pool' : 'Above suggested pool' }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            @if ($vendor->description)
                                <p class="mt-3 line-clamp-2 text-[12px] leading-relaxed text-muted">{{ $vendor->description }}</p>
                            @endif

                            @if ($alt)
                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[11px]">
                                    <span>
                                        <span class="text-[9px] font-bold uppercase tracking-[.08em] text-muted">Alternative</span>
                                        <b class="ml-2 text-ink">{{ $alt->business_name }}</b>
                                        <span class="ml-1 text-muted">{{ $currency }} {{ $lkr($alt->starting_price) }}</span>
                                    </span>
                                    <a href="{{ route('vendors.show', $alt) }}" class="font-semibold text-wine hover:underline">View Alternative →</a>
                                </div>
                            @endif

                            <div class="mt-auto flex flex-wrap items-center justify-end gap-2 pt-3">
                                <form method="POST" action="{{ route('workspace.wishlist.store') }}">
                                    @csrf
                                    <input type="hidden" name="vendor_id" value="{{ $vendor->id }}">
                                    <x-ws.btn variant="soft" size="sm" icon="heart" type="submit">
                                        {{ $isSaved ? 'Saved in Wishlist' : 'Save to Wishlist' }}
                                    </x-ws.btn>
                                </form>
                                <x-ws.btn variant="primary" size="sm" iconRight="arrow-right" :href="route('vendors.show', $vendor)">
                                    View Profile
                                </x-ws.btn>
                            </div>
                        </div>
                    </div>
                @endif
            </x-ws.card>
        @endforeach
    </section>
</div>
@endsection
