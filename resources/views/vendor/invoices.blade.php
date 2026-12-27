@extends('layouts.vendor-dashboard')

@section('title', 'Invoices & Payouts — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Invoices & Payouts')

@section('content')
@php
    $formatMoney = function (float $amount): string {
        if ($amount >= 1000000) {
            return 'LKR '.number_format($amount / 1000000, 2).'M';
        }

        return 'LKR '.number_format($amount, 0);
    };

    $escrowBadgeTone = fn (string $status): string => match ($status) {
        \App\Models\VendorInquiry::ESCROW_RELEASED => 'green',
        \App\Models\VendorInquiry::ESCROW_DEPOSIT_HELD => 'gold',
        \App\Models\VendorInquiry::ESCROW_REFUNDED => 'rose',
        default => 'wine',
    };
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-invoices-page">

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

    @if ($errors->any())
        <div role="alert"
             class="flex items-center justify-between gap-3 rounded-2xl border border-[#e7b7bd] bg-[#fdf2f2] px-5 py-3.5 text-[12.5px] font-semibold text-[#9e2230]">
            <span class="flex items-center gap-2">
                <x-ws.icon name="circle-alert" :size="16" /> {{ $errors->first() }}
            </span>
        </div>
    @endif

    {{-- Header Card --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[640px]">
                <x-ws.badge tone="gold" icon="receipt">Escrow Ledger &amp; Settlements</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Invoices &amp; Payouts
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Track confirmed contract values, funds secured in milestone escrow, upcoming releases, and settled bank payouts for <strong>{{ $vendor->business_name }}</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md"
                          href="{{ route('vendor.invoices.export', array_filter(['status' => $statusFilter !== 'all' ? $statusFilter : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                          icon="download">
                    Export Ledger CSV
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.bookings') }}" icon="calendar-check">
                    Booking Requests
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- 1. Financial Summary Strip (4 KPI Cards) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.stat-card label="Total Contract Value" value="{{ $formatMoney($kpis['total_contract_value']) }}" icon="banknote" iconTone="wine">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Confirmed Bookings Total</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Across {{ $kpis['confirmed_count'] }} confirmed {{ \Illuminate\Support\Str::plural('wedding', $kpis['confirmed_count']) }}</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Secured in Escrow" value="{{ $formatMoney($kpis['secured_in_escrow']) }}" icon="lock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Held for Upcoming Weddings</p>
            <p class="mt-0.5 text-[10.5px] text-muted">{{ $kpis['secured_count'] }} active {{ \Illuminate\Support\Str::plural('escrow hold', $kpis['secured_count']) }}</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Released Payouts" value="{{ $formatMoney($kpis['released_payouts']) }}" icon="wallet" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Paid Out to Bank</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">{{ $kpis['settled_transfers_count'] }} settled bank {{ \Illuminate\Support\Str::plural('transfer', $kpis['settled_transfers_count']) }}</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Pending / Upcoming Releases" value="{{ $formatMoney($kpis['next_release_amount']) }}" icon="clock" iconTone="gold">
            @if ($kpis['next_release_date'])
                <p class="mt-1 text-[11.5px] font-semibold text-ink">Earliest: {{ $kpis['next_release_date']->format('d M Y') }}</p>
                <p class="mt-0.5 truncate text-[10.5px] text-muted">{{ $kpis['next_release_couple'] }} • {{ $kpis['pending_release_count'] }} pending</p>
            @else
                <p class="mt-1 text-[11.5px] font-semibold text-ink">No Upcoming Releases</p>
                <p class="mt-0.5 text-[10.5px] text-muted">Confirmed bookings will queue here</p>
            @endif
        </x-ws.stat-card>
    </div>

    {{-- 2. Booking Invoices & Escrow Ledger Table --}}
    <x-ws.card class="p-6" aria-labelledby="vendor-invoices-ledger-heading">
        <div class="flex flex-col justify-between gap-4 border-b border-line pb-5 lg:flex-row lg:items-center">
            <div>
                <h2 id="vendor-invoices-ledger-heading" class="font-serif text-[22px] font-bold text-ink">
                    Booking Invoices &amp; Escrow Ledger
                </h2>
                <p class="mt-0.5 text-[12px] text-muted">
                    Filter by escrow milestone status or search by couple name or booking reference (<code class="text-[11px]">WS-INQ-...</code>).
                </p>
            </div>

            <form method="GET" action="{{ route('vendor.invoices') }}" class="flex flex-wrap items-center gap-2">
                @if ($statusFilter !== 'all')
                    <input type="hidden" name="status" value="{{ $statusFilter }}">
                @endif
                <div class="relative min-w-[230px] flex-1 sm:flex-none">
                    <x-ws.icon name="search" :size="14" class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted-2" />
                    <input type="search" name="q" value="{{ $searchQuery }}"
                           placeholder="Search couple or WS-INQ-..."
                           aria-label="Search invoices by couple or reference code"
                           class="h-9 w-full rounded-lg border border-line bg-field pl-9 pr-3 text-[12px] text-ink outline-none transition focus:border-wine focus:bg-white">
                </div>
                <x-ws.btn type="submit" variant="soft" size="sm">Search</x-ws.btn>
                @if ($searchQuery !== '')
                    <a href="{{ route('vendor.invoices', $statusFilter !== 'all' ? ['status' => $statusFilter] : []) }}"
                       class="text-[11.5px] font-semibold text-muted hover:text-wine">Clear</a>
                @endif
            </form>
        </div>

        {{-- Status filter tabs --}}
        <div class="mt-4 flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
            @foreach ($statusTabs as $key => $label)
                <a href="{{ route('vendor.invoices', array_filter(['status' => $key !== 'all' ? $key : null, 'q' => $searchQuery !== '' ? $searchQuery : null])) }}"
                   class="rounded-full px-3.5 py-1.5 transition {{ $statusFilter === $key ? 'bg-wine text-white shadow-xs' : 'bg-bg-soft text-muted hover:bg-chip hover:text-wine' }}">
                    {{ $label }} ({{ $statusCounts[$key] ?? 0 }})
                </a>
            @endforeach
        </div>

        @if ($inquiries->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-10 text-center">
                <p class="text-[13.5px] font-semibold text-ink">No matching invoices or bookings</p>
                <p class="mt-1 text-[12px] text-muted">
                    Confirmed and pending wedding inquiries for your storefront will appear here with their escrow breakdown.
                </p>
            </div>
        @else
            <div class="mt-5 overflow-x-auto">
                <table class="w-full min-w-[820px] text-left text-[12px]">
                    <thead>
                        <tr class="border-b border-line text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">
                            <th class="pb-3 pr-4">Invoice / Booking Ref</th>
                            <th class="pb-3 pr-4">Couple &amp; Ceremony Date</th>
                            <th class="pb-3 pr-4">Package / Tier</th>
                            <th class="pb-3 pr-4">Contract &amp; Advance</th>
                            <th class="pb-3 pr-4">Escrow Status</th>
                            <th class="pb-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60">
                        @foreach ($inquiries as $inq)
                            @php
                                $contract = ($inq->package_price !== null && (float) $inq->package_price > 0)
                                    ? (float) $inq->package_price
                                    : (float) ($inq->vendor?->starting_price ?? 0);
                                $advance = ($inq->deposit_amount !== null && (float) $inq->deposit_amount > 0)
                                    ? (float) $inq->deposit_amount
                                    : ($inq->status === 'confirmed' ? round($contract * 0.20, 2) : 0);
                                $escrowKey = $inq->resolvedEscrowStatus();
                            @endphp
                            <tr class="transition hover:bg-[#fdf9f7]">
                                <td class="py-3.5 pr-4 align-top">
                                    <p class="font-semibold text-ink">{{ $inq->invoiceNumber() }}</p>
                                    <p class="mt-0.5 text-[10.5px] font-medium text-muted">{{ $inq->reference_code ?? ('WS-INQ-'.$inq->id) }}</p>
                                </td>
                                <td class="py-3.5 pr-4 align-top">
                                    <p class="font-semibold text-ink">{{ $inq->couple_name }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">
                                        {{ $inq->wedding_date ? $inq->wedding_date->format('d M Y') : 'Date TBD' }}
                                        @if ($inq->event_venue)
                                            &bull; {{ $inq->event_venue }}
                                        @endif
                                    </p>
                                </td>
                                <td class="py-3.5 pr-4 align-top">
                                    <p class="font-medium text-ink">{{ $inq->package_name ?: ($inq->package_tier ?: 'Custom Package') }}</p>
                                    @if ($inq->package_tier && $inq->package_name)
                                        <p class="mt-0.5 text-[10.5px] text-muted">{{ ucfirst($inq->package_tier) }} tier</p>
                                    @endif
                                </td>
                                <td class="py-3.5 pr-4 align-top whitespace-nowrap">
                                    <p class="font-semibold text-ink">LKR {{ number_format($contract, 0) }}</p>
                                    <p class="mt-0.5 text-[11px] text-muted">Advance: LKR {{ number_format($advance, 0) }}</p>
                                </td>
                                <td class="py-3.5 pr-4 align-top whitespace-nowrap">
                                    <x-ws.badge :tone="$escrowBadgeTone($escrowKey)">{{ $inq->escrowStatusLabel() }}</x-ws.badge>
                                </td>
                                <td class="py-3.5 text-right align-top whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('vendor.invoices.show', $inq) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-wine/25 bg-[#f8ece9] px-2.5 py-1.5 text-[11px] font-semibold text-wine transition hover:bg-wine hover:text-white">
                                            <x-ws.icon name="printer" :size="12" /> View / Print
                                        </a>
                                        <a href="{{ route('vendor.invoices.export', ['q' => $inq->reference_code ?? $inq->invoiceNumber()]) }}"
                                           class="inline-flex items-center gap-1 rounded-lg border border-line bg-white px-2.5 py-1.5 text-[11px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine">
                                            <x-ws.icon name="download" :size="12" /> CSV
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ws.card>

    {{-- 3. Payout Bank Account & Settlement Rules + 4. Payout Transfer History --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">

        {{-- 3. Payout Bank Account & Settlement Rules Card --}}
        <x-ws.card class="p-6 xl:col-span-5" aria-labelledby="vendor-payout-bank-heading">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 id="vendor-payout-bank-heading" class="font-serif text-[21px] font-bold text-ink">
                        Payout Bank Account &amp; Settlement Rules
                    </h2>
                    <p class="mt-0.5 text-[12px] text-muted">
                        Linked settlement account for escrow releases.
                    </p>
                </div>

                <button type="button" data-open-bank-modal
                        class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine cursor-pointer">
                    <x-ws.icon name="edit" :size="13" /> {{ $payoutAccount ? 'Edit Bank' : 'Add Bank' }}
                </button>
            </div>

            <div class="mt-5 rounded-xl border border-line bg-[#fdf7f5] p-4">
                @if ($payoutAccount)
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-2 text-[13px] font-bold text-ink">
                            <x-ws.icon name="landmark" :size="16" class="text-wine" />
                            {{ $payoutAccount->bank_name }}
                        </span>
                        <x-ws.badge tone="green" icon="shield-check">Verified Payout Account</x-ws.badge>
                    </div>

                    <dl class="mt-3.5 grid grid-cols-1 gap-2.5 text-[12px] sm:grid-cols-2">
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Branch</dt>
                            <dd class="mt-0.5 font-medium text-ink">{{ $payoutAccount->branch_name ?: 'Head Office' }}</dd>
                        </div>
                        <div>
                            <dt class="text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Account Number</dt>
                            <dd class="mt-0.5 font-mono font-semibold text-ink">{{ $payoutAccount->maskedAccountNumber() }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-[10px] font-bold uppercase tracking-[.06em] text-muted-2">Account Holder</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $payoutAccount->account_holder_name }}</dd>
                        </div>
                    </dl>
                @else
                    <div class="flex items-start gap-3">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-gold-bg text-gold-ink">
                            <x-ws.icon name="landmark" :size="16" />
                        </span>
                        <div>
                            <p class="text-[12.5px] font-semibold text-ink">No settlement bank account added yet</p>
                            <p class="mt-0.5 text-[11.5px] text-muted">
                                Add your Sri Lankan bank details for <strong>{{ $vendor->business_name }}</strong> so released escrow funds can be transferred cleanly.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Escrow Release Schedule & Commission Breakdown --}}
            <div class="mt-4 space-y-2.5 rounded-xl border border-line/80 bg-white p-4 text-[12px]">
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Escrow Release Schedule &amp; Commission</p>
                <div class="flex items-start gap-2.5">
                    <x-ws.icon name="calendar" :size="15" class="mt-0.5 shrink-0 text-wine" />
                    <div>
                        <p class="font-semibold text-ink">Milestone Release Schedule</p>
                        <p class="text-[11.5px] text-muted">
                            {{ $payoutAccount?->release_schedule ?: '50% advance on booking confirmation, 50% balance 48h post-ceremony' }}
                        </p>
                    </div>
                </div>
                <div class="flex items-start gap-2.5 border-t border-line/60 pt-2.5">
                    <x-ws.icon name="shield-check" :size="15" class="mt-0.5 shrink-0 text-[#2f7544]" />
                    <div>
                        <p class="font-semibold text-ink">Platform Escrow &amp; Concierge Fee: {{ number_format($commissionRate, 0) }}%</p>
                        <p class="text-[11.5px] text-muted">
                            Deducted automatically only when funds settle to your linked account (Gross − {{ number_format($commissionRate, 0) }}% Fee = Net Payout).
                        </p>
                    </div>
                </div>
            </div>
        </x-ws.card>

        {{-- 4. Payout Transfer History --}}
        <x-ws.card class="p-6 xl:col-span-7" aria-labelledby="vendor-payout-history-heading">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 id="vendor-payout-history-heading" class="font-serif text-[21px] font-bold text-ink">
                        Payout Transfer History
                    </h2>
                    <p class="mt-0.5 text-[12px] text-muted">
                        Bank transfers issued to your linked settlement account with fee breakdown.
                    </p>
                </div>
                <x-ws.badge tone="gray">{{ $payouts->count() }} {{ \Illuminate\Support\Str::plural('transfer', $payouts->count()) }}</x-ws.badge>
            </div>

            @if ($payouts->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-10 text-center">
                    <p class="text-[13px] font-semibold text-ink">No bank payouts transferred yet</p>
                    <p class="mt-1 text-[11.5px] text-muted">
                        Once couple milestone escrow funds unlock for your confirmed weddings, each bank transfer will appear here.
                    </p>
                </div>
            @else
                <div class="mt-5 space-y-3">
                    @foreach ($payouts as $payout)
                        @php
                            $isSettled = $payout->status === \App\Models\VendorPayout::STATUS_SETTLED;
                        @endphp
                        <div class="flex flex-col justify-between gap-3 rounded-xl border border-line/80 bg-[#fdf9f7] p-4 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-[12.5px] text-ink">{{ $payout->payout_reference }}</span>
                                    <span class="text-[11px] text-muted">
                                        {{ $payout->transferred_at ? $payout->transferred_at->format('d M Y') : $payout->created_at?->format('d M Y') }}
                                    </span>
                                    <x-ws.badge :tone="$isSettled ? 'green' : 'gold'">{{ $payout->statusLabel() }}</x-ws.badge>
                                </div>
                                <p class="mt-1 text-[12px] font-medium text-ink">
                                    {{ $payout->couple_name }}
                                    @if ($payout->inquiry?->reference_code)
                                        <span class="text-[11px] text-muted">&bull; {{ $payout->inquiry->reference_code }}</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 text-[11px] text-muted">
                                    {{ $payout->bank_name }} ({{ $payout->account_mask }})
                                    @if ($payout->notes)
                                        &bull; {{ $payout->notes }}
                                    @endif
                                </p>
                            </div>

                            <div class="shrink-0 text-left sm:text-right">
                                <p class="text-[14px] font-bold text-wine-dark">LKR {{ number_format((float) $payout->net_amount, 0) }}</p>
                                <p class="mt-0.5 text-[10.5px] text-muted">
                                    Gross LKR {{ number_format((float) $payout->gross_amount, 0) }} &minus; Fee LKR {{ number_format((float) $payout->platform_fee, 0) }}
                                </p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </x-ws.card>
    </div>
</div>

{{-- Edit Bank Account Modal --}}
<dialog id="editBankDialog"
        @if ($errors->hasAny(['bank_name', 'branch_name', 'account_holder_name', 'account_number'])) data-auto-open="true" @endif
        class="m-auto w-full max-w-[480px] rounded-2xl border border-line bg-white p-6 text-left shadow-2xl backdrop:bg-black/45">
    <form method="POST" action="{{ route('vendor.invoices.bank.update') }}" class="space-y-4">
        @csrf
        @method('PUT')

        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="font-serif text-[22px] font-bold text-wine-dark">Settlement Bank Account</h2>
                <p class="mt-0.5 text-[12px] text-muted">Enter the Sri Lankan bank account that should receive escrow payouts.</p>
            </div>
            <button type="button" data-close-bank-modal class="rounded-lg p-1 text-muted hover:bg-chip hover:text-wine cursor-pointer" aria-label="Close">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <div class="space-y-3">
            <div>
                <label for="bank_name" class="block text-[11.5px] font-semibold text-ink">Bank Name</label>
                <input id="bank_name" name="bank_name" type="text" required
                       placeholder="e.g. Commercial Bank of Ceylon"
                       value="{{ old('bank_name', $payoutAccount?->bank_name) }}"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                @error('bank_name')
                    <p class="mt-1 text-[11px] text-[#b3262f]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="branch_name" class="block text-[11.5px] font-semibold text-ink">Branch</label>
                <input id="branch_name" name="branch_name" type="text"
                       placeholder="e.g. Colombo 07 — Cinnamon Gardens"
                       value="{{ old('branch_name', $payoutAccount?->branch_name) }}"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                @error('branch_name')
                    <p class="mt-1 text-[11px] text-[#b3262f]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="account_holder_name" class="block text-[11.5px] font-semibold text-ink">Account Holder Name</label>
                <input id="account_holder_name" name="account_holder_name" type="text" required
                       placeholder="Business or legal account holder name"
                       value="{{ old('account_holder_name', $payoutAccount?->account_holder_name ?: $vendor->business_name) }}"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                @error('account_holder_name')
                    <p class="mt-1 text-[11px] text-[#b3262f]">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="account_number" class="block text-[11.5px] font-semibold text-ink">Account Number</label>
                <input id="account_number" name="account_number" type="text" required
                       placeholder="Enter full bank account number"
                       value="{{ old('account_number', $payoutAccount?->account_number) }}"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                @error('account_number')
                    <p class="mt-1 text-[11px] text-[#b3262f]">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="flex justify-end gap-2 border-t border-line pt-4">
            <x-ws.btn type="button" variant="outline" size="sm" data-close-bank-modal>Cancel</x-ws.btn>
            <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Save Bank Account</x-ws.btn>
        </div>
    </form>
</dialog>
@endsection

@push('scripts')
<script>
    (function () {
        var dialog = document.getElementById('editBankDialog');
        if (!dialog) return;

        document.querySelectorAll('[data-open-bank-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () { dialog.showModal(); });
        });
        dialog.querySelectorAll('[data-close-bank-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () { dialog.close(); });
        });
        dialog.addEventListener('click', function (e) {
            if (e.target === dialog) dialog.close();
        });
        if (dialog.dataset.autoOpen === 'true') {
            dialog.showModal();
        }
    })();
</script>
@endpush
