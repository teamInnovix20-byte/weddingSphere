@extends('layouts.admin')

@section('title', $booking->reference_code.' - Bookings Oversight - WeddingSphere Admin')

@section('content')
@php
    $statusStyles = [
        'pending_approval' => 'bg-gold-bg text-gold-ink',
        'accepted' => 'bg-chip text-wine-dark',
        'deposit_paid' => 'bg-[#e4efe6] text-[#2f7544]',
        'confirmed' => 'bg-[#dceee2] text-[#1f5a2c]',
        'rejected' => 'bg-[#fde3e3] text-[#9c2b2e]',
        'cancelled' => 'bg-[#efeae8] text-muted',
    ];
    $statusCls = $statusStyles[$booking->status] ?? 'bg-chip text-muted';
    $isFlagged = $oversight?->is_flagged === true;
    $addons = is_array($booking->addons) ? $booking->addons : [];
    $payment = $booking->depositPayment;

    $coupleProfileUrl = ($booking->user !== null && $booking->user->role === 'couple')
        ? route('admin.couples.show', $booking->user->id)
        : null;
    $vendorProfileUrl = ($booking->vendor?->user !== null && $booking->vendor->user->role === 'vendor')
        ? route('admin.vendors.show', $booking->vendor->user->id)
        : null;

    $openFlagError = $errors->has('flag_category') || $errors->has('flag_reason');
    $openResolveError = $errors->has('resolution_note') || $errors->has('flag');
    $openCancelError = $errors->has('reason') || $errors->has('cancellation');
@endphp

