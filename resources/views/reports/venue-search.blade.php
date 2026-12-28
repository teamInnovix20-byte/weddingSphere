@extends('layouts.dashboard')

@section('title', 'Venue Search Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format((float) $n);
    $currency = $currency ?? 'LKR';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Venue Search Intelligence" title="Venue Search"
        subtitle="What you searched for, which venues you looked at and what they cost.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'venues') }}">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="search" href="{{ $link('vendors') }}">Search Venues</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="venues" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Venues Viewed" :value="number_format($stats['viewed_30d'])" icon="eye" iconTone="rose" sub="In the last 30 days" />
        <x-ws.stat-card label="Shortlisted" :value="number_format($stats['shortlisted'])" icon="star" iconTone="gold" sub="Saved for comparing" />
        <x-ws.stat-card label="Compared" :value="number_format($stats['compared'])" icon="swap" iconTone="rose" sub="Side-by-side views" />
        <x-ws.stat-card label="Average Price" :prefix="$currency" :value="$lkr($stats['avg_price'])" icon="banknote" iconTone="gold" sub="Per venue booking" />
    </div>

    <x-ws.card class="p-5">
        <x-ws.card-header icon="search" tone="rose" title="Your Recent Searches" sub="Tap a search to look again">
            <a href="{{ $link('vendors') }}" class="text-wine-dark hover:underline">Open vendor search</a>
        </x-ws.card-header>
        <div class="mt-4 flex flex-wrap gap-2">
            @forelse ($searches as $search)
                <a href="{{ $search['url'] }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-line bg-[#fff9f8] px-3 py-1.5 text-[11px] font-medium text-ink transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine">
                    <x-ws.icon name="search" :size="11" class="text-muted" /> {{ $search['label'] }}
                </a>
            @empty
                <p class="text-[11px] text-muted">No searches recorded yet — your vendor searches will appear here.</p>
            @endforelse
        </div>
    </x-ws.card>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1fr_320px]">

        {{-- Venue table --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="building" tone="gold" title="Venues You Looked At"
                              sub="Ordered by how often you opened them">
                <x-ws.badge tone="gray" class="normal-case">{{ count($venues) }} venues</x-ws.badge>
            </x-ws.card-header>

            <div class="-mx-2 mt-4 overflow-x-auto px-2">
                <table class="w-full min-w-[720px] text-left text-[12px]">
                    <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="rounded-l-lg px-3 py-2.5">Venue</th>
                            <th class="px-3">Location</th>
                            <th class="px-3">Price</th>
                            <th class="px-3">Rating</th>
                            <th class="px-3">Views</th>
                            <th class="rounded-r-lg px-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @forelse ($venues as $v)
                            <tr class="transition hover:bg-[#fff8f6]">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        @if (! empty($v['img']))
                                            <img src="{{ $v['img'] }}" alt="" class="size-8 shrink-0 rounded-lg object-cover" onerror="this.style.display='none'">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink"><a href="{{ $v['url'] }}" class="hover:text-wine hover:underline">{{ $v['name'] }}</a></p>
                                            <p class="text-[10px] text-muted">{{ $v['place'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['location'] }}</td>
                                <td class="px-3 whitespace-nowrap font-semibold text-ink">{{ $currency }} {{ $lkr($v['price']) }}</td>
                                <td class="px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 font-semibold text-ink">
                                        <x-ws.icon name="star" :size="11" class="text-[#a77a1f]" /> {{ $v['rating'] }}
                                    </span>
                                </td>
                                <td class="px-3 text-muted">{{ number_format($v['views']) }}</td>
                                <td class="px-3 text-right"><x-ws.badge :tone="$v['status'][0]" class="normal-case">{{ $v['status'][1] }}</x-ws.badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-muted">No venues viewed or shortlisted yet. <a href="{{ $link('vendors') }}" class="font-semibold text-wine hover:underline">Search venues</a> to get started.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-ws.card>

        {{-- Side --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="rose" title="What You Search For" sub="Most used filters" />
                <div class="mt-4 space-y-3">
                    @forelse ($top_filters as $filter)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $filter['label'] }}</span>
                                <span class="text-muted">{{ $filter['pct'] }}%</span>
                            </div>
                            <x-ws.progress :value="$filter['pct']" class="mt-1.5" />
                        </div>
                    @empty
                        <p class="text-[11px] text-muted">Search with filters to see what you use most.</p>
                    @endforelse
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="building" tone="gold" title="Your Venue" sub="The one you booked" />
                @if (! empty($booked_venue))
                <div class="mt-3 overflow-hidden rounded-lg border border-line/60">
                    @if (! empty($booked_venue['img']))
                        <img src="{{ $booked_venue['img'] }}" alt="{{ $booked_venue['name'] }}" class="h-28 w-full object-cover" onerror="this.remove()">
                    @endif
                    <div class="p-3">
                        <p class="text-[11.5px] font-semibold text-ink">{{ $booked_venue['name'] }}</p>
                        <p class="text-[10px] text-muted">{{ $booked_venue['place'] }}</p>
                        <a href="{{ $booked_venue['url'] }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                            View booking <x-ws.icon name="arrow-right" :size="11" />
                        </a>
                    </div>
                </div>
                @else
                    <p class="mt-3 rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No venue booked yet.</p>
                @endif
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
