@extends('layouts.dashboard')

@section('title', 'Booking Reports - WeddingSphere')
@section('nav', 'Reports')

@section('content')
@php
    // Database-backed: data comes from ReportService via ReportsController.
    $link = fn (string $r) => \Illuminate\Support\Facades\Route::has($r) ? route($r) : '#';
    $lkr = fn ($n) => number_format((float) $n);
    $currency = $currency ?? 'LKR';
@endphp

<div class="mx-auto max-w-[1400px] space-y-5">

    <x-ws.page-header eyebrow="Reports · Booking Reports" title="Booking Reports"
        subtitle="Every vendor booking, what it costs and where its payment stands.">
        <x-ws.btn icon="download" href="{{ route('workspace.reports.export', 'bookings') }}">Download Report</x-ws.btn>
        <x-ws.btn variant="primary" icon="calendar" href="{{ $link('workspace.bookings.index') }}">Open My Bookings</x-ws.btn>
    </x-ws.page-header>

    <x-ws.report-tabs active="bookings" />

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-ws.stat-card label="Total Bookings" :value="number_format($stats['total'])" icon="calendar" iconTone="rose" sub="All ceremonies combined" />
        <x-ws.stat-card label="Confirmed" :value="number_format($stats['confirmed'])" icon="circle-check" iconTone="green" sub="Deposit paid or confirmed" subTone="green" />
        <x-ws.stat-card label="Waiting" :value="number_format($stats['waiting'])" icon="clock" iconTone="gold" sub="Vendor reply or deposit pending" subTone="gold" />
        <x-ws.stat-card label="Total Value" :prefix="$currency" :value="$lkr($stats['total_value'])" icon="tag" iconTone="gold" sub="Across active bookings" />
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
                    @forelse ($bookings as $booking)
                        <tr class="transition hover:bg-[#fff8f6]">
                            <td class="px-3 py-3 font-semibold text-ink">{{ $booking['vendor'] }}</td>
                            <td class="px-3 text-ink">{{ $booking['service'] }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $booking['date'] }}</td>
                            <td class="px-3 whitespace-nowrap font-semibold text-ink">{{ $currency }} {{ $lkr($booking['total']) }}</td>
                            <td class="px-3 whitespace-nowrap text-muted">{{ $booking['deposit_paid'] }}</td>
                            <td class="px-3 text-right"><x-ws.badge :tone="$booking['tone']" class="normal-case">{{ $booking['status'] }}</x-ws.badge></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-6 text-center text-muted">No booking requests yet. <a href="{{ $link('vendors') }}" class="font-semibold text-wine hover:underline">Browse vendors</a> to make your first booking.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </x-ws.card>

        {{-- Payment position --}}
        <div class="space-y-5">
            <x-ws.card class="p-5">
                <x-ws.card-header icon="wallet" tone="gold" title="Where Payments Stand" :sub="'Committed '.$currency.' '.$lkr($stats['committed'])" />
                <div class="mt-4 space-y-3">
                    @foreach ($payments as $payment)
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px]">
                                <span class="font-medium text-ink">{{ $payment['label'] }}</span>
                                <span class="font-semibold text-ink">{{ $currency }} {{ $lkr($payment['amount']) }}</span>
                            </div>
                            <x-ws.progress :value="$payment['percent']" :tone="$payment['tone']" class="mt-1.5" />
                            <p class="mt-1 text-[10px] text-muted">{{ $payment['percent'] }}% of committed bookings</p>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            @if (! empty($attention))
            <x-ws.card class="flex items-start gap-3 border-[#f0e3c8] bg-[#fffaf0] p-4">
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="info" :size="15" />
                </span>
                <div>
                    <p class="text-[12px] font-semibold text-ink">{{ $attention_count }} booking{{ $attention_count === 1 ? '' : 's' }} need{{ $attention_count === 1 ? 's' : '' }} attention</p>
                    <p class="mt-0.5 text-[10.5px] leading-relaxed text-muted">{{ $attention['name'] }} — {{ $attention['message'] }}</p>
                    <a href="{{ $attention['url'] }}" class="mt-2 inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine hover:underline">
                        View booking <x-ws.icon name="arrow-right" :size="11" />
                    </a>
                </div>
            </x-ws.card>
            @endif
        </div>
    </div>
</div>
@endsection
