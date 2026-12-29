@extends('layouts.dashboard')

@section('title', 'My Bookings & Reservations — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $lkr = fn (float|int|string|null $n) => 'LKR '.number_format((float) ($n ?? 0));
    $tabs = [
        ['key' => 'all', 'label' => 'All Bookings'],
        ['key' => 'pending_approval', 'label' => 'Pending Approval'],
        ['key' => 'accepted', 'label' => 'Accepted'],
        ['key' => 'rejected', 'label' => 'Rejected'],
        ['key' => 'deposit_paid', 'label' => 'Deposit Paid'],
        ['key' => 'confirmed', 'label' => 'Confirmed'],
        ['key' => 'cancelled', 'label' => 'Cancelled'],
    ];
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="bookings-live-app">
    {{-- Header --}}
    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="mb-1.5 flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.1em] text-gold-ink">
                <span class="size-1.5 rounded-full bg-[#8a5a1d]"></span> Your Wedding Bookings
            </p>
            <h1 class="font-serif text-[32px] font-semibold leading-tight tracking-tight text-wine-dark">My Bookings &amp; Reservations</h1>
            <p class="mt-1.5 max-w-2xl text-[12.5px] leading-relaxed text-muted">
                Track booking requests, vendor approvals, deposit records, and invoices in one place.
            </p>
        </div>
        <div class="flex flex-wrap gap-2.5">
            <x-ws.btn variant="outline" icon="receipt" size="lg" :href="route('workspace.bookings.invoices')">Invoices &amp; History</x-ws.btn>
            <x-ws.btn variant="primary" icon="search" size="lg" :href="route('vendors.explore')">Explore Vendors</x-ws.btn>
        </div>
    </div>

    {{-- Flash status / error banners --}}
    @if (session('status'))
        <div data-auto-dismiss="6000" role="status" class="flex items-center justify-between gap-3 rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#1f5a2c]">
            <span class="inline-flex items-center gap-2"><x-ws.icon name="circle-check" :size="15" /> {{ session('status') }}</span>
            <button type="button" data-dismiss-banner class="cursor-pointer text-[#1f5a2c]/70 hover:text-[#1f5a2c]"><x-ws.icon name="x" :size="14" /></button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-3 text-[12px] font-medium text-[#9c2b2e]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- Unread Vendor Decision Notices --}}
    @foreach ($notices as $notice)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 text-[12px] {{ $notice->status === 'rejected' ? 'border-[#f2c6c9] bg-[#fdeef0] text-[#9c2b2e]' : 'border-[#c7e2cc] bg-[#f2f9f3] text-[#1f5a2c]' }}">
            <div class="flex items-center gap-2.5">
                <x-ws.icon :name="$notice->status === 'rejected' ? 'circle-alert' : 'circle-check'" :size="16" />
                <span>
                    <b>{{ $notice->vendor_name_snapshot }}</b> updated booking <b class="font-mono">{{ $notice->reference_code }}</b> to <b>{{ $notice->statusLabel() }}</b>.
                    @if ($notice->status === 'rejected' && $notice->rejection_reason)
                        Reason: {{ $notice->rejection_reason }}
                    @endif
                </span>
            </div>
            <div class="flex items-center gap-2">
                @if ($notice->canBePaid())
                    <a href="{{ route('workspace.bookings.checkout', ['ref' => $notice->reference_code]) }}" class="rounded-lg bg-wine-dark px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-wine-hover">Pay Deposit</a>
                @endif
                <form method="POST" action="{{ route('workspace.bookings.dismiss-notice', $notice) }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-2.5 py-1 text-[11px] font-semibold underline cursor-pointer">Dismiss</button>
                </form>
            </div>
        </div>
    @endforeach

    {{-- Live Wedding Budget Ceiling Strip --}}
    @if (isset($budgetSummary) && (float) ($budgetSummary['total_budget'] ?? 0) > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border px-4 py-3 text-[12px] {{ $budgetSummary['is_over_budget'] ? 'border-[#f2c6c9] bg-[#fdeef0] text-[#9c2b2e]' : 'border-line/70 bg-white text-ink' }}">
            <div class="flex flex-wrap items-center gap-4">
                <span class="inline-flex items-center gap-1.5 font-semibold">
                    <x-ws.icon :name="$budgetSummary['is_over_budget'] ? 'circle-alert' : 'wallet'" :size="15" />
                    {{ $wedding?->title ?? 'Wedding Budget' }}:
                </span>
                <span>Limit: <b>{{ $lkr($budgetSummary['total_budget']) }}</b></span>
                <span>Committed: <b>{{ $lkr($budgetSummary['committed_total']) }}</b></span>
                <span>Remaining:
                    <b class="{{ $budgetSummary['remaining_budget'] < 0 ? 'text-[#9c2b2e]' : 'text-[#1f5a2c]' }}">
                        {{ $budgetSummary['remaining_budget'] < 0 ? '-'.$lkr(abs($budgetSummary['remaining_budget'])) : $lkr($budgetSummary['remaining_budget']) }}
                    </b>
                </span>
            </div>
            <div class="flex items-center gap-2">
                @if ($budgetSummary['is_over_budget'])
                    <span class="rounded-full bg-[#9c2b2e] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                        Over Budget by {{ $lkr($budgetSummary['over_budget_by']) }}
                    </span>
                @endif
                <a href="{{ route('workspace.weddings') }}" class="text-[11.5px] font-semibold underline hover:opacity-80">Adjust Budget Limit</a>
            </div>
        </div>
    @endif

    {{-- KPI Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-ws.stat-card label="Total Bookings" :value="(string) $stats['total']" suffix="bookings" icon="layers" iconTone="gold"
            :sub="$stats['pending_count'].' pending vendor approval'" />
        <x-ws.stat-card label="Committed Amount" :value="$lkr($stats['committed_total'])" icon="wallet" iconTone="rose"
            sub="Accepted, deposit-paid & confirmed" />
        <x-ws.stat-card label="Deposits Recorded" :value="$lkr($stats['paid_total'])" icon="shield-check" iconTone="green" valueTone="green"
            sub="20% reservation deposits recorded" />
        <x-ws.stat-card label="Action Required" :value="(string) $stats['action_required']" suffix="ready to pay" icon="bell" iconTone="gold"
            :sub="$stats['action_required'] > 0 ? 'Accepted bookings awaiting deposit' : 'No pending deposits right now'" />
    </div>

    {{-- Tabs & Search --}}
    <x-ws.card class="space-y-3 p-4">
        <div class="flex flex-wrap gap-2">
            @foreach ($tabs as $t)
                @php $active = $activeTab === $t['key']; @endphp
                <a href="{{ route('workspace.bookings.index', array_filter(['tab' => $t['key'], 'q' => $search, 'sort' => $sort !== 'newest' ? $sort : null])) }}"
                   class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-[12px] font-semibold transition {{ $active ? 'bg-wine-dark text-white' : 'bg-[#fbf3f1] text-[#4e3c42] hover:bg-chip hover:text-wine' }}">
                    <span>{{ $t['label'] }}</span>
                    <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $active ? 'bg-white/20 text-white' : 'bg-white text-wine-dark' }}">
                        {{ $tabCounts[$t['key']] ?? 0 }}
                    </span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('workspace.bookings.index') }}" class="grid gap-3 md:grid-cols-[1fr_auto_auto]">
            <input type="hidden" name="tab" value="{{ $activeTab }}">
            <label class="relative">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2"><x-ws.icon name="search" :size="14" /></span>
                <input name="q" type="search" value="{{ $search }}" placeholder="Search by vendor, package, venue or booking reference..."
                       class="h-10 w-full rounded-lg bg-field pl-9 pr-3 text-[12px] outline-none placeholder:text-muted-2 focus:ring-2 focus:ring-wine/15">
            </label>
            <select name="sort" onchange="this.form.submit()" class="h-10 rounded-lg bg-field px-3 text-[11.5px] font-medium text-ink outline-none">
                <option value="newest" @selected($sort === 'newest')>Sort: Newest first</option>
                <option value="event-asc" @selected($sort === 'event-asc')>Sort: Nearest event date</option>
                <option value="amount-desc" @selected($sort === 'amount-desc')>Sort: Highest amount</option>
            </select>
            <div class="flex gap-2">
                <x-ws.btn variant="primary" size="md" type="submit">Filter</x-ws.btn>
                @if ($search !== '' || $activeTab !== 'all')
                    <x-ws.btn variant="soft" size="md" :href="route('workspace.bookings.index')">Reset</x-ws.btn>
                @endif
            </div>
        </form>
    </x-ws.card>

    {{-- Bookings List --}}
    @if ($bookings->isEmpty())
        <x-ws.card class="px-6 py-14 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-[#fbf1ef] text-wine"><x-ws.icon name="calendar" :size="20" /></span>
            <h2 class="mt-3 font-serif text-[22px] font-semibold text-wine-dark">No bookings found</h2>
            <p class="mx-auto mt-1 max-w-md text-[12px] text-muted">
                {{ $stats['total'] === 0 ? 'You have not submitted any booking requests yet. Pick an approved vendor to get started.' : 'No bookings match your current filter or search.' }}
            </p>
            <div class="mt-5 flex justify-center gap-2.5">
                <x-ws.btn variant="primary" icon="search" :href="route('vendors.explore')">Explore Vendors</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        <div class="space-y-4">
            @foreach ($bookings as $booking)
                @php
                    $meta = $booking->statusMeta();
                    $highlighted = $highlightRef !== '' && $highlightRef === $booking->reference_code;
                    $payment = $booking->depositPayment;
                @endphp
                <x-ws.card class="p-5 transition {{ $highlighted ? 'ring-2 ring-wine/40 bg-[#fffaf8]' : '' }}">
                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[12px] font-bold text-wine-dark">{{ $booking->reference_code }}</span>
                                <x-ws.badge :tone="$meta['tone']" :icon="$meta['icon']" class="normal-case">{{ $meta['label'] }}</x-ws.badge>
                                <x-ws.badge :tone="$booking->payment_status === 'deposit_paid' ? 'green' : 'gray'" class="normal-case">{{ $booking->paymentStatusLabel() }}</x-ws.badge>
                            </div>
                            <h2 class="font-serif text-[21px] font-semibold leading-snug text-wine-dark">{{ $booking->vendor_name_snapshot }}</h2>
                            <p class="text-[12px] font-medium text-ink">{{ $booking->package_name_snapshot }} <span class="text-muted">• {{ $booking->vendor_category_snapshot }}</span></p>
                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-[11.5px] text-muted">
                                <span class="inline-flex items-center gap-1"><x-ws.icon name="calendar" :size="12" class="text-wine" /> {{ $booking->event_date?->format('M j, Y') }}</span>
                                <span class="inline-flex items-center gap-1"><x-ws.icon name="map-pin" :size="12" class="text-wine" /> {{ $booking->venue_name }}</span>
                                @if ($booking->guest_count)
                                    <span class="inline-flex items-center gap-1"><x-ws.icon name="users" :size="12" class="text-wine" /> {{ $booking->guest_count }} guests</span>
                                @endif
                            </div>

                            @if ($booking->status === 'pending_approval')
                                <p class="rounded-lg bg-[#fdf1d6] px-3 py-2 text-[11px] text-[#7a5a14]">
                                    Waiting for the vendor to review this request. Deposit payment will open after approval.
                                </p>
                            @elseif ($booking->status === 'rejected' && $booking->rejection_reason)
                                <p class="rounded-lg bg-[#fdeef0] px-3 py-2 text-[11px] text-[#9c2b2e]">
                                    <b>Declined reason:</b> {{ $booking->rejection_reason }}
                                </p>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-col items-start gap-3 lg:items-end">
                            <div class="lg:text-right">
                                <p class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted">Total Amount</p>
                                <p class="font-serif text-[22px] font-semibold leading-tight text-wine-dark">{{ $lkr($booking->total_amount) }}</p>
                                <p class="text-[11px] text-muted">20% Deposit: <b class="text-ink">{{ $lkr($booking->deposit_amount) }}</b></p>
                            </div>

                            <div class="flex flex-wrap gap-2 lg:justify-end">
                                <button type="button"
                                        class="booking-details-btn rounded-lg border border-line bg-white px-3 py-2 text-[11.5px] font-semibold text-ink hover:border-wine/30 hover:text-wine cursor-pointer"
                                        data-url="{{ route('workspace.bookings.show', $booking) }}">
                                    View Details
                                </button>

                                @if ($booking->canBeCancelledByCouple())
                                    <form method="POST" action="{{ route('workspace.bookings.cancel', $booking) }}" onsubmit="return confirm('Cancel booking request {{ $booking->reference_code }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-chip-2 px-3 py-2 text-[11.5px] font-semibold text-[#9c2b2e] hover:bg-[#fde3e3] cursor-pointer">
                                            Cancel Request
                                        </button>
                                    </form>
                                @endif

                                @if ($booking->canBePaid())
                                    <x-ws.btn variant="primary" size="md" icon="lock" :href="route('workspace.bookings.checkout', ['ref' => $booking->reference_code])">
                                        Pay Deposit
                                    </x-ws.btn>
                                @elseif ($booking->status === 'rejected')
                                    <x-ws.btn variant="soft" size="md" :href="route('vendors.explore')">Browse Vendors</x-ws.btn>
                                @elseif ($payment)
                                    <x-ws.btn variant="outline" size="md" icon="receipt" :href="route('workspace.bookings.payment-success', ['ref' => $booking->reference_code, 'txn' => $payment->transaction_reference])">
                                        Receipt
                                    </x-ws.btn>
                                    <x-ws.btn variant="primary" size="md" :href="route('workspace.bookings.invoices', ['ref' => $booking->reference_code])">
                                        Invoice
                                    </x-ws.btn>
                                    @if (in_array($booking->status, ['deposit_paid', 'confirmed'], true) && ! in_array((int) $booking->vendor_id, $reviewedVendorIds ?? [], true))
                                        <x-ws.btn variant="soft" size="md" icon="star" :href="route('workspace.bookings.review', ['ref' => $booking->reference_code])">
                                            Write Review
                                        </x-ws.btn>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                </x-ws.card>
            @endforeach
        </div>
    @endif
</div>

{{-- Details & Status Timeline Modal --}}
<dialog id="booking-details-dialog" class="m-auto w-[min(640px,calc(100%-24px))] max-h-[90vh] overflow-y-auto rounded-2xl border border-line bg-white p-0 text-ink shadow-2xl backdrop:bg-[#2a1a1f]/55 backdrop:backdrop-blur-xs">
    <div class="flex items-start justify-between gap-3 border-b border-line/70 px-5 py-4">
        <div>
            <p class="font-mono text-[11px] font-bold text-wine" id="bd-ref"></p>
            <h2 class="font-serif text-[21px] font-semibold text-wine-dark" id="bd-vendor">Booking Details</h2>
        </div>
        <button type="button" id="bd-close" class="inline-flex size-8 items-center justify-center rounded-full text-muted hover:bg-chip hover:text-wine cursor-pointer"><x-ws.icon name="x" :size="16" /></button>
    </div>
    <div id="bd-body" class="space-y-4 p-5 text-[12px]">Loading…</div>
</dialog>
@endsection

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('booking-details-dialog');
    const body = document.getElementById('bd-body');
    const esc = (v) => String(v ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    const lkr = (n) => 'LKR ' + Number(n || 0).toLocaleString('en-US');

    document.querySelectorAll('.booking-details-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            body.textContent = 'Loading…';
            dialog.showModal();
            try {
                const res = await fetch(btn.dataset.url, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) throw new Error('Unable to load booking.');
                const d = await res.json();
                document.getElementById('bd-ref').textContent = d.reference_code;
                document.getElementById('bd-vendor').textContent = d.vendor_name;

                const addonsHtml = (d.addons || []).length
                    ? d.addons.map(a => `<li class="flex justify-between"><span>${esc(a.name)}</span><b>${esc(lkr(a.price))}</b></li>`).join('')
                    : '<li class="text-muted">No add-ons selected</li>';

                const historyHtml = (d.histories || []).map(h => `
                    <li class="rounded-lg bg-[#fbf3f1] px-3 py-2">
                        <div class="flex justify-between gap-2 text-[11px]">
                            <b class="text-wine-dark">${esc(h.to_status)}</b>
                            <span class="text-muted">${esc(h.created_at)}</span>
                        </div>
                        <p class="mt-0.5 text-[11px] text-muted">${esc(h.note || '')}</p>
                    </li>
                `).join('');

                body.innerHTML = `
                    <div class="grid gap-3 rounded-xl bg-[#fbf3f1] p-4 sm:grid-cols-2">
                        <div><span class="text-muted">Status:</span> <b>${esc(d.status_label)}</b></div>
                        <div><span class="text-muted">Payment:</span> <b>${esc(d.payment_status_label)}</b></div>
                        <div><span class="text-muted">Package:</span> <b>${esc(d.package_name)}</b></div>
                        <div><span class="text-muted">Event Date:</span> <b>${esc(d.event_date)}</b></div>
                        <div><span class="text-muted">Venue:</span> <b>${esc(d.venue_name)}</b></div>
                        <div><span class="text-muted">Contact:</span> <b>${esc(d.customer_phone)}</b></div>
                    </div>
                    <div>
                        <h3 class="mb-1.5 font-semibold text-ink">Price Breakdown</h3>
                        <ul class="space-y-1 rounded-xl border border-line/70 p-3">
                            <li class="flex justify-between"><span>Package</span><b>${esc(lkr(d.package_price))}</b></li>
                            ${addonsHtml}
                            <li class="flex justify-between border-t border-line pt-2 font-bold text-wine-dark"><span>Total</span><span>${esc(lkr(d.total_amount))}</span></li>
                            <li class="flex justify-between text-[11px]"><span>20% Deposit</span><span>${esc(lkr(d.deposit_amount))}</span></li>
                            <li class="flex justify-between text-[11px]"><span>Remaining Balance</span><span>${esc(lkr(d.balance_amount))}</span></li>
                        </ul>
                    </div>
                    ${d.rejection_reason ? `<div class="rounded-lg bg-[#fdeef0] p-3 text-[#9c2b2e]"><b>Rejection Reason:</b> ${esc(d.rejection_reason)}</div>` : ''}
                    ${d.notes ? `<div><h3 class="mb-1 font-semibold text-ink">Customer Notes</h3><p class="text-muted">${esc(d.notes)}</p></div>` : ''}
                    <div>
                        <h3 class="mb-1.5 font-semibold text-ink">Status Timeline</h3>
                        <ul class="space-y-2">${historyHtml}</ul>
                    </div>
                `;
            } catch (e) {
                body.textContent = 'Could not load booking details.';
            }
        });
    });

    document.getElementById('bd-close')?.addEventListener('click', () => dialog.close());
    dialog?.addEventListener('click', (e) => { if (e.target === dialog) dialog.close(); });
})();
</script>
@endpush
