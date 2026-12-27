@extends('layouts.vendor-dashboard')

@section('title', $inquiry->invoiceNumber().' — Invoices & Payouts | WeddingSphere')
@section('nav', 'Invoices & Payouts')

@push('styles')
<style>
    @media print {
        #dashboard-sidebar,
        #main-content-wrapper > header,
        #main-content-wrapper > footer,
        .no-print {
            display: none !important;
        }
        #main-content-wrapper {
            padding-left: 0 !important;
        }
        body {
            background: #fff !important;
        }
        .print-card {
            box-shadow: none !important;
            border-color: #ddd !important;
        }
    }
</style>
@endpush

@section('content')
@php
    $escrowKey = $inquiry->resolvedEscrowStatus();
    $escrowTone = match ($escrowKey) {
        \App\Models\VendorInquiry::ESCROW_RELEASED => 'green',
        \App\Models\VendorInquiry::ESCROW_DEPOSIT_HELD => 'gold',
        \App\Models\VendorInquiry::ESCROW_REFUNDED => 'rose',
        default => 'wine',
    };
@endphp

<div class="mx-auto max-w-[960px] space-y-6" id="vendor-invoice-detail">
    <div class="no-print flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <p class="flex items-center gap-1.5 text-[11px] text-muted-2">
                <a href="{{ route('vendor.invoices') }}" class="hover:text-wine">Invoices &amp; Payouts</a>
                <span>/</span>
                <span class="text-ink">{{ $inquiry->invoiceNumber() }}</span>
            </p>
            <h1 class="mt-1 font-serif text-[28px] font-bold text-ink">
                Booking Invoice &amp; Escrow Statement
            </h1>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <x-ws.btn variant="outline" size="sm" href="{{ route('vendor.invoices') }}" icon="arrow-left">
                Back to Ledger
            </x-ws.btn>
            <button type="button" onclick="window.print()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover cursor-pointer">
                <x-ws.icon name="printer" :size="14" /> Print / Save PDF
            </button>
        </div>
    </div>

    <x-ws.card class="print-card overflow-hidden p-8">
        {{-- Invoice Header --}}
        <div class="flex flex-col justify-between gap-6 border-b border-line pb-6 sm:flex-row sm:items-start">
            <div>
                <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-8 w-auto">
                <p class="mt-3 text-[11px] font-bold uppercase tracking-[.08em] text-muted-2">Escrow Settlement Invoice</p>
                <h2 class="mt-1 font-serif text-[24px] font-bold text-wine-dark">{{ $inquiry->invoiceNumber() }}</h2>
                <p class="mt-0.5 text-[12px] text-muted">
                    Booking Ref: <strong class="text-ink">{{ $inquiry->reference_code ?? ('WS-INQ-'.$inquiry->id) }}</strong>
                </p>
            </div>

            <div class="sm:text-right">
                <x-ws.badge :tone="$escrowTone">{{ $inquiry->escrowStatusLabel() }}</x-ws.badge>
                <p class="mt-3 text-[12px] text-muted">
                    Issued: <strong class="text-ink">{{ $inquiry->created_at?->format('d M Y') ?? now()->format('d M Y') }}</strong>
                </p>
                <p class="mt-0.5 text-[12px] text-muted">
                    Ceremony Date: <strong class="text-ink">{{ $inquiry->wedding_date ? $inquiry->wedding_date->format('d M Y') : 'TBD' }}</strong>
                </p>
            </div>
        </div>

        {{-- Artisan & Couple Parties --}}
        <div class="mt-6 grid grid-cols-1 gap-6 border-b border-line pb-6 sm:grid-cols-2">
            <div class="rounded-xl bg-[#fdf7f5] p-4">
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor / Artisan Storefront</p>
                <p class="mt-1.5 text-[14px] font-bold text-ink">{{ $bookingVendor->business_name }}</p>
                @if ($bookingVendor->business_registration_no)
                    <p class="mt-0.5 text-[11.5px] text-muted">BR / Reg No: {{ $bookingVendor->business_registration_no }}</p>
                @endif
                <p class="mt-0.5 text-[11.5px] text-muted">{{ $bookingVendor->contact_email ?: $user->email }}</p>
                @if ($bookingVendor->contact_phone)
                    <p class="text-[11.5px] text-muted">{{ $bookingVendor->contact_phone }}</p>
                @endif
            </div>

            <div class="rounded-xl bg-[#fdf7f5] p-4">
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Client / Couple</p>
                <p class="mt-1.5 text-[14px] font-bold text-ink">{{ $inquiry->couple_name }}</p>
                <p class="mt-0.5 text-[11.5px] text-muted">{{ $inquiry->email }}</p>
                <p class="text-[11.5px] text-muted">{{ $inquiry->phone }}</p>
                @if ($inquiry->event_venue)
                    <p class="mt-0.5 text-[11.5px] text-muted">Venue: {{ $inquiry->event_venue }}</p>
                @endif
            </div>
        </div>

        {{-- Line Item & Escrow Breakdown --}}
        <div class="mt-6 overflow-x-auto">
            <table class="w-full text-left text-[12.5px]">
                <thead>
                    <tr class="border-b border-line text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">
                        <th class="pb-2.5">Service / Package</th>
                        <th class="pb-2.5 text-right">Amount (LKR)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/60">
                    <tr>
                        <td class="py-4 pr-4">
                            <p class="font-semibold text-ink">{{ $inquiry->package_name ?: ($inquiry->package_tier ?: 'Wedding Booking Package') }}</p>
                            <p class="mt-0.5 text-[11px] text-muted">
                                {{ $inquiry->package_tier ? ucfirst($inquiry->package_tier).' tier • ' : '' }}Escrow-protected booking contract
                            </p>
                        </td>
                        <td class="py-4 text-right font-semibold text-ink">
                            LKR {{ number_format($contractTotal, 2) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="mt-6 grid grid-cols-1 gap-6 border-t border-line pt-6 sm:grid-cols-2">
            <div class="rounded-xl border border-line bg-white p-4 text-[12px]">
                <p class="text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Settlement Destination</p>
                @if ($payoutAccount)
                    <p class="mt-1.5 font-semibold text-ink">{{ $payoutAccount->bank_name }}</p>
                    <p class="text-[11.5px] text-muted">{{ $payoutAccount->account_holder_name }} &bull; {{ $payoutAccount->maskedAccountNumber() }}</p>
                    <p class="mt-2 text-[11px] text-muted">{{ $payoutAccount->release_schedule }}</p>
                @else
                    <p class="mt-1.5 font-medium text-muted">No bank account configured yet. Add one on Invoices &amp; Payouts.</p>
                @endif
            </div>

            <dl class="space-y-2 text-[12.5px]">
                <div class="flex justify-between">
                    <dt class="text-muted">Contract Total</dt>
                    <dd class="font-semibold text-ink">LKR {{ number_format($contractTotal, 2) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted">Advance Deposit</dt>
                    <dd class="font-semibold text-ink">LKR {{ number_format($advancePaid, 2) }}</dd>
                </div>
                <div class="flex justify-between">
                    <dt class="text-muted">Remaining Client Balance</dt>
                    <dd class="font-medium text-ink">LKR {{ number_format($remainingBalance, 2) }}</dd>
                </div>
                <div class="flex justify-between border-t border-line pt-2">
                    <dt class="text-muted">Platform Escrow Fee ({{ number_format($commissionRate, 0) }}%)</dt>
                    <dd class="font-medium text-muted">&minus; LKR {{ number_format($platformFee, 2) }}</dd>
                </div>
                <div class="flex justify-between border-t border-line pt-2 text-[14px]">
                    <dt class="font-bold text-ink">Net Vendor Payout</dt>
                    <dd class="font-bold text-wine-dark">LKR {{ number_format($netSettlement, 2) }}</dd>
                </div>
            </dl>
        </div>

        @if ($inquiry->payouts->isNotEmpty())
            <div class="mt-6 border-t border-line pt-5">
                <p class="text-[10.5px] font-bold uppercase tracking-[.08em] text-muted-2">Linked Bank Transfers</p>
                <div class="mt-2.5 space-y-2">
                    @foreach ($inquiry->payouts as $payout)
                        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-[#fdf9f7] px-3.5 py-2.5 text-[12px]">
                            <span>
                                <strong class="text-ink">{{ $payout->payout_reference }}</strong>
                                &bull; {{ $payout->bank_name }} ({{ $payout->account_mask }})
                            </span>
                            <span class="font-semibold text-wine-dark">
                                LKR {{ number_format((float) $payout->net_amount, 2) }} ({{ $payout->statusLabel() }})
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </x-ws.card>
</div>
@endsection
