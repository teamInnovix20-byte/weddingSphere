@extends('layouts.dashboard')

@section('title', 'Vendor Performance Report - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Vendor Performance SLA" title="Vendor Performance"
        subtitle="How each vendor is doing on time, on replies and on the quality of their work.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'vendors') }}">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="star" href="{{ $link('workspace.bookings.review') }}">Write a Review</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="vendors" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Average Rating" :value="$stats['avg_rating']" suffix="/ 5" icon="star" iconTone="gold" :sub="'From '.$stats['reviews_total'].' reviews'" />
        <x-ws.stat-card label="On-Time Delivery" value="—" icon="clock" iconTone="green" sub="Not tracked yet" />
        <x-ws.stat-card label="Average Reply Time" :value="$stats['avg_reply']" icon="message" iconTone="rose" sub="From your bookings and inquiries" />
        <x-ws.stat-card label="Open Issues" :value="number_format($stats['open_issues'])" icon="circle-alert" iconTone="gold" sub="Waiting over 48 hours" subTone="gold" />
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
                        @forelse ($vendors as $v)
                            <tr class="transition hover:bg-[#fff8f6]">
                                <td class="px-3 py-3">
                                    <div class="flex items-center gap-2.5">
                                        @if (! empty($v['img']))
                                            <img src="{{ $v['img'] }}" alt="" class="size-8 shrink-0 rounded-lg object-cover" onerror="this.style.display='none'">
                                        @endif
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $v['name'] }}</p>
                                            <p class="text-[10px] text-muted">{{ $v['service'] }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 font-semibold text-ink">
                                        <x-ws.icon name="star" :size="11" class="text-[#a77a1f]" /> {{ $v['rating'] }}@if($v['rating'] !== '—') <span class="text-[10px] font-normal text-muted">({{ $v['reviews_count'] }})</span> @endif
                                    </span>
                                </td>
                                <td class="px-3 whitespace-nowrap text-muted">Not tracked</td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['reply'] }}</td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $v['last'] }}</td>
                                <td class="px-3 text-right"><x-ws.badge :tone="$v['status'][0]" class="normal-case">{{ $v['status'][1] }}</x-ws.badge></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-3 py-6 text-center text-muted">No vendor bookings yet — performance will appear after your first booking.</td></tr>
                        @endforelse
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
                    @forelse ($reviews_to_write as $review)
                        <a href="{{ $review['url'] }}"
                           class="flex items-center justify-between gap-3 rounded-lg border border-line/60 bg-[#fff9f8] px-3 py-2.5 transition hover:border-wine/30 hover:bg-bg-soft">
                            <span>
                                <span class="block text-[11.5px] font-semibold text-ink">{{ $review['name'] }}</span>
                                <span class="block text-[10px] text-muted">{{ $review['service'] }} · {{ $review['date'] }}</span>
                            </span>
                            <x-ws.icon name="chevron-right" :size="13" class="text-muted" />
                        </a>
                    @empty
                        <p class="rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">Nothing to review yet. Confirmed vendors will appear here.</p>
                    @endforelse
                </div>
            </x-ws.card>

            <x-ws.card class="p-5">
                <x-ws.card-header icon="circle-alert" tone="gold" title="Needs Attention" :sub="$attention ? 'Waiting on a vendor' : 'All clear'" />
                @if (! empty($attention))
                <div class="mt-3 rounded-lg border border-[#f0e3c8] bg-[#fffaf0] p-3">
                    <p class="text-[11.5px] font-semibold text-ink">{{ $attention['name'] }}</p>
                    <p class="mt-1 text-[10.5px] leading-relaxed text-muted">{{ $attention['message'] }}</p>
                    <a href="{{ $attention['url'] }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                        View booking <x-ws.icon name="arrow-right" :size="11" />
                    </a>
                </div>
                @else
                    <p class="mt-3 rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No vendor is waiting over 48 hours right now.</p>
                @endif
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
