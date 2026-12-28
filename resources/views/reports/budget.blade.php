@extends('layouts.dashboard')

@section('title', 'Budget & Expense Analytics - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format((float) $n);
    $currency = $currency ?? 'LKR';
    $isUnder = $stats['is_under'] ?? true;
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Budget & Expense Analytics" title="Budget & Expense Analytics"
        subtitle="See where your money is going, category by category and month by month.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'budget') }}">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="wallet" href="{{ $link('workspace.budget') }}">Open Budget Hub</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="budget" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Total Budget" :prefix="$currency" :value="$lkr($stats['total_budget'])" icon="banknote" iconTone="gold" sub="Approved spending limit" />
        <x-ws.stat-card label="Committed" :prefix="$currency" :value="$lkr($stats['committed'])" icon="tag" iconTone="rose" :sub="$stats['committed_pct'].'% of the budget'" :progress="$stats['committed_pct']" />
        <x-ws.stat-card label="Paid Out" :prefix="$currency" :value="$lkr($stats['paid'])" icon="circle-check" iconTone="green" :sub="$stats['paid_pct'].'% released'" :progress="$stats['paid_pct']" progressTone="green" />
        <x-ws.stat-card label="Still Free" :prefix="$currency" :value="$lkr($stats['remaining_budget'])" icon="wallet" iconTone="green" :sub="$isUnder ? $stats['remaining_pct'].'% under budget' : 'Over budget'" :subTone="$isUnder ? 'green' : 'red'" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_360px]">

        {{-- Categories --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="trending-up" tone="rose" title="Spending by Category"
                              sub="Planned amount next to what is actually committed">
                <x-ws.badge tone="gray" class="normal-case">{{ count($categories) }} {{ count($categories) === 1 ? 'category' : 'categories' }}</x-ws.badge>
            </x-ws.card-header>

            <div class="mt-4 space-y-3">
                @forelse ($categories as $cat)
                    <div class="rounded-lg border border-line/60 bg-[#fff9f8] p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[12.5px] font-semibold text-ink">{{ $cat['name'] }}</p>
                            <x-ws.badge :tone="$cat['diff'] > 0 ? 'green' : ($cat['diff'] < 0 ? 'red' : 'gray')" class="normal-case">{{ $cat['diff'] > 0 ? $currency.' '.$lkr($cat['diff']).' under' : ($cat['diff'] < 0 ? $currency.' '.$lkr(abs($cat['diff'])).' over' : 'On budget') }}</x-ws.badge>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                            <span>Planned <b class="text-ink">{{ $currency }} {{ $lkr($cat['planned']) }}</b></span>
                            <span>Committed <b class="text-ink">{{ $currency }} {{ $lkr($cat['actual']) }}</b></span>
                        </div>
                        <x-ws.progress :value="$cat['bar']" class="mt-2" />
                    </div>
                @empty
                    <p class="rounded-lg bg-[#fbf3f1] px-3 py-3 text-[11px] text-muted">No budget categories yet — add them in the Budget Hub.</p>
                @endforelse
            </div>
        </x-ws.card>

        {{-- Monthly spend --}}
        <x-ws.card class="p-5">
            <x-ws.card-header icon="calendar" tone="gold" title="Monthly Spending" sub="Payments by month" />
            <div class="mt-5 flex h-[190px] items-end gap-3">
                @forelse ($months as $m)
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="text-[10px] font-semibold text-ink">{{ $m['amount'] }}</span>
                        <div class="w-full rounded-t-lg {{ $m['bar'] }}" style="height: {{ $m['height'] }}%"></div>
                        <p class="text-[10px] font-medium text-ink">{{ $m['label'] }}</p>
                        <p class="text-[9px] text-muted">{{ $m['state'] }}</p>
                    </div>
                @empty
                    <p class="self-center text-[11px] text-muted">No spending recorded yet.</p>
                @endforelse
            </div>
            @if (! empty($peak_month_label))
                <p class="mt-4 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[10.5px] leading-relaxed text-muted">
                    Most spending is in {{ $peak_month_label }}.
                </p>
            @endif
        </x-ws.card>
    </div>

    {{-- Recent expenses --}}
    <x-ws.card class="p-5 sm:p-6">
        <x-ws.card-header icon="receipt" tone="gold" title="Recent Expenses"
                          sub="The latest payments on your wedding">
            <a href="{{ $link('workspace.budget') }}" class="text-wine-dark hover:underline">View all expenses</a>
        </x-ws.card-header>

        <div class="-mx-2 mt-4 overflow-x-auto px-2">
            <table class="w-full min-w-[700px] text-left text-[12px]">
                <thead class="bg-[#fbf1ef] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                    <tr>
                        <th class="rounded-l-lg px-3 py-2.5">Expense</th>
                        <th class="px-3">Vendor</th>
                        <th class="px-3">Date</th>
                        <th class="px-3">Amount</th>
                        <th class="rounded-r-lg px-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/50">
                    @forelse ($expenses as $expense)
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $expense['name'] }}</td>
                            <td class="px-3 text-ink">{{ $expense['vendor'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $expense['date'] }}</td>
                            <td class="px-3 whitespace-nowrap font-semibold text-ink">{{ $currency }} {{ $lkr($expense['amount']) }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$expense['tone']" class="normal-case">{{ $expense['status'] }}</x-ws.badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-muted">No expenses recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-ws.card>
</div>
@endsection
