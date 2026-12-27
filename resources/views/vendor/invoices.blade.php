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
</div>
@endsection
