@extends('layouts.dashboard')

@section('title', 'Booking Reports - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format($n);

    $bookings = [
        ['Golden Moments Photography & Films', 'Photography & Film', 'Dec 18, 2025', 630000, 'LKR 315,000', 'Confirmed', 'green'],
        ['Heritance Tea Factory Grand Ballroom', 'Venue & Catering', 'Dec 18, 2025', 1575000, 'LKR 750,000', 'Confirmed', 'green'],
        ['Mayura Botanical Floral Artists', 'Floral & Poruwa', 'Dec 18, 2025', 420000, 'LKR 85,000', 'Confirmed', 'green'],
        ['Studio Purna Bridal & Kandyan Dressing', 'Attire & Makeup', 'Dec 18, 2025', 490000, 'LKR 160,000', 'Confirmed', 'green'],
        ['Serendib Beats & Traditional Troupe', 'Music & Rituals', 'Dec 18, 2025', 240000, 'Not paid', 'Awaiting vendor', 'gold'],
    ];

    // Paid 1,310,000 + in escrow 148,000 + still to pay 1,897,000 = 3,355,000.
    $payments = [
        ['Paid to vendors', 1310000, 39, 'wine'],
        ['Held in escrow', 148000, 4, 'gold'],
        ['Still to pay', 1897000, 57, 'sand'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Booking Reports" title="Booking Reports"
        subtitle="Every vendor booking, what it costs and where its payment stands.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your booking report…', 'info')">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="calendar" href="{{ $link('workspace.bookings.index') }}">Open My Bookings</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="bookings" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Total Bookings" value="5" icon="calendar" iconTone="rose" sub="All ceremonies combined" />
        <x-ws.stat-card label="Confirmed" value="4" icon="circle-check" iconTone="green" sub="Contracts signed" subTone="green" />
        <x-ws.stat-card label="Waiting" value="1" icon="clock" iconTone="gold" sub="Vendor reply pending" subTone="gold" />
        <x-ws.stat-card label="Total Value" prefix="LKR" value="3,355,000" icon="tag" iconTone="gold" sub="Across all bookings" />
    </div>

    <div class="grid grid-cols-1 items-start gap-5 xl:grid-cols-[1fr_340px]">

        {{-- Booking table --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="file-text" tone="rose" title="Booking List" sub="Sorted by event date">
                <x-ws.badge tone="gray" class="normal-case">{{ count($bookings) }} bookings</x-ws.badge>
            </x-ws.card-header>

            <div class="-mx-2 mt-4 overflow-x-auto px-2">
                <table class="w-full min-w-[720px] text-left text-[12px]">
                    <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                        <tr>
                            <th class="rounded-l-lg px-3 py-2.5">Vendor</th>
                            <th class="px-3">Service</th>
                            <th class="px-3">Event date</th>
                            <th class="px-3">Total</th>
                            <th class="px-3">Deposit paid</th>
                            <th class="rounded-r-lg px-3 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/50">
                        @foreach ($bookings as [$vendor, $service, $date, $total, $deposit, $status, $tone])
                            <tr class="transition hover:bg-[#fff8f6]">
                                <td class="px-3 py-3 font-semibold text-ink">{{ $vendor }}</td>
                                <td class="px-3 text-ink">{{ $service }}</td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $date }}</td>
                                <td class="px-3 whitespace-nowrap font-semibold text-ink">LKR {{ $lkr($total) }}</td>
                                <td class="px-3 whitespace-nowrap text-muted">{{ $deposit }}</td>
                                <td class="px-3 text-right"><x-ws.badge :tone="$tone" class="normal-case">{{ $status }}</x-ws.badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-ws.card>

        {{-- Payment position --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="wallet" tone="gold" title="Where Payments Stand" sub="Out of LKR 3,355,000" />
                <div class="mt-4 space-y-3">
                    @foreach ($payments as [$label, $amount, $percent, $tone])
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $label }}</span>
                                <span class="font-semibold text-ink">LKR {{ $lkr($amount) }}</span>
                            </div>
                            <x-ws.progress :value="$percent" :tone="$tone" class="mt-1.5" />
                            <p class="mt-1 text-[10px] text-muted">{{ $percent }}% of the total</p>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            <x-ws.card class="flex items-start gap-3 border-[#f0e3c8] bg-[#fffaf0] p-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="info" :size="15" />
                </span>
                <div>
                    <p class="text-[12px] font-semibold text-ink">One booking needs attention</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Serendib Beats has not confirmed the final line-up yet. Open My Bookings to message the vendor.</p>
                    <a href="{{ $link('workspace.bookings.index') }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                        View booking <x-ws.icon name="arrow-right" :size="11" />
                    </a>
                </div>
            </x-ws.card>
        </div>
    </div>
</div>
@endsection
