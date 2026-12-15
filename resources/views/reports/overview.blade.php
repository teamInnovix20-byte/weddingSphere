@extends('layouts.dashboard')

@section('title', 'Reports Overview - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Frontend only: sample data, matching the Budget Hub, Bookings and Guests pages.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format($n);

    $categories = [
        ['name' => 'Venue, Ballroom & High Tea',        'planned' => 1575000, 'actual' => 1575000, 'diff' => 0,     'bar' => 100],
        ['name' => 'Photography & Film',               'planned' => 630000,  'actual' => 630000,  'diff' => 0,     'bar' => 100],
        ['name' => 'Attire, Osariya & Groom Suite',    'planned' => 525000,  'actual' => 490000,  'diff' => 35000, 'bar' => 93],
        ['name' => 'Floral, Poruwa & Décor',           'planned' => 490000,  'actual' => 420000,  'diff' => 70000, 'bar' => 86],
        ['name' => 'Music & Traditional Performers',   'planned' => 280000,  'actual' => 240000,  'diff' => 40000, 'bar' => 86],
    ];

    // Monthly totals add up to the committed amount (LKR 3,355,000).
    $months = [
        ['label' => 'Oct 2025', 'amount' => 'LKR 1.31M', 'state' => 'Paid',       'tone' => 'wine', 'height' => 'h-[78%]', 'bar' => 'bg-wine'],
        ['label' => 'Nov 2025', 'amount' => 'LKR 148K',  'state' => 'In escrow',  'tone' => 'gold', 'height' => 'h-[24%]', 'bar' => 'bg-[#e8c27a]'],
        ['label' => 'Dec 2025', 'amount' => 'LKR 1.16M', 'state' => 'Due',        'tone' => 'gold', 'height' => 'h-[64%]', 'bar' => 'bg-[#c9a24a]'],
        ['label' => 'Jan 2026', 'amount' => 'LKR 737K',  'state' => 'Planned',    'tone' => 'gray', 'height' => 'h-[42%]', 'bar' => 'bg-[#e7d7d3]'],
    ];

    // Paid 1,310,000 + in escrow 148,000 + still due 1,897,000 = 3,355,000 committed.
    $payments = [
        ['Advance deposit (40%)', 'Heritance Tea Factory', '15 Oct 2025', 750000, 'Bank transfer', '#PAY-8821-01', 'Paid',      'green'],
        ['Photography advance',   'Golden Moments',        '22 Oct 2025', 315000, 'Card',          '#PAY-8821-02', 'Paid',      'green'],
        ['Floral advance',        'Mayura Floral',         '24 Oct 2025', 85000,  'Bank transfer', '#PAY-8821-03', 'Paid',      'green'],
        ['Attire deposit',        'Studio Purna',          '28 Oct 2025', 160000, 'Card',          '#PAY-8821-04', 'Paid',      'green'],
        ['Post-production hold',  'Golden Moments',        '20 Nov 2025', 148000, 'In escrow',     '#PAY-8821-05', 'In escrow', 'gold'],
        ['Floral balance',        'Mayura Floral',         '10 Dec 2025', 335000, 'Auto release',  'Pending',      'Due',       'gold'],
        ['Venue final balance',   'Heritance Tea Factory', '18 Dec 2025', 825000, 'Auto release',  'Pending',      'Due',       'gold'],
        ['Attire balance',        'Studio Purna',          '05 Jan 2026', 330000, 'Auto release',  'Pending',      'Planned',   'gray'],
        ['Photography final',     'Golden Moments',        '05 Jan 2026', 167000, 'Auto release',  'Pending',      'Planned',   'gray'],
        ['Music & troupe',        'Serendib Beats',        '10 Jan 2026', 240000, 'Auto release',  'Pending',      'Planned',   'gray'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    {{-- Header --}}
    <x-ws.page-header eyebrow="Reports · Overview" title="Wedding Budget & Spending Report"
        subtitle="A clear view of your planned budget, what you have committed and what is still free.">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#dcf3dc] px-2.5 py-1 text-[10.5px] font-bold uppercase tracking-[.03em] text-[#1f5a2c]">
            <x-ws.icon name="circle-check" :size="11" /> 4.1% under budget
        </span>
        <x-ws.btn icon="download" onclick="showToast('Preparing your CSV file…', 'info')">Export CSV</x-ws.btn>
        <x-ws.btn variant="primary" icon="download" onclick="showToast('Preparing your report…', 'info')">Download Report</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="overview" />

    {{-- Couple / event strip --}}
    <x-ws.card class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex -space-x-2">
                <img src="{{ asset('images/profile/claire.jpg') }}" alt="Claire" class="size-9 rounded-full border-2 border-white object-cover">
                <img src="{{ asset('images/profile/julian.jpg') }}" alt="Julian" class="size-9 rounded-full border-2 border-white object-cover">
            </div>
            <div class="min-w-0">
                <p class="truncate text-[13.5px] font-semibold text-ink">
                    Claire Senanayake &amp; Julian Jayawardena
                    <span class="ml-1 text-[10.5px] font-medium text-muted">#EVT-4912</span>
                </p>
                <p class="truncate text-[11px] text-muted">Heritage Tea Factory · Nuwara Eliya · Dec 18, 2025</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <x-ws.badge tone="green" icon="circle-check">On track</x-ws.badge>
            <x-ws.badge tone="gray" icon="calendar">Oct 2025 – Jan 2026</x-ws.badge>
        </div>
    </x-ws.card>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <x-ws.stat-card label="Total Budget" prefix="LKR" value="3,500,000" icon="banknote" iconTone="gold"
                        sub="Approved spending limit" />
        <x-ws.stat-card label="Committed" prefix="LKR" value="3,355,000" icon="tag" iconTone="rose"
                        sub="96% of the budget" :progress="96" />
        <x-ws.stat-card label="Paid Out" prefix="LKR" value="1,310,000" icon="circle-check" iconTone="green"
                        sub="37% released so far" :progress="37" progressTone="green" />
        <x-ws.stat-card label="In Escrow" prefix="LKR" value="148,000" icon="lock" iconTone="gold"
                        sub="Held until you approve" subTone="gold" />
        <x-ws.stat-card label="Left to Allocate" prefix="LKR" value="145,000" icon="wallet" iconTone="green"
                        sub="4.1% under budget" subTone="green" />
    </div>

    {{-- Category spend + forecast --}}
    <div class="grid items-start gap-5 xl:grid-cols-[1fr_380px]">

        {{-- Spending by category --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="trending-up" tone="rose" title="Spending by Category"
                              sub="Planned against actual amounts for each part of the wedding">
                <span class="flex items-center gap-3 text-[10px] font-medium text-muted">
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-wine"></span> Actual</span>
                    <span class="inline-flex items-center gap-1"><span class="size-2 rounded-full bg-[#e7d7d3]"></span> Planned</span>
                </span>
            </x-ws.card-header>

            <div class="mt-4 space-y-2.5">
                @foreach ($categories as $cat)
                    <div class="rounded-lg border border-line/60 bg-[#fff9f8] p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[12.5px] font-semibold text-ink">{{ $cat['name'] }}</p>
                            <x-ws.badge :tone="$cat['diff'] > 0 ? 'green' : 'gray'" class="normal-case">
                                {{ $cat['diff'] > 0 ? 'LKR '.$lkr($cat['diff']).' under' : 'On budget' }}
                            </x-ws.badge>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                            <span>Planned <b class="text-ink">LKR {{ $lkr($cat['planned']) }}</b></span>
                            <span>Actual <b class="text-ink">LKR {{ $lkr($cat['actual']) }}</b></span>
                        </div>
                        <x-ws.progress :value="$cat['bar']" class="mt-2" />
                    </div>
                @endforeach
            </div>
        </x-ws.card>

        {{-- Forecast column --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="calendar" tone="gold" title="Monthly Payment Forecast"
                                  sub="How your vendor payments are spread across the season" />

                <div class="mt-5 flex h-[170px] items-end gap-2.5">
                    @foreach ($months as $m)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5 text-center">
                            <span class="text-[10px] font-semibold text-ink">{{ $m['amount'] }}</span>
                            <div class="w-full rounded-t-lg {{ $m['bar'] }} {{ $m['height'] }}"></div>
                            <p class="text-[9.5px] text-muted">{{ $m['label'] }}</p>
                            <x-ws.badge :tone="$m['tone']" class="normal-case">{{ $m['state'] }}</x-ws.badge>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            <x-ws.card class="flex items-start gap-3 p-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="shield-check" :size="15" />
                </span>
                <div>
                    <p class="text-[12px] font-semibold text-ink">Payments only move when you approve</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Money held in escrow is released to a vendor after you and your partner approve the completed work.</p>
                </div>
            </x-ws.card>

            <x-ws.card class="overflow-hidden">
                <img src="{{ asset('images/vendors/venue-grand-ballroom.jpg') }}" alt="Heritage Tea Factory venue"
                     class="h-32 w-full object-cover" onerror="this.remove()">
                <div class="flex items-center justify-between gap-2 p-3">
                    <div>
                        <p class="text-[11.5px] font-semibold text-ink">Heritage Tea Factory</p>
                        <p class="text-[10.5px] text-muted">Nuwara Eliya</p>
                    </div>
                    <a href="{{ $link('workspace.bookings.index') }}" class="text-[10.5px] font-semibold text-wine hover:underline">View booking</a>
                </div>
            </x-ws.card>
        </div>
    </div>

    {{-- Payment schedule --}}
    <x-ws.card class="p-5 sm:p-6">
        <x-ws.card-header icon="receipt" tone="gold" title="Payment Schedule"
                          sub="Every payment planned for your vendors">
            <x-ws.badge tone="gray" class="normal-case">{{ count($payments) }} payments</x-ws.badge>
        </x-ws.card-header>

        <div class="-mx-2 mt-4 overflow-x-auto px-2">
            <table class="w-full min-w-[820px] text-left text-[12px]">
                <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                    <tr>
                        <th class="rounded-l-lg px-3 py-2.5">Payment</th>
                        <th class="px-3">Vendor</th>
                        <th class="px-3">Due date</th>
                        <th class="px-3">Amount</th>
                        <th class="px-3">Method</th>
                        <th class="px-3">Receipt</th>
                        <th class="rounded-r-lg px-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/50">
                    @foreach ($payments as [$name, $vendor, $due, $amount, $method, $receipt, $status, $tone])
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $name }}</td>
                            <td class="px-3 text-ink">{{ $vendor }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $due }}</td>
                            <td class="px-3 whitespace-nowrap font-semibold text-ink">LKR {{ $lkr($amount) }}</td>
                            <td class="px-3 text-muted">{{ $method }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $receipt }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$tone" class="normal-case">{{ $status }}</x-ws.badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ws.card>

    {{-- Tax note --}}
    <x-ws.card class="flex flex-col gap-3 border-[#f0e3c8] bg-[#fffaf0] p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-start gap-3">
            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]">
                <x-ws.icon name="info" :size="15" />
            </span>
            <div>
                <p class="text-[12px] font-semibold text-ink">Tax note</p>
                <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">2.5% withholding tax is taken from vendor payments and paid to the Inland Revenue on your behalf. Receipts are kept with your invoices.</p>
            </div>
        </div>
        <a href="{{ $link('workspace.bookings.invoices') }}" class="inline-flex shrink-0 items-center gap-1 text-[11px] font-semibold text-wine hover:underline">
            View invoices <x-ws.icon name="arrow-right" :size="12" />
        </a>
    </x-ws.card>
</div>
@endsection
