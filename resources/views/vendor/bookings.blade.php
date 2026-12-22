@extends('layouts.vendor-dashboard')

@section('title', 'Booking Requests & Inquiries — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Booking Requests & Inquiries')

@section('content')
@php
    $formattedEscrow = $escrowRevenue >= 1000000
        ? 'LKR '.number_format($escrowRevenue / 1000000, 2).'M'
        : 'LKR '.number_format($escrowRevenue);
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

    {{-- Header Card --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[600px]">
                <x-ws.badge tone="gold" icon="calendar-check">Reservations &amp; Pipeline</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Booking Requests &amp; Inquiries
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Review incoming wedding requests for <strong>{{ $vendor->business_name }}</strong>, approve dates to lock your live availability calendar, and monitor deposit holds.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md" href="{{ route('vendor.inquiries') }}" icon="message">
                    Open Client Chat
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.dashboard') }}#master-availability" icon="calendar">
                    View Master Calendar
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- KPI Summary Row --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.stat-card label="Pending Decision" value="{{ str_pad((string) $inquiryStats['new'], 2, '0', STR_PAD_LEFT) }}" icon="clock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Awaiting Your Response</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Respond promptly to protect ranking</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Confirmed" value="{{ str_pad((string) $inquiryStats['confirmed'], 2, '0', STR_PAD_LEFT) }}" icon="rings" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Confirmed &amp; Locked</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">Dates synced to availability calendar</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Declined" value="{{ str_pad((string) $inquiryStats['declined'], 2, '0', STR_PAD_LEFT) }}" icon="x" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Declined Requests</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Archived inquiry decisions</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Escrow Deposits" value="{{ $formattedEscrow }}" icon="lock" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Tracked Booking Deposits</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Across {{ $inquiryStats['total'] }} total requests</p>
        </x-ws.stat-card>
    </div>

    {{-- Interactive Booking Requests (localStorage synced with couple booking flow) --}}
    @include('vendor.partials.booking-requests')

    {{-- Full Incoming Booking Inquiries Ledger (Database) --}}
    <x-ws.card class="p-6" aria-labelledby="incoming-inquiries-heading">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div class="flex flex-wrap items-center gap-2.5">
                <h2 id="incoming-inquiries-heading" class="font-serif text-[21px] font-bold text-ink">
                    Incoming Booking Inquiries
                </h2>
                <x-ws.badge tone="wine">{{ $inquiryStats['new'] }} Pending</x-ws.badge>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                @foreach ([
                    'all' => 'All ('.$inquiryStats['total'].')',
                    'new' => 'Pending ('.$inquiryStats['new'].')',
                    'confirmed' => 'Confirmed ('.$inquiryStats['confirmed'].')',
                    'declined' => 'Declined ('.$inquiryStats['declined'].')',
                ] as $key => $label)
                    <a href="{{ route('vendor.bookings', ['status' => $key]) }}"
                       class="rounded-full px-3 py-1.5 transition {{ $statusFilter === $key ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-muted hover:bg-chip hover:text-wine' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        @if ($inquiries->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-10 text-center">
                <p class="text-[13.5px] font-semibold text-ink">No booking inquiries in this view</p>
                <p class="mt-1 text-[12px] text-muted">
                    When couples submit a booking inquiry on your public storefront, their request will appear here for confirmation.
                </p>
            </div>
        @else
            <div class="mt-5 space-y-3.5">
                @foreach ($inquiries as $inquiry)
                    @php
                        $badge = match ($inquiry->status) {
                            'confirmed' => ['label' => 'Confirmed & Date Locked', 'tone' => 'green'],
                            'declined' => ['label' => 'Declined', 'tone' => 'red'],
                            default => ['label' => 'New Inquiry', 'tone' => 'gold'],
                        };
                        $coupleParts = preg_split('/\s+/', trim((string) $inquiry->couple_name)) ?: [];
                        $filteredParts = array_values(array_filter($coupleParts, fn ($w) => $w !== '&' && $w !== ''));
                        $coupleInitials = count($filteredParts) >= 2
                            ? strtoupper(mb_substr($filteredParts[0], 0, 1).mb_substr($filteredParts[1], 0, 1))
                            : strtoupper(mb_substr((string) $inquiry->couple_name, 0, 2));
                    @endphp
                    <article class="rounded-xl border border-line/80 bg-[#fffdfb] p-4 transition hover:border-wine/30">
                        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-chip text-[12px] font-bold text-wine-dark">
                                    {{ $coupleInitials ?: 'WS' }}
                                </span>
                                <div class="min-w-0 flex-1 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="text-[14.5px] font-bold text-ink">{{ $inquiry->couple_name }}</h3>
                                        <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] font-bold text-wine-dark">
                                            {{ $inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->id }}
                                        </span>
                                        <x-ws.badge :tone="$badge['tone']">{{ $badge['label'] }}</x-ws.badge>
                                        @if ($ownedVendorsCount > 1 && $inquiry->vendor)
                                            <a href="{{ route('vendors.show', $inquiry->vendor) }}"
                                               class="text-[11px] font-semibold text-wine underline-offset-2 hover:underline">
                                                {{ $inquiry->vendor->business_name }}
                                            </a>
                                        @endif
                                    </div>

                                    <p class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-muted">
                                        <span>{{ $inquiry->email }}</span>
                                        <span>&bull; {{ $inquiry->phone }}</span>
                                        @if ($inquiry->wedding_date)
                                            <span class="font-semibold text-ink">&bull; {{ $inquiry->wedding_date->format('D, M d, Y') }}</span>
                                        @endif
                                        @if ($inquiry->event_venue)
                                            <span>&bull; {{ $inquiry->event_venue }}</span>
                                        @endif
                                    </p>

                                    <p class="rounded-lg bg-[#fbf8f6] px-3 py-2 text-[11.5px] leading-relaxed text-[#4a3a3f]">
                                        &ldquo;{{ $inquiry->message }}&rdquo;
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 flex-col justify-between gap-2.5 border-t border-line/60 pt-3 lg:w-[235px] lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                                <div>
                                    @if ($inquiry->package_price !== null)
                                        <p class="font-serif text-[17px] font-bold text-wine-dark">
                                            LKR {{ number_format((float) $inquiry->package_price) }}
                                        </p>
                                        <p class="text-[10.5px] text-muted">
                                            Advance / Deposit: LKR {{ number_format((float) $inquiry->deposit_amount) }}
                                        </p>
                                    @endif
                                    <span class="mt-1 inline-block rounded-full bg-bg-soft px-2 py-0.5 text-[10px] font-semibold text-ink">
                                        {{ $inquiry->package_name ?: ($inquiry->package_tier ? $inquiry->package_tier.' Package' : 'Signature Package') }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($inquiry->status !== 'confirmed')
                                        <form method="POST" action="{{ route('vendor.inquiries.update', $inquiry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="confirmed">
                                            <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg bg-wine-dark px-3 text-[11px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                                                <x-ws.icon name="check" :size="12" /> Confirm &amp; Lock Date
                                            </button>
                                        </form>
                                    @endif

                                    @if ($inquiry->status !== 'declined')
                                        <form method="POST" action="{{ route('vendor.inquiries.update', $inquiry) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="declined">
                                            <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg border border-line bg-white px-3 text-[11px] font-semibold text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f] cursor-pointer">
                                                Decline
                                            </button>
                                        </form>
                                    @endif

                                    <a href="{{ route('vendor.inquiries', ['inquiry' => $inquiry->id]) }}"
                                       class="inline-flex h-8 items-center gap-1 rounded-lg bg-chip px-2.5 text-[11px] font-semibold text-wine-dark transition hover:bg-wine hover:text-white">
                                        Message
                                    </a>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-ws.card>
</div>
@endsection
