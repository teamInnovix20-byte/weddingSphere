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

<<<<<<< HEAD
    {{-- KPI Summary Row (Booking records only) --}}
=======
    {{-- Selected Inquiry Dossier (opened via ?inquiry=ID) --}}
    @if ($selectedInquiry)
        @php
            $selBadge = match ($selectedInquiry->status) {
                'confirmed' => ['label' => 'Confirmed & Date Locked', 'tone' => 'green'],
                'declined' => ['label' => 'Declined', 'tone' => 'red'],
                default => ['label' => 'Pending Decision', 'tone' => 'gold'],
            };
        @endphp
        <x-ws.card class="p-6" id="inquiry-detail" aria-labelledby="selected-inquiry-heading">
            <div class="flex flex-col justify-between gap-4 border-b border-line/70 pb-5 sm:flex-row sm:items-start">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 id="selected-inquiry-heading" class="font-serif text-[23px] font-bold text-ink">{{ $selectedInquiry->couple_name }}</h2>
                        <span class="rounded bg-chip px-2.5 py-0.5 font-mono text-[10.5px] font-bold text-wine-dark">
                            {{ $selectedInquiry->reference_code ?: 'WS-INQ-#'.$selectedInquiry->id }}
                        </span>
                        <x-ws.badge :tone="$selBadge['tone']">{{ $selBadge['label'] }}</x-ws.badge>
                    </div>
                    <p class="mt-1 text-[12px] text-muted">
                        Received {{ $selectedInquiry->created_at?->diffForHumans() ?? 'recently' }}
                        @if ($ownedVendorsCount > 1 && $selectedInquiry->vendor)
                            &bull; Storefront: <strong class="text-ink">{{ $selectedInquiry->vendor->business_name }}</strong>
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($selectedInquiry->status !== 'confirmed')
                        <form method="POST" action="{{ route('vendor.inquiries.update', $selectedInquiry) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="confirmed">
                            <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[12px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                                <x-ws.icon name="check" :size="13" /> Confirm &amp; Lock Date
                            </button>
                        </form>
                    @endif

                    @if ($selectedInquiry->status !== 'declined')
                        <form method="POST" action="{{ route('vendor.inquiries.update', $selectedInquiry) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="declined">
                            <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f] cursor-pointer">
                                Decline
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('vendor.bookings', $statusFilter !== 'all' ? ['status' => $statusFilter] : []) }}"
                       class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark">
                        Close
                    </a>
                </div>
            </div>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-line/70 bg-bg-soft/70 p-3.5">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Wedding Date</span>
                    <strong class="mt-1 block text-[13px] font-semibold text-ink">
                        {{ $selectedInquiry->wedding_date ? $selectedInquiry->wedding_date->format('D, M d, Y') : 'Flexible / TBD' }}
                    </strong>
                </div>
                <div class="rounded-xl border border-line/70 bg-bg-soft/70 p-3.5">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Event Venue</span>
                    <strong class="mt-1 block truncate text-[13px] font-semibold text-ink">
                        {{ $selectedInquiry->event_venue ?: 'Not specified yet' }}
                    </strong>
                </div>
                <div class="rounded-xl border border-line/70 bg-bg-soft/70 p-3.5">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Selected Package</span>
                    <strong class="mt-1 block truncate text-[13px] font-semibold text-ink">
                        {{ $selectedInquiry->package_name ?: ($selectedInquiry->package_tier ? $selectedInquiry->package_tier.' Package' : 'Custom Quote') }}
                    </strong>
                </div>
                <div class="rounded-xl border border-line/70 bg-bg-soft/70 p-3.5">
                    <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Quoted Package Value</span>
                    <strong class="mt-1 block text-[13px] font-bold text-wine-dark">
                        {{ $selectedInquiry->package_price !== null ? 'LKR '.number_format((float) $selectedInquiry->package_price) : 'Custom' }}
                    </strong>
                </div>
            </div>

            <div class="mt-6 space-y-3">
                <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Client Message</span>
                <div class="rounded-2xl rounded-tl-xs border border-line/80 bg-[#fffdfb] p-4 shadow-2xs">
                    @if (filled($selectedInquiry->message))
                        <p class="text-[13px] leading-relaxed text-ink whitespace-pre-line break-words">{{ $selectedInquiry->message }}</p>
                    @else
                        <p class="text-[13px] italic leading-relaxed text-muted">No special nuptial details provided.</p>
                    @endif
                    <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-line/60 pt-2.5 text-[11px] text-muted">
                        <span>Email: <strong class="text-ink">{{ $selectedInquiry->email }}</strong></span>
                        <span>&bull; Phone / WhatsApp: <strong class="text-ink">{{ $selectedInquiry->phone }}</strong></span>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-line/70 bg-bg-soft/75 p-4">
                <div>
                    <p class="text-[12.5px] font-semibold text-ink">Respond directly to {{ $selectedInquiry->couple_name }}</p>
                    <p class="text-[11px] text-muted">Send a tailored quote follow-up, schedule a consultation call, or confirm ceremony logistics.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($selectedInquiry->user_id)
                        <a href="{{ route('vendor.messages', ['couple' => $selectedInquiry->user_id, 'inquiry' => $selectedInquiry->id]) }}"
                           data-chat-open-couple="{{ $selectedInquiry->user_id }}"
                           data-chat-open-inquiry="{{ $selectedInquiry->id }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine px-3.5 text-[12px] font-semibold text-white transition hover:bg-wine-hover">
                            <x-ws.icon name="message" :size="14" /> Message couple
                        </a>
                    @endif
                    <a href="mailto:{{ $selectedInquiry->email }}?subject={{ rawurlencode('WeddingSphere Inquiry '.($selectedInquiry->reference_code ?: 'WS-INQ-#'.$selectedInquiry->id).' — '.$vendor->business_name) }}"
                       class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[12px] font-semibold text-white transition hover:bg-wine">
                        <x-ws.icon name="mail" :size="14" /> Email Couple
                    </a>
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $selectedInquiry->phone) }}"
                       class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine-dark">
                        <x-ws.icon name="phone" :size="14" /> Call Client
                    </a>
                </div>
            </div>
        </x-ws.card>
    @endif

    {{-- KPI Summary Row --}}
