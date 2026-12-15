@extends('layouts.dashboard')

@section('title', 'Venue Search Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format($n);

    $searches = ['Heritage hotel Nuwara Eliya', 'Ballroom for 250 guests', 'Garden ceremony Colombo', 'Beach wedding south coast', 'Poruwa at a hotel'];

    $venues = [
        ['name' => 'Heritage Tea Factory', 'place' => 'Nuwara Eliya', 'capacity' => '300 guests', 'price' => 1575000,
         'rating' => '4.9', 'views' => 42, 'status' => ['green', 'Booked'], 'img' => 'images/vendors/venue-heritage-courtyard.jpg'],
        ['name' => 'Grand Ballroom Colombo', 'place' => 'Colombo 03', 'capacity' => '400 guests', 'price' => 1950000,
         'rating' => '4.7', 'views' => 35, 'status' => ['gold', 'Shortlisted'], 'img' => 'images/vendors/venue-grand-ballroom.jpg'],
        ['name' => 'Cinnamon Grand', 'place' => 'Colombo 02', 'capacity' => '350 guests', 'price' => 1780000,
         'rating' => '4.8', 'views' => 28, 'status' => ['gold', 'Shortlisted'], 'img' => 'images/vendors/photo-church-gala.jpg'],
        ['name' => 'Beach Resort Bentota', 'place' => 'Bentota', 'capacity' => '200 guests', 'price' => 1250000,
         'rating' => '4.5', 'views' => 21, 'status' => ['gray', 'Viewed'], 'img' => 'images/vendors/venue-beach-resort.jpg'],
        ['name' => 'Tea Highlands Retreat', 'place' => 'Ella', 'capacity' => '150 guests', 'price' => 980000,
         'rating' => '4.4', 'views' => 16, 'status' => ['gray', 'Viewed'], 'img' => 'images/vendors/photo-tea-highlands.jpg'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Venue Search Intelligence" title="Venue Search"
        subtitle="What you searched for, which venues you looked at and what they cost.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your venue report…', 'info')">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="search" href="{{ $link('vendors') }}">Search Venues</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="venues" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Venues Viewed" value="28" icon="eye" iconTone="rose" sub="In the last 30 days" />
        <x-ws.stat-card label="Shortlisted" value="3" icon="star" iconTone="gold" sub="Saved for comparing" />
        <x-ws.stat-card label="Compared" value="2" icon="swap" iconTone="rose" sub="Side-by-side views" />
        <x-ws.stat-card label="Average Price" prefix="LKR" value="1,507,000" icon="banknote" iconTone="gold" sub="Per venue booking" />
    </div>

    <x-ws.card class="p-5">
        <x-ws.card-header icon="search" tone="rose" title="Your Recent Searches" sub="Tap a search to look again">
            <a href="{{ $link('vendors') }}" class="text-wine-dark hover:underline">Open vendor search</a>
        </x-ws.card-header>
        <div class="mt-4 flex flex-wrap gap-2">
            @foreach ($searches as $search)
                <a href="{{ $link('vendors') }}"
                   class="inline-flex items-center gap-1.5 rounded-full border border-line bg-[#fff9f8] px-3 py-1.5 text-[11px] font-medium text-ink transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine">
                    <x-ws.icon name="search" :size="11" class="text-muted" /> {{ $search }}
                </a>
            @endforeach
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
                            <th class="px-3">Capacity</th>
                            <th class="px-3">Price</th>
                            <th class="px-3">Rating</th>
                            <th class="px-3">Views</th>
                            <th class="rounded-r-lg px-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @foreach ($venues as $v)
                            <tr class="transition hover:bg-[#fff8f6]">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ asset($v['img']) }}" alt="" class="size-8 shrink-0 rounded-lg object-cover" onerror="this.style.display='none'">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $v['name'] }}</p>
                                            <p class="text-[10px] text-muted">{{ $v['place'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['capacity'] }}</td>
                                <td class="px-3 whitespace-nowrap font-semibold text-ink">LKR {{ $lkr($v['price']) }}</td>
                                <td class="px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 font-semibold text-ink">
                                        <x-ws.icon name="star" :size="11" class="text-[#a77a1f]" /> {{ $v['rating'] }}
                                    </span>
                                </td>
                                <td class="px-3 text-muted">{{ $v['views'] }}</td>
                                <td class="px-3 text-right"><x-ws.badge :tone="$v['status'][0]" class="normal-case">{{ $v['status'][1] }}</x-ws.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ws.card>

        {{-- Side --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="trending-up" tone="rose" title="What You Search For" sub="Most used filters" />
                <div class="mt-4 space-y-3">
                    @foreach ([['Guest capacity 200–300', 78], ['Location: hill country', 64], ['Price under LKR 2M', 52], ['Indoor ballroom', 41]] as [$label, $pct])
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $label }}</span>
                                <span class="text-muted">{{ $pct }}%</span>
                            </div>
                            <x-ws.progress :value="$pct" class="mt-1.5" />
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="building" tone="gold" title="Your Venue" sub="The one you booked" />
                <div class="mt-3 overflow-hidden rounded-lg border border-line/60">
                    <img src="{{ asset('images/vendors/venue-heritage-courtyard.jpg') }}" alt="Heritage Tea Factory" class="h-28 w-full object-cover" onerror="this.remove()">
                    <div class="p-3">
                        <p class="text-[11.5px] font-semibold text-ink">Heritage Tea Factory</p>
                        <p class="text-[10px] text-muted">Nuwara Eliya · 300 guests</p>
                        <a href="{{ $link('workspace.bookings.index') }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                            View booking <x-ws.icon name="arrow-right" :size="11" />
                        </a>
                    </div>
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