<div>
    {{-- ============ Header Card ============ --}}
    <section class="rounded-xl border border-line/70 bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
        <nav aria-label="Breadcrumb" class="flex min-w-0 flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
            <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <a href="{{ route('admin.bookings') }}" class="transition hover:text-wine">Bookings Oversight</a>
            <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
            <strong class="font-mono font-semibold text-wine-dark">{{ $booking->reference_code }}</strong>
        </nav>

        <div class="mt-3 flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-mono text-[22px] font-bold leading-tight text-wine-dark sm:text-[25px]">{{ $booking->reference_code }}</h1>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold {{ $statusCls }}">
                        {{ $booking->statusLabel() }}
                    </span>
                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold {{ $payment ? 'bg-[#e4efe6] text-[#2f7544]' : 'bg-chip text-muted' }}">
                        {{ $booking->paymentStatusLabel() }}
                    </span>
                    @if ($isFlagged)
                        <span class="inline-flex items-center gap-1 rounded-full bg-[#fde3e3] px-2.5 py-1 text-[10px] font-bold text-[#9c2b2e]">
                            <x-admin.icon name="triangle-alert" :size="11" /> Flagged: {{ $oversight->flagCategoryLabel() }}
                        </span>
                    @endif
                </div>
                <p class="mt-1 text-[11.5px] text-muted">
                    {{ $booking->event_name }} &middot; {{ $booking->event_date?->format('M j, Y') ?? 'Date TBD' }}
                    @if ($booking->event_time) &middot; {{ $booking->event_time }} @endif
                    &middot; Logged {{ $booking->created_at?->format('M j, Y g:i A') ?? '—' }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 xl:shrink-0">
                <a href="{{ route('admin.bookings') }}"
                   class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="chevron-left" :size="14" class="text-muted" /> Back to Queue
                </a>
                @if ($payment)
                    <a href="{{ route('admin.bookings.invoice', $booking) }}"
                       target="_blank" rel="noopener"
                       class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                        <x-admin.icon name="receipt" :size="14" class="text-muted" /> Print Invoice
                    </a>
                @endif
                @if ($isFlagged)
                    <button type="button" data-open-dialog="resolveFlagDialog"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#e4efe6] px-3.5 text-[11.5px] font-semibold text-[#1f5a2c] transition hover:bg-[#d3e7d7]">
                        <x-admin.icon name="circle-check" :size="14" /> Resolve Flag
                    </button>
                @else
                    <button type="button" data-open-dialog="flagBookingDialog"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#fde3e3] px-3.5 text-[11.5px] font-semibold text-[#9c2b2e] transition hover:bg-[#f9cbcb]">
                        <x-admin.icon name="shield-alert" :size="14" /> Flag Booking
                    </button>
                @endif
                @if ($canCancel)
                    <button type="button" data-open-dialog="cancelBookingDialog"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                        <x-admin.icon name="x" :size="14" /> Cancel Unpaid
                    </button>
                @endif
            </div>
        </div>
    </section>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============ Main 2-column layout ============ --}}
    <div class="mt-5 grid items-start gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)] xl:gap-5">

        {{-- Left Column: Core Dossier --}}
        <div class="min-w-0 space-y-4">

            {{-- Active Flag Banner --}}
            @if ($isFlagged && $oversight)
                <section class="rounded-xl border border-[#f2c6c9] bg-[#fff5f5] p-4 shadow-[0_1px_3px_rgba(92,19,46,.04)]" aria-label="Active oversight flag">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-[.08em] text-[#9c2b2e]">
                                <x-admin.icon name="triangle-alert" :size="13" /> Active Oversight Flag &middot; {{ $oversight->flagCategoryLabel() }}
                            </p>
                            <p class="mt-1.5 text-[12px] leading-relaxed text-ink">{{ $oversight->flag_reason }}</p>
                            <p class="mt-1 text-[10.5px] text-muted">
                                Raised by <strong class="font-semibold text-ink">{{ $oversight->flaggedBy?->name ?? 'Administrator' }}</strong>
                                on {{ $oversight->flagged_at?->format('M j, Y g:i A') ?? '—' }} &middot;
                                Booking status remains <strong class="font-semibold text-ink">{{ $booking->statusLabel() }}</strong>.
                            </p>
                        </div>
                        <button type="button" data-open-dialog="resolveFlagDialog"
                                class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-lg bg-[#1f5a2c] px-3 text-[11px] font-semibold text-white transition hover:bg-[#174621]">
                            Resolve Flag
                        </button>
                    </div>
                </section>
            @endif

            {{-- Couple & Event Details --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Couple &amp; Event Details</h2>
                    @if ($coupleProfileUrl)
                        <a href="{{ $coupleProfileUrl }}"
                           class="inline-flex items-center gap-1 text-[11px] font-semibold text-wine hover:underline">
                            View Couple Profile <x-admin.icon name="arrow-up-right" :size="12" />
                        </a>
                    @endif
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3.5 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Customer / Couple</dt>
                        <dd class="mt-0.5 text-[12px] font-semibold text-ink">{{ $booking->customer_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Account Email</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->customer_email }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Contact Phone</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->customer_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Linked Wedding</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->wedding?->title ?? 'Not linked' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Event Name</dt>
                        <dd class="mt-0.5 text-[12px] font-medium text-ink">{{ $booking->event_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Event Date &amp; Time</dt>
                        <dd class="mt-0.5 text-[12px] font-medium text-ink">
                            {{ $booking->event_date?->format('F j, Y') ?? 'TBD' }}
                            @if ($booking->event_time) &middot; {{ $booking->event_time }} @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Venue</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->venue_name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Guest Count</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->guest_count ? number_format($booking->guest_count).' guests' : 'Not specified' }}</dd>
                    </div>
                    @if (filled($booking->notes))
                        <div class="sm:col-span-2">
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Couple Request Notes</dt>
                            <dd class="mt-1 rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink ring-1 ring-line/60">{{ $booking->notes }}</dd>
                        </div>
                    @endif
                    @if (filled($booking->rejection_reason))
                        <div class="sm:col-span-2">
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-[#9c2b2e]">Vendor Rejection Reason</dt>
                            <dd class="mt-1 rounded-lg bg-[#fff5f5] px-3 py-2 text-[11.5px] leading-relaxed text-[#9c2b2e] ring-1 ring-[#f2c6c9]">{{ $booking->rejection_reason }}</dd>
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Vendor, Package & Financial Breakdown --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Vendor Snapshot &amp; Financial Breakdown</h2>
                    @if ($vendorProfileUrl)
                        <a href="{{ $vendorProfileUrl }}"
                           class="inline-flex items-center gap-1 text-[11px] font-semibold text-wine hover:underline">
                            View Vendor Profile <x-admin.icon name="arrow-up-right" :size="12" />
                        </a>
                    @endif
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Vendor Business (Snapshot)</dt>
                        <dd class="mt-0.5 text-[12px] font-semibold text-ink">{{ $booking->vendor_name_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Category (Snapshot)</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $booking->vendor_category_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Vendor District</dt>
                        <dd class="mt-0.5 text-[12px] text-ink">{{ $districtLabel ?? 'Not specified' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Calendar Lock Status</dt>
                        <dd class="mt-0.5">
                            @if ($calendarLock)
                                <span class="inline-flex items-center gap-1 rounded bg-[#e4efe6] px-2 py-0.5 text-[10px] font-semibold text-[#2f7544]">
                                    <x-admin.icon name="lock" :size="11" /> Date Locked ({{ $calendarLock->reason ?: 'Blocked on vendor calendar' }})
                                </span>
                            @else
                                <span class="inline-flex items-center rounded bg-chip px-2 py-0.5 text-[10px] font-medium text-muted">
                                    Not locked on vendor calendar
                                </span>
                            @endif
                        </dd>
                    </div>
                </dl>

                <div class="mt-4 overflow-hidden rounded-lg border border-line/70">
                    <table class="w-full border-collapse text-[12px]">
                        <thead class="bg-[#faf6f3] text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">
                            <tr>
                                <th class="px-3.5 py-2 text-left">Line Item (Server-Computed Snapshot)</th>
                                <th class="px-3.5 py-2 text-right">Amount ({{ $booking->currency ?: 'LKR' }})</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/60">
                            <tr>
                                <td class="px-3.5 py-2.5">
                                    <strong class="font-semibold text-ink">{{ $booking->package_name_snapshot }}</strong>
                                    @if ($booking->package)
                                        <span class="block text-[10px] text-muted">Linked package ID #{{ $booking->package->id }}</span>
                                    @endif
                                </td>
                                <td class="px-3.5 py-2.5 text-right font-mono text-ink">{{ number_format((float) $booking->package_price_snapshot, 2) }}</td>
                            </tr>
                            @foreach ($addons as $addon)
                                <tr>
                                    <td class="px-3.5 py-2 text-muted">Add-on: {{ $addon['name'] ?? ($addon['key'] ?? 'Add-on') }}</td>
                                    <td class="px-3.5 py-2 text-right font-mono text-ink">{{ number_format((float) ($addon['price'] ?? 0), 2) }}</td>
                                </tr>
                            @endforeach
                            <tr class="bg-field">
                                <td class="px-3.5 py-2.5 text-right font-semibold text-ink">Total Booking Amount</td>
                                <td class="px-3.5 py-2.5 text-right font-mono font-bold text-wine-dark">{{ number_format((float) $booking->total_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-3.5 py-2 text-right text-[#2f7544]">
                                    <strong>20% Reservation Deposit</strong>
                                    <span class="text-[10px] text-muted">({{ $payment ? 'Recorded' : 'Not paid yet' }})</span>
                                </td>
                                <td class="px-3.5 py-2 text-right font-mono font-semibold text-[#2f7544]">{{ number_format((float) $booking->deposit_amount, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="px-3.5 py-2 text-right text-muted">Remaining Balance (80%)</td>
                                <td class="px-3.5 py-2 text-right font-mono font-semibold text-ink">{{ number_format((float) $booking->balance_amount, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Deposit Payment Record --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Deposit Payment Record</h2>
                    @if ($payment)
                        <a href="{{ route('admin.bookings.invoice', $booking) }}"
                           target="_blank" rel="noopener"
                           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                            <x-admin.icon name="receipt" :size="13" class="text-muted" /> Printable Invoice
                        </a>
                    @endif
                </div>

                @if ($payment)
                    <dl class="mt-4 grid gap-x-6 gap-y-3 sm:grid-cols-2">
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Invoice Number</dt>
                            <dd class="mt-0.5 font-mono text-[12px] font-semibold text-wine-dark">{{ $payment->invoice_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Transaction Reference</dt>
                            <dd class="mt-0.5 font-mono text-[12px] text-ink">{{ $payment->transaction_reference }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Payment Method</dt>
                            <dd class="mt-0.5 text-[12px] text-ink">{{ $payment->methodLabel() }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Recorded Status</dt>
                            <dd class="mt-0.5">
                                <span class="inline-flex items-center rounded-full bg-gold-bg px-2.5 py-0.5 text-[10px] font-bold text-gold-ink">
                                    {{ $payment->statusLabel() }}
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Payer Name &amp; Contact</dt>
                            <dd class="mt-0.5 text-[12px] text-ink">{{ $payment->payer_name }} &middot; {{ $payment->payer_email }} &middot; {{ $payment->payer_phone }}</dd>
                        </div>
                        <div>
                            <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Recorded Timestamp</dt>
                            <dd class="mt-0.5 text-[12px] text-ink">{{ $payment->paid_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        </div>
                        @if (filled($payment->payer_reference))
                            <div class="sm:col-span-2">
                                <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Payer Reference</dt>
                                <dd class="mt-0.5 font-mono text-[11.5px] text-ink">{{ $payment->payer_reference }}</dd>
                            </div>
                        @endif
                    </dl>
                    <p class="mt-3 rounded-lg bg-gold-bg/60 px-3 py-2 text-[11px] leading-relaxed text-gold-ink">
                        <strong>Core workflow record:</strong> Live payment gateway integration is not active. This entry confirms the local deposit record without charging a bank card or account.
                    </p>
                @else
                    <div class="mt-3 rounded-lg bg-field px-4 py-6 text-center text-[12px] text-muted">
                        No deposit payment has been recorded for this booking yet.
                    </div>
                @endif
            </section>

            {{-- Chronological Booking Status History --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Booking Status History</h2>
                <p class="mt-0.5 text-[11px] text-muted">Authoritative workflow timeline shared across couple, vendor, and Admin actions.</p>

                @if ($booking->statusHistories->isEmpty())
                    <p class="mt-4 rounded-lg bg-field px-4 py-5 text-center text-[11.5px] text-muted">No status history entries recorded.</p>
                @else
                    <ol class="mt-4 space-y-3 border-l-2 border-chip pl-4">
                        @foreach ($booking->statusHistories as $entry)
                            <li class="relative">
                                <span class="absolute -left-[21px] top-1.5 size-2.5 rounded-full bg-wine"></span>
                                <div class="flex flex-wrap items-center gap-2 text-[11px]">
                                    <span class="rounded bg-chip px-1.5 py-0.5 text-[9.5px] font-bold uppercase text-wine-dark">{{ $entry->actor_role }}</span>
                                    <strong class="font-semibold text-ink">{{ $entry->actor?->name ?? 'System' }}</strong>
                                    <span class="text-muted">
                                        @if ($entry->from_status)
                                            {{ str_replace('_', ' ', $entry->from_status) }} &rarr;
                                        @endif
                                        <span class="font-semibold text-wine-dark">{{ str_replace('_', ' ', $entry->to_status) }}</span>
                                    </span>
                                    <span class="text-[10px] text-muted-2">&middot; {{ $entry->created_at?->format('M j, Y g:i A') ?? '—' }}</span>
                                </div>
                                @if (filled($entry->note))
                                    <p class="mt-1 text-[11.5px] leading-relaxed text-muted">{{ $entry->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Right Column: Private Admin Oversight --}}
        <div class="min-w-0 space-y-4">

            {{-- Oversight Actions Card --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Administrative Oversight</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-muted">
                    Oversight actions never fake vendor approvals, confirmations, payments, or refunds.
                </p>

                <div class="mt-3 space-y-2">
                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Flag Status</p>
                        @if ($isFlagged && $oversight)
                            <p class="mt-1 text-[12px] font-semibold text-[#9c2b2e]">Active &middot; {{ $oversight->flagCategoryLabel() }}</p>
                            <button type="button" data-open-dialog="resolveFlagDialog"
                                    class="mt-2 inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg bg-[#1f5a2c] px-3 text-[11px] font-semibold text-white transition hover:bg-[#174621]">
                                <x-admin.icon name="circle-check" :size="13" /> Resolve Active Flag
                            </button>
                        @else
                            <p class="mt-1 text-[12px] font-semibold text-ink">No active oversight flag</p>
                            @if ($oversight?->resolved_at)
                                <p class="mt-0.5 text-[10.5px] text-muted">
                                    Last resolved {{ $oversight->resolved_at->format('M j, Y g:i A') }}
                                    by {{ $oversight->resolvedBy?->name ?? 'Admin' }}
                                </p>
                            @endif
                            <button type="button" data-open-dialog="flagBookingDialog"
                                    class="mt-2 inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg bg-[#fde3e3] px-3 text-[11px] font-semibold text-[#9c2b2e] transition hover:bg-[#f9cbcb]">
                                <x-admin.icon name="shield-alert" :size="13" /> Raise Oversight Flag
                            </button>
                        @endif
                    </div>

                    <div class="rounded-lg bg-field p-3 ring-1 ring-line/60">
                        <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Unpaid Booking Cancellation</p>
                        @if ($canCancel)
                            <p class="mt-1 text-[11px] leading-relaxed text-muted">
                                Eligible because this booking is unpaid and still in <strong class="font-semibold text-ink">{{ $booking->statusLabel() }}</strong>.
                            </p>
                            <button type="button" data-open-dialog="cancelBookingDialog"
                                    class="mt-2 inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-3 text-[11px] font-semibold text-white transition hover:bg-wine">
                                <x-admin.icon name="x" :size="13" /> Cancel Unpaid Booking
                            </button>
                        @else
                            <p class="mt-1 text-[11px] leading-relaxed text-muted">
                                Not eligible. Only unpaid bookings in Pending Approval or Accepted status can be cancelled by an Administrator.
                            </p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Private Internal Oversight Notes --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Private Oversight Notes</h2>
                    <span class="inline-flex items-center gap-1 rounded-full bg-chip px-2 py-0.5 text-[9px] font-bold uppercase tracking-[.06em] text-wine-dark">
                        <x-admin.icon name="lock" :size="10" /> Admin Only
                    </span>
                </div>
                <p class="mt-1 text-[10.5px] leading-relaxed text-muted">
                    Notes and flag history are stored privately for Administrators and never exposed to couples, vendors, notifications, or booking history.
                </p>

                <form method="POST" action="{{ route('admin.bookings.notes.store', $booking) }}" class="mt-3 space-y-2">
                    @csrf
                    <textarea name="body" rows="3" required minlength="3" maxlength="2000"
                              placeholder="Add a private internal oversight note..."
                              class="w-full rounded-lg border border-line bg-field p-2.5 text-[11.5px] text-ink outline-none transition focus:border-wine/50 focus:bg-white focus:ring-[3px] focus:ring-wine/10">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="text-[10.5px] font-medium text-[#b3303f]">{{ $message }}</p>
                    @enderror
                    <button type="submit"
                            class="inline-flex h-8 w-full items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-3 text-[11px] font-semibold text-white transition hover:bg-wine">
                        <x-admin.icon name="plus" :size="12" /> Save Internal Note
                    </button>
                </form>

                <div class="mt-4 space-y-2.5">
                    @forelse ($oversightNotes as $note)
                        @php
                            $noteTone = match ($note->type) {
                                'flag_raised' => 'border-[#f2c6c9] bg-[#fff5f5]',
                                'flag_resolved' => 'border-[#cfe3d4] bg-[#f4fbf6]',
                                'cancelled' => 'border-[#eedbb4] bg-[#fffaf0]',
                                default => 'border-line/70 bg-field',
                            };
                        @endphp
                        <article class="rounded-lg border p-3 {{ $noteTone }}">
                            <div class="flex flex-wrap items-center justify-between gap-1 text-[10px]">
                                <strong class="font-bold uppercase tracking-[.05em] text-wine-dark">
                                    {{ $note->typeLabel() }}
                                    @if ($note->flagCategoryLabel())
                                        &middot; {{ $note->flagCategoryLabel() }}
                                    @endif
                                </strong>
                                <span class="text-muted">{{ $note->created_at?->format('M j, Y g:i A') ?? '—' }}</span>
                            </div>
                            <p class="mt-1.5 text-[11.5px] leading-relaxed text-ink">{{ $note->body }}</p>
                            <p class="mt-1 text-[10px] text-muted">By {{ $note->admin?->name ?? 'Administrator' }}</p>
                        </article>
                    @empty
                        <p class="rounded-lg bg-field px-3 py-4 text-center text-[11px] text-muted">No private oversight notes recorded yet.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </div>

    {{-- ============ Dialog: Flag Booking ============ --}}
    <x-admin.dialog
        id="flagBookingDialog"
        title="Flag Booking for Oversight"
        description="Flags are internal to Administration and do not change the booking's workflow status. Only the category code is written to the central audit ledger.">
        <x-slot:body>
            <form id="flagBookingForm" method="POST" action="{{ route('admin.bookings.flag', $booking) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="flag_category" class="block text-[11px] font-semibold text-ink">Flag Category</label>
                    <select id="flag_category" name="flag_category" required
                            class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine/50 focus:bg-white">
                        @foreach ($flagCategories as $key => $label)
                            <option value="{{ $key }}" @selected(old('flag_category') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="flag_reason" class="block text-[11px] font-semibold text-ink">Reason (Private Admin Note)</label>
                    <textarea id="flag_reason" name="flag_reason" rows="3" required minlength="5" maxlength="500"
                              placeholder="Describe why this booking requires oversight review..."
                              class="mt-1 w-full rounded-lg border border-line bg-field p-2.5 text-[12px] text-ink outline-none focus:border-wine/50 focus:bg-white">{{ old('flag_reason') }}</textarea>
                </div>
            </form>
        </x-slot:body>
        <x-slot:actions>
            <button type="button" data-dialog-close
                    class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink hover:bg-[#ebe4d9]">Cancel</button>
            <button type="submit" form="flagBookingForm"
                    class="h-9 rounded-lg bg-[#b3303f] px-4 text-[11.5px] font-semibold text-white hover:bg-[#9c2b2e]">Raise Flag</button>
        </x-slot:actions>
    </x-admin.dialog>

    {{-- ============ Dialog: Resolve Flag ============ --}}
    <x-admin.dialog
        id="resolveFlagDialog"
        title="Resolve Oversight Flag"
        description="The original flag reason and timestamps are kept in private oversight history.">
        <x-slot:body>
            <form id="resolveFlagForm" method="POST" action="{{ route('admin.bookings.flag.resolve', $booking) }}" class="space-y-3">
                @csrf
                <div>
                    <label for="resolution_note" class="block text-[11px] font-semibold text-ink">Resolution Note</label>
                    <textarea id="resolution_note" name="resolution_note" rows="3" required minlength="5" maxlength="500"
                              placeholder="Summarize how this oversight issue was resolved..."
                              class="mt-1 w-full rounded-lg border border-line bg-field p-2.5 text-[12px] text-ink outline-none focus:border-wine/50 focus:bg-white">{{ old('resolution_note') }}</textarea>
                </div>
            </form>
        </x-slot:body>
        <x-slot:actions>
            <button type="button" data-dialog-close
                    class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink hover:bg-[#ebe4d9]">Cancel</button>
            <button type="submit" form="resolveFlagForm"
                    class="h-9 rounded-lg bg-[#1f5a2c] px-4 text-[11.5px] font-semibold text-white hover:bg-[#174621]">Confirm Resolve</button>
        </x-slot:actions>
    </x-admin.dialog>

    {{-- ============ Dialog: Cancel Unpaid Booking ============ --}}
    @if ($canCancel)
        <x-admin.dialog
            id="cancelBookingDialog"
            title="Cancel Unpaid Booking?"
            description="This cancels {{ $booking->reference_code }} inside a transaction, writes an Admin entry to booking status history, notifies the couple and vendor, and records the action in the audit ledger.">
            <x-slot:body>
                <form id="cancelBookingForm" method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label for="cancel_reason" class="block text-[11px] font-semibold text-ink">Cancellation Reason (5–500 characters)</label>
                        <textarea id="cancel_reason" name="reason" rows="3" required minlength="5" maxlength="500"
                                  placeholder="Explain why this unpaid booking is being cancelled..."
                                  class="mt-1 w-full rounded-lg border border-line bg-field p-2.5 text-[12px] text-ink outline-none focus:border-wine/50 focus:bg-white">{{ old('reason') }}</textarea>
                    </div>
                </form>
            </x-slot:body>
            <x-slot:actions>
                <button type="button" data-dialog-close
                        class="h-9 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink hover:bg-[#ebe4d9]">Keep Booking</button>
                <button type="submit" form="cancelBookingForm"
                        class="h-9 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white hover:bg-wine">Confirm Cancellation</button>
            </x-slot:actions>
        </x-admin.dialog>
    @endif
</div>

<script>
    (function () {
        document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dialog = document.getElementById(btn.getAttribute('data-open-dialog'));
                if (dialog && typeof dialog.showModal === 'function') {
                    dialog.showModal();
                }
            });
        });

        document.querySelectorAll('dialog [data-dialog-close]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dialog = btn.closest('dialog');
                if (dialog && typeof dialog.close === 'function') {
                    dialog.close();
                }
            });
        });

        document.querySelectorAll('dialog').forEach(function (dialog) {
            dialog.addEventListener('click', function (e) {
                if (e.target === dialog) {
                    dialog.close();
                }
            });
        });

        @if ($openFlagError)
            var fd = document.getElementById('flagBookingDialog');
            if (fd && typeof fd.showModal === 'function') fd.showModal();
        @elseif ($openResolveError)
            var rd = document.getElementById('resolveFlagDialog');
            if (rd && typeof rd.showModal === 'function') rd.showModal();
        @elseif ($openCancelError && $canCancel)
            var cd = document.getElementById('cancelBookingDialog');
            if (cd && typeof cd.showModal === 'function') cd.showModal();
        @endif
    })();
</script>
@endsection
