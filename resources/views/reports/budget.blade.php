@extends('layouts.dashboard')

@section('title', 'Budget & Expense Analytics - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format($n);

    $categories = [
        ['name' => 'Venue, Ballroom & High Tea',      'planned' => 1575000, 'actual' => 1575000, 'bar' => 100, 'note' => 'On budget'],
        ['name' => 'Photography & Film',             'planned' => 630000,  'actual' => 630000,  'bar' => 100, 'note' => 'On budget'],
        ['name' => 'Attire, Osariya & Groom Suite',  'planned' => 525000,  'actual' => 490000,  'bar' => 93,  'note' => 'LKR 35,000 under'],
        ['name' => 'Floral, Poruwa & Décor',         'planned' => 490000,  'actual' => 420000,  'bar' => 86,  'note' => 'LKR 70,000 under'],
        ['name' => 'Music & Traditional Performers', 'planned' => 280000,  'actual' => 240000,  'bar' => 86,  'note' => 'LKR 40,000 under'],
    ];

    $months = [
        ['Oct', 'LKR 1.31M', 'h-[78%]', 'bg-wine', 'Paid'],
        ['Nov', 'LKR 0.15M', 'h-[24%]', 'bg-[#e8c27a]', 'In escrow'],
        ['Dec', 'LKR 1.16M', 'h-[64%]', 'bg-[#c9a24a]', 'Due'],
        ['Jan', 'LKR 0.74M', 'h-[42%]', 'bg-[#e7d7d3]', 'Planned'],
    ];

    $expenses = [
        ['Heritance advance booking', 'Heritance Tea Factory', 'Oct 02, 2025', 750000, 'Paid', 'green'],
        ['Photography advance', 'Golden Moments', 'Oct 08, 2025', 315000, 'Paid', 'green'],
        ['Floral & Poruwa advance', 'Mayura Floral', 'Oct 24, 2025', 85000, 'Paid', 'green'],
        ['Attire deposit', 'Studio Purna', 'Oct 28, 2025', 160000, 'Paid', 'green'],
        ['Post-production hold', 'Golden Moments', 'Nov 20, 2025', 148000, 'In escrow', 'gold'],
        ['Venue final balance', 'Heritance Tea Factory', 'Dec 18, 2025', 825000, 'Due', 'gold'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Budget & Expense Analytics" title="Budget & Expense Analytics"
        subtitle="See where your money is going, category by category and month by month.">
        <x-ws.btn icon="download" onclick="showToast('Preparing your spending report…', 'info')">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="wallet" href="{{ $link('workspace.budget') }}">Open Budget Hub</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="budget" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Total Budget" prefix="LKR" value="3,500,000" icon="banknote" iconTone="gold" sub="Approved spending limit" />
        <x-ws.stat-card label="Committed" prefix="LKR" value="3,355,000" icon="tag" iconTone="rose" sub="96% of the budget" :progress="96" />
        <x-ws.stat-card label="Paid Out" prefix="LKR" value="1,310,000" icon="circle-check" iconTone="green" sub="37% released" :progress="37" progressTone="green" />
        <x-ws.stat-card label="Still Free" prefix="LKR" value="145,000" icon="wallet" iconTone="green" sub="4.1% under budget" subTone="green" />
    </div>

    <div class="grid items-start gap-5 xl:grid-cols-[1fr_360px]">

        {{-- Categories --}}
        <x-ws.card class="p-5 sm:p-6">
            <x-ws.card-header icon="trending-up" tone="rose" title="Spending by Category"
                              sub="Planned amount next to what is actually committed">
                <x-ws.badge tone="gray" class="normal-case">5 categories</x-ws.badge>
            </x-ws.card-header>

            <div class="mt-4 space-y-3">
                @foreach ($categories as $cat)
                    <div class="rounded-lg border border-line/60 bg-[#fff9f8] p-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <p class="text-[12.5px] font-semibold text-ink">{{ $cat['name'] }}</p>
                            <x-ws.badge :tone="$cat['note'] === 'On budget' ? 'gray' : 'green'" class="normal-case">{{ $cat['note'] }}</x-ws.badge>
                        </div>
                        <div class="mt-1.5 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                            <span>Planned <b class="text-ink">LKR {{ $lkr($cat['planned']) }}</b></span>
                            <span>Committed <b class="text-ink">LKR {{ $lkr($cat['actual']) }}</b></span>
                        </div>
                        <x-ws.progress :value="$cat['bar']" class="mt-2" />
                    </div>
                @endforeach
            </div>
        </x-ws.card>

        {{-- Monthly spend --}}
        <x-ws.card class="p-5">
            <x-ws.card-header icon="calendar" tone="gold" title="Monthly Spending" sub="Payments by month" />
            <div class="mt-5 flex h-[190px] items-end gap-3">
                @foreach ($months as [$label, $amount, $height, $bar, $state])
                    <div class="flex h-full flex-1 flex-col items-center justify-end gap-1.5">
                        <span class="text-[10px] font-semibold text-ink">{{ $amount }}</span>
                        <div class="w-full rounded-t-lg {{ $bar }} {{ $height }}"></div>
                        <p class="text-[10px] font-medium text-ink">{{ $label }}</p>
                        <p class="text-[9px] text-muted">{{ $state }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-4 rounded-lg bg-[#fbf3f1] px-3 py-2 text-[10.5px] leading-relaxed text-muted">
                Most payments are released in October and December, close to the ceremony dates.
            </p>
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
                    @foreach ($expenses as [$name, $vendor, $date, $amount, $status, $tone])
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $name }}</td>
                            <td class="px-3 text-ink">{{ $vendor }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $date }}</td>
                            <td class="px-3 whitespace-nowrap font-semibold text-ink">LKR {{ $lkr($amount) }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$tone" class="normal-case">{{ $status }}</x-ws.badge></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ws.card>
</div>
@endsection
