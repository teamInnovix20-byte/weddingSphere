@extends('layouts.dashboard')

@section('title', 'Reports Overview - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format((float) $n);
    $currency = $currency ?? 'LKR';
    $photoUrl = auth()->user()?->profile_photo_url;
    $initials = collect(preg_split('/\s+/', trim((string) ($couple_label ?? ''))) ?: [])
        ->filter()
        ->map(fn (string $p): string => mb_strtoupper(mb_substr($p, 0, 1)))
        ->take(2)
        ->implode('');
    $isUnder = $stats['is_under'] ?? true;
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    {{-- Header --}}
    <x-ws.page-header eyebrow="Reports · Overview" title="Wedding Budget & Spending Report"
        subtitle="A clear view of your planned budget, what you have committed and what is still free.">
        @if ($wedding)
            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10.5px] font-bold uppercase tracking-[.03em] {{ $isUnder ? 'bg-[#dcf3dc] text-[#1f5a2c]' : 'bg-[#fde0e0] text-[#c43d4b]' }}">
                <x-ws.icon :name="$isUnder ? 'circle-check' : 'circle-alert'" :size="11" />
                {{ $currency }} {{ $lkr(abs((float) $stats['remaining_budget'])) }} {{ $isUnder ? 'under budget' : 'over budget' }}
            </span>
        @else
            <span class="inline-flex items-center gap-1.5 rounded-full bg-[#efe6e4] px-2.5 py-1 text-[10.5px] font-bold uppercase tracking-[.03em] text-muted">
                No wedding yet
            </span>
        @endif
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'overview') }}">Export CSV</x-ws.btn>
        <x-ws.btn variant="primary" icon="download" href="{{ route('workspace.reports.export', 'overview') }}">Download Report</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="overview" />

    {{-- Couple / event strip --}}
    <x-ws.card class="flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <div class="flex -space-x-2">
                @if ($photoUrl)
                    <img src="{{ $photoUrl }}" alt="{{ $couple_label }}" class="size-9 rounded-full border-2 border-white object-cover">
                @else
                    <span class="flex size-9 items-center justify-center rounded-full border-2 border-white bg-wine text-[11px] font-bold text-white">{{ $initials ?: 'W' }}</span>
                @endif
            </div>
            <div class="min-w-0">
                <p class="truncate text-[13.5px] font-semibold text-ink">
                    {{ $couple_label }}
                    @if ($wedding)<span class="ml-1 text-[10.5px] font-medium text-muted">#WS-{{ $wedding->id }}</span>@endif
                </p>
                <p class="truncate text-[11px] text-muted">{{ collect([$wedding?->venue_name, $wedding?->location, $wedding?->wedding_date?->format('M d, Y')])->filter()->implode(' · ') ?: 'Add your wedding details to see them here' }}</p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($wedding)
                <x-ws.badge :tone="$isUnder ? 'green' : 'red'" icon="circle-check">{{ $isUnder ? 'On track' : 'Over budget' }}</x-ws.badge>
            @endif
            <x-ws.badge tone="gray" icon="calendar">{{ $range_label }}</x-ws.badge>
        </div>
    </x-ws.card>

    {{-- KPI row --}}
    <div class="grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
        <x-ws.stat-card label="Total Budget" :prefix="$currency" :value="$lkr($stats['total_budget'])" icon="banknote" iconTone="gold"
                        sub="Approved spending limit" />
        <x-ws.stat-card label="Committed" :prefix="$currency" :value="$lkr($stats['committed'])" icon="tag" iconTone="rose"
                        :sub="$stats['committed_pct'].'% of the budget'" :progress="$stats['committed_pct']" />
        <x-ws.stat-card label="Paid Out" :prefix="$currency" :value="$lkr($stats['paid'])" icon="circle-check" iconTone="green"
                        :sub="$stats['paid_pct'].'% released so far'" :progress="$stats['paid_pct']" progressTone="green" />
        <x-ws.stat-card label="In Escrow" :prefix="$currency" :value="$lkr($stats['escrow'])" icon="lock" iconTone="gold"
                        sub="Held until you approve" subTone="gold" />
        <x-ws.stat-card label="Left to Allocate" :prefix="$currency" :value="$lkr($stats['remaining_budget'])" icon="wallet" iconTone="green"
                        :sub="$isUnder ? $stats['remaining_pct'].'% under budget' : 'Over budget'" :subTone="$isUnder ? 'green' : 'red'" />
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
                @forelse ($categories as $cat)
                    <div class="rounded-lg border border-line/60 bg-[#fff9f8] p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[12.5px] font-semibold text-ink">{{ $cat['name'] }}</p>
                            <x-ws.badge :tone="$cat['diff'] > 0 ? 'green' : ($cat['diff'] < 0 ? 'red' : 'gray')" class="normal-case">
                                {{ $cat['diff'] > 0 ? $currency.' '.$lkr($cat['diff']).' under' : ($cat['diff'] < 0 ? $currency.' '.$lkr(abs($cat['diff'])).' over' : 'On budget') }}
                            </x-ws.badge>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                            <span>Planned <b class="text-ink">{{ $currency }} {{ $lkr($cat['planned']) }}</b></span>
                            <span>Actual <b class="text-ink">{{ $currency }} {{ $lkr($cat['actual']) }}</b></span>
                        </div>
                        <x-ws.progress :value="$cat['bar']" class="mt-2" />
                    </div>
                @empty
                    <p class="rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No budget categories yet. <a href="{{ $link('workspace.budget') }}" class="font-semibold text-wine hover:underline">Open the Budget Hub</a> to add categories and expenses.</p>
                @endforelse
            </div>
        </x-ws.card>

        {{-- Forecast column --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="calendar" tone="gold" title="Monthly Payment Forecast"
                                  sub="How your vendor payments are spread across the season" />

                <div class="mt-5 flex h-[170px] items-end gap-2.5">
                    @forelse ($months as $m)
                        <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5 text-center">
                            <span class="text-[10px] font-semibold text-ink">{{ $m['amount'] }}</span>
                            <div class="w-full rounded-t-lg {{ $m['bar'] }}" style="height: {{ $m['height'] }}%"></div>
                            <p class="text-[9.5px] text-muted">{{ $m['label'] }}</p>
                            <x-ws.badge :tone="$m['tone']" class="normal-case">{{ $m['state'] }}</x-ws.badge>
                        </div>
                    @empty
                        <p class="self-center text-[11px] text-muted">No payments recorded yet.</p>
                    @endforelse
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
                @if (! empty($booked_venue))
                    @if (! empty($booked_venue['img']))
                        <img src="{{ $booked_venue['img'] }}" alt="{{ $booked_venue['name'] }}"
                             class="h-32 w-full object-cover" onerror="this.remove()">
                    @endif
                    <div class="flex items-center justify-between gap-2 p-3">
                        <div>
                            <p class="text-[11.5px] font-semibold text-ink">{{ $booked_venue['name'] }}</p>
                            <p class="text-[10.5px] text-muted">{{ $booked_venue['place'] }}</p>
                        </div>
                        <a href="{{ $link('workspace.bookings.index') }}" class="text-[10.5px] font-semibold text-wine hover:underline">View booking</a>
                    </div>
                @else
                    <div class="p-4">
                        <p class="text-[11.5px] font-semibold text-ink">No booked venue yet</p>
                        <p class="mt-0.5 text-[10.5px] text-muted">When you confirm a venue booking it will appear here.</p>
                        <a href="{{ $link('vendors') }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                            Search venues <x-ws.icon name="arrow-right" :size="11" />
                        </a>
                    </div>
                @endif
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
                    @forelse ($payments as $payment)
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $payment['name'] }}</td>
                            <td class="px-3 text-ink">{{ $payment['vendor'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $payment['due'] }}</td>
                            <td class="px-3 whitespace-nowrap font-semibold text-ink">{{ $currency }} {{ $lkr($payment['amount']) }}</td>
                            <td class="px-3 text-muted">{{ $payment['method'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $payment['reference'] }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$payment['tone']" class="normal-case">{{ $payment['status'] }}</x-ws.badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-6 text-center text-muted">No payments recorded yet. Add expenses in the Budget Hub to build this schedule.</td></tr>
                    @endforelse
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
                <p class="text-[12px] font-semibold text-ink">Where these numbers come from</p>
                <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">Totals come from your budget expenses and categories. Download the CSV report for the full breakdown, and keep receipts with your invoices.</p>
            </div>
        </div>
        <a href="{{ $link('workspace.bookings.invoices') }}" class="inline-flex shrink-0 items-center gap-1 text-[11px] font-semibold text-wine hover:underline">
            View invoices <x-ws.icon name="arrow-right" :size="12" />
        </a>
    </x-ws.card>
</div>
@endsection
