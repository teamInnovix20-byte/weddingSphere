{{-- Live database-backed booking requests panel for the vendor dashboard --}}
@php
    $requests = $vendorBookingRequests ?? collect();
    $pendingCount = $requests->where('status', \App\Models\Booking::STATUS_PENDING_APPROVAL)->count();
@endphp
<section id="vendor-booking-requests"
         class="rounded-xl border border-line/80 bg-white p-5 shadow-2xs sm:p-6"
         aria-labelledby="vendor-booking-requests-heading">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/60 pb-4">
        <div>
            <p class="text-[9.5px] font-bold uppercase tracking-[.09em] text-gold-ink">Reservations Workflow</p>
            <h2 id="vendor-booking-requests-heading" class="font-serif text-[21px] font-semibold text-wine-dark">Booking Requests</h2>
            <p class="text-[11.5px] text-muted">Accept or decline pending requests. Deposits unlock only after acceptance.</p>
        </div>
        <x-ws.badge :tone="$pendingCount > 0 ? 'gold' : 'gray'" class="normal-case">
            {{ $pendingCount }} Pending Approval
        </x-ws.badge>
    </div>

    @if ($requests->isEmpty())
        <div class="mt-4 rounded-xl bg-[#fbf3f1] px-4 py-8 text-center text-[12px] text-muted">
            No booking requests received yet. New couple requests will appear here.
        </div>
    @else
        <div class="mt-4 space-y-3">
            @foreach ($requests as $req)
                @php $meta = $req->statusMeta(); @endphp
                <div class="rounded-xl border border-line/70 bg-[#fffaf9] p-4">
                    <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-start">
                        <div class="min-w-0 space-y-1 text-[12px]">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-[11.5px] font-bold text-wine-dark">{{ $req->reference_code }}</span>
                                <x-ws.badge :tone="$meta['tone']" :icon="$meta['icon']" class="normal-case">{{ $meta['label'] }}</x-ws.badge>
                                <span class="text-[10.5px] text-muted">{{ $req->event_date?->format('M j, Y') }}</span>
                            </div>
                            <p class="font-semibold text-ink">{{ $req->customer_name }} <span class="font-normal text-muted">• {{ $req->customer_email }} • {{ $req->customer_phone }}</span></p>
                            <p class="text-muted">{{ $req->package_name_snapshot }} • {{ $req->venue_name }}</p>
                            @if ($req->notes)
                                <p class="text-[11px] italic text-muted whitespace-pre-line break-words">“{{ $req->notes }}”</p>
                            @endif
                            @if ($req->status === 'rejected' && $req->rejection_reason)
                                <p class="text-[11px] font-medium text-[#9c2b2e]">Rejection reason: {{ $req->rejection_reason }}</p>
                            @endif
                        </div>

                        <div class="shrink-0 space-y-2 lg:text-right">
                            <div>
                                <p class="text-[13px] font-bold text-wine-dark">LKR {{ number_format((float) $req->total_amount) }}</p>
                                <p class="text-[10.5px] text-muted">20% Deposit: LKR {{ number_format((float) $req->deposit_amount) }}</p>
                            </div>

                            @if ($req->canBeDecidedByVendor())
                                <div class="flex flex-wrap gap-2 lg:justify-end">
                                    <form method="POST" action="{{ route('vendor.booking-requests.accept', $req) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg bg-[#1f5a2c] px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-[#174621] cursor-pointer">
                                            Accept Booking
                                        </button>
                                    </form>
                                    <details class="text-left">
                                        <summary class="list-none rounded-lg bg-[#fde3e3] px-3 py-1.5 text-[11px] font-semibold text-[#9c2b2e] hover:bg-[#f9cbcb] cursor-pointer">
                                            Reject Booking
                                        </summary>
                                        <form method="POST" action="{{ route('vendor.booking-requests.reject', $req) }}" class="mt-2 flex flex-col gap-2 rounded-lg border border-[#f2c6c9] bg-white p-2.5 sm:flex-row">
                                            @csrf
                                            @method('PATCH')
                                            <input required minlength="5" maxlength="500" name="rejection_reason" placeholder="Reason for declining..."
                                                   class="h-8 w-56 rounded border border-line px-2 text-[11px] outline-none focus:border-wine/40">
                                            <button type="submit" class="rounded bg-[#b3262f] px-3 py-1 text-[11px] font-semibold text-white cursor-pointer">Confirm Reject</button>
                                        </form>
                                    </details>
                                </div>
                            @elseif ($req->canBeConfirmedByVendor())
                                <form method="POST" action="{{ route('vendor.booking-requests.confirm', $req) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-lg bg-wine-dark px-3 py-1.5 text-[11px] font-semibold text-white hover:bg-wine-hover cursor-pointer">
                                        Confirm Booking
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</section>
