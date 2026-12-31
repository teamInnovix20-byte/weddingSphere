@extends('layouts.vendor-dashboard')

@section('title', 'Booking Requests — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Booking Requests')

@section('content')
@php
    $formattedEscrow = $escrowRevenue >= 1000000
        ? 'LKR '.number_format($escrowRevenue / 1000000, 2).'M'
        : 'LKR '.number_format($escrowRevenue);
    $pendingTotal = $bookingTabCounts['pending'] ?? 0;
    $confirmedTotal = $bookingTabCounts['confirmed'] ?? 0;
    $declinedTotal = $bookingTabCounts['declined'] ?? 0;
    $totalRequests = $bookingTabCounts['all'] ?? 0;
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-bookings-page">

    @if (session('status'))
        <div role="status" data-auto-dismiss="5000"
             class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="16" /> {{ session('status') }}
            </span>
            <button type="button" data-dismiss-banner class="rounded-lg p-1 text-success-ink/70 hover:bg-white/60 hover:text-success-ink cursor-pointer" aria-label="Dismiss notification">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->has('booking_request'))
        <div role="alert" class="flex items-center justify-between gap-3 rounded-2xl border border-[#f5c2c7] bg-[#fde3e3] px-5 py-3.5 text-[12.5px] font-semibold text-[#7a1f28]">
            <span>{{ $errors->first('booking_request') }}</span>
        </div>
    @endif

    {{-- Header Card --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[600px]">
                <x-ws.badge tone="gold" icon="calendar-check">Reservations &amp; Pipeline</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Booking Requests
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Review booking requests sent by couples for <strong>{{ $vendor->business_name }}</strong> via Explore Vendors, accept them so couples can record the 20% deposit, then confirm once the deposit is recorded to lock the date.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md" href="{{ route('vendor.messages') }}" icon="message">
                    Open Messages
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.dashboard') }}#master-availability" icon="calendar">
                    View Master Calendar
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- KPI Summary Row (Booking records only) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.stat-card label="Pending" value="{{ str_pad((string) $pendingTotal, 2, '0', STR_PAD_LEFT) }}" icon="clock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Awaiting your decision or confirmation</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Respond promptly to protect ranking</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Confirmed" value="{{ str_pad((string) $confirmedTotal, 2, '0', STR_PAD_LEFT) }}" icon="rings" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Confirmed &amp; Locked</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">Dates synced to availability calendar</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Declined" value="{{ str_pad((string) $declinedTotal, 2, '0', STR_PAD_LEFT) }}" icon="x" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Declined Requests</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Rejected or cancelled booking decisions</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Escrow Deposits" value="{{ $formattedEscrow }}" icon="lock" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Tracked Booking Deposits</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Across {{ $totalRequests }} total booking requests</p>
        </x-ws.stat-card>
    </div>

    @include('vendor.partials.booking-requests')

</div>
@endsection