>>>>>>> main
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

<<<<<<< HEAD
=======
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
                    When couples submit a request on your public storefront, it appears here for confirmation. Signed-in couple bookings also appear in Booking Requests above.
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

                                    @if (filled($inquiry->message))
                                        <p class="rounded-lg bg-[#fbf8f6] px-3 py-2 text-[11.5px] leading-relaxed text-[#4a3a3f] whitespace-pre-line break-words line-clamp-4">
                                            &ldquo;{{ $inquiry->message }}&rdquo;
                                        </p>
                                    @else
                                        <p class="rounded-lg bg-[#fbf8f6] px-3 py-2 text-[11.5px] italic leading-relaxed text-muted">
                                            No special nuptial details provided.
                                        </p>
                                    @endif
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

                                    <a href="{{ route('vendor.bookings', array_filter(['inquiry' => $inquiry->id, 'status' => $statusFilter !== 'all' ? $statusFilter : null])) }}#inquiry-detail"
                                       class="inline-flex h-8 items-center gap-1 rounded-lg border border-line bg-white px-2.5 text-[11px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark">
                                        Details
                                    </a>

                                    @if ($inquiry->user_id)
                                        <a href="{{ route('vendor.messages', ['couple' => $inquiry->user_id, 'inquiry' => $inquiry->id]) }}"
                                           data-chat-open-couple="{{ $inquiry->user_id }}"
                                           data-chat-open-inquiry="{{ $inquiry->id }}"
                                           class="inline-flex h-8 items-center gap-1 rounded-lg bg-chip px-2.5 text-[11px] font-semibold text-wine-dark transition hover:bg-wine hover:text-white">
                                            <x-ws.icon name="message" :size="12" /> Message couple
                                        </a>
                                    @else
                                        <a href="mailto:{{ $inquiry->email }}?subject={{ rawurlencode('WeddingSphere Inquiry '.($inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->id)) }}"
                                           class="inline-flex h-8 items-center gap-1 rounded-lg bg-chip px-2.5 text-[11px] font-semibold text-wine-dark transition hover:bg-wine hover:text-white">
                                            <x-ws.icon name="mail" :size="12" /> Email
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-ws.card>
>>>>>>> main
</div>
@endsection
