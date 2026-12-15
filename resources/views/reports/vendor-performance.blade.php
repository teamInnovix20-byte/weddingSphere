@extends('layouts.dashboard')

@section('title', 'Vendor Performance Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';

    $vendors = [
        ['name' => 'Heritance Tea Factory', 'service' => 'Venue & Catering', 'rating' => '4.9', 'onTime' => 100,
         'reply' => '1 hour',  'last' => 'Nov 12, 2025', 'status' => ['green', 'Excellent'], 'img' => 'images/vendors/venue-grand-ballroom.jpg'],
        ['name' => 'Golden Moments',        'service' => 'Photography & Film', 'rating' => '4.8', 'onTime' => 96,
         'reply' => '3 hours', 'last' => 'Nov 08, 2025', 'status' => ['green', 'Excellent'], 'img' => 'images/vendors/photo-kandyan-poruwa.jpg'],
        ['name' => 'Mayura Botanical Floral Artists', 'service' => 'Floral & Poruwa', 'rating' => '4.6', 'onTime' => 92,
         'reply' => '5 hours', 'last' => 'Oct 30, 2025', 'status' => ['green', 'Good'], 'img' => 'images/vendors/floral-poruwa-decor.jpg'],
        ['name' => 'Studio Purna',          'service' => 'Attire & Makeup', 'rating' => '4.5', 'onTime' => 88,
         'reply' => '1 day',   'last' => 'Oct 24, 2025', 'status' => ['gold', 'Watch'], 'img' => 'images/vendors/bridal-makeup-jewellery.jpg'],
        ['name' => 'Serendib Beats',        'service' => 'Music & Rituals', 'rating' => '4.2', 'onTime' => 80,
         'reply' => '2 days',  'last' => 'Oct 15, 2025', 'status' => ['gold', 'Watch'], 'img' => 'images/vendors/wedding-cake-luxury.jpg'],
    ];

    $reviews = [
        ['Heritance Tea Factory', 'Venue & Catering', 'Nov 12, 2025'],
        ['Golden Moments', 'Photography & Film', 'Nov 08, 2025'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Vendor Performance SLA" title="Vendor Performance"
        subtitle="How each vendor is doing on time, on replies and on the quality of their work.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your vendor report…', 'info')">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="star" href="{{ $link('workspace.bookings.review') }}">Write a Review</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="vendors" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Average Rating" value="4.6" suffix="/ 5" icon="star" iconTone="gold" sub="From 18 reviews" />
        <x-ws.stat-card label="On-Time Delivery" value="91%" icon="clock" iconTone="green" sub="Across all vendors" :progress="91" progressTone="green" />
        <x-ws.stat-card label="Average Reply Time" value="9 hrs" icon="message" iconTone="rose" sub="Your vendors' average" />
        <x-ws.stat-card label="Open Issues" value="1" icon="circle-alert" iconTone="gold" sub="Waiting on the vendor" subTone="gold" />
    </div>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1fr_320px]">

        {{-- Vendor table --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="award" tone="gold" title="Vendor Scorecard"
                              sub="Rating, punctuality and reply speed for every booking">
                <x-ws.badge tone="gray" class="normal-case">{{ count($vendors) }} vendors</x-ws.badge>
            </x-ws.card-header>

            <div class="-mx-2 mt-4 overflow-x-auto px-2">
                <table class="w-full min-w-[760px] text-left text-[12px]">
                    <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="rounded-l-lg px-3 py-2.5">Vendor</th>
                            <th class="px-3">Rating</th>
                            <th class="px-3">On time</th>
                            <th class="px-3">Replies in</th>
                            <th class="px-3">Last review</th>
                            <th class="rounded-r-lg px-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @foreach ($vendors as $v)
                            <tr class="transition hover:bg-[#fff8f6]">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <img src="{{ asset($v['img']) }}" alt="" class="size-8 shrink-0 rounded-lg object-cover" onerror="this.style.display='none'">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $v['name'] }}</p>
                                            <p class="text-[10px] text-muted">{{ $v['service'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 font-semibold text-ink">
                                        <x-ws.icon name="star" :size="11" class="text-[#a77a1f]" /> {{ $v['rating'] }}
                                    </span>
                                </td>
                                <td class="px-3">
                                    <div class="flex items-center gap-2">
                                        <x-ws.progress :value="$v['onTime']" tone="green" class="w-16" />
                                        <span class="text-[10.5px] text-muted">{{ $v['onTime'] }}%</span>
                                    </div>
                                </td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['reply'] }}</td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['last'] }}</td>
                                <td class="px-3 text-right"><x-ws.badge :tone="$v['status'][0]" class="normal-case">{{ $v['status'][1] }}</x-ws.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <p class="mt-4 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[10.5px] leading-relaxed text-muted">
                "SLA" simply means the service level you agreed with a vendor — such as how fast they reply and how close they stay to the agreed dates.
            </p>
        </x-ws.card>

        {{-- Side --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="star" tone="rose" title="Reviews to Write" sub="Share your experience to help other couples" />
                <div class="mt-4 space-y-2">
                    @foreach ($reviews as [$name, $service, $date])
                        <a href="{{ $link('workspace.bookings.review') }}"
                           class="flex items-center justify-between gap-3 rounded-lg border border-line/60 bg-[#fff9f8] px-3 py-2.5 transition hover:border-wine/30 hover:bg-bg-soft">
                            <span>
                                <span class="block text-[11.5px] font-semibold text-ink">{{ $name }}</span>
                                <span class="block text-[10px] text-muted">{{ $service }} · {{ $date }}</span>
                            </span>
                            <x-ws.icon name="chevron-right" :size="13" class="text-muted" />
                        </a>
                    @endforeach
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="circle-alert" tone="gold" title="Needs Attention" sub="One vendor is behind" />
                <div class="mt-3 rounded-lg border border-[#f0e3c8] bg-[#fffaf0] p-3">
                    <p class="text-[11.5px] font-semibold text-ink">Serendib Beats</p>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">Replies take about 2 days and one rehearsal was moved. Confirm the final line-up for the Poruwa ceremony.</p>
                    <a href="{{ $link('workspace.messages') }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                        Send a message <x-ws.icon name="arrow-right" :size="11" />
                    </a>
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="thumbs-up" tone="green" title="How the rating works" />
                <ul class="mt-3 space-y-2 text-[10.5px] leading-relaxed text-muted">
                    <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-wine"></span> 5 stars: on time, great to work with</li>
                    <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-wine"></span> 4 stars: small delays, good result</li>
                    <li class="flex gap-2"><span class="mt-1 size-1.5 shrink-0 rounded-full bg-wine"></span> 3 stars or less: delays or issues to follow up</li>
                </ul>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
