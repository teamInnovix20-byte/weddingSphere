@extends('layouts.vendor-dashboard')

@section('title', 'Client Inquiries & Chat — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Client Inquiries & Chat')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-inquiries-page">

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
                <x-ws.badge tone="gold" icon="message">Concierge Messaging Hub</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Client Inquiries &amp; Chat
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Read couple notes, coordinate wedding timelines and venues, and reply directly to prospective clients for <strong>{{ $vendor->business_name }}</strong>.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <x-ws.btn variant="outline" size="md" href="{{ route('vendor.bookings') }}" icon="calendar-check">
                    Manage Booking Requests
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.packages') }}" icon="tag">
                    Packages &amp; Pricing
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- 2-Column Inbox + Couple Conversation Dossier --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[360px_minmax(0,1fr)]">

        {{-- Left Column: Searchable Thread List --}}
        <x-ws.card class="overflow-hidden">
            <div class="border-b border-line/70 p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-[17px] font-bold text-ink">Client Conversations</h2>
                    <span class="rounded-full bg-chip px-2.5 py-0.5 text-[10.5px] font-bold text-wine-dark">{{ $inquiries->count() }}</span>
                </div>
                <div class="mt-3 flex h-9 items-center gap-2 rounded-lg border border-line bg-field px-3 focus-within:border-wine focus-within:bg-white">
                    <x-ws.icon name="search" :size="14" class="text-muted" />
                    <input id="clientThreadSearch" type="search" placeholder="Search couple, venue, or ref..."
                           class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
                </div>
            </div>

            <div class="max-h-[600px] divide-y divide-line/60 overflow-y-auto custom-scrollbar">
                @forelse ($inquiries as $inq)
                    @php
                        $isCurrent = $selectedInquiry && $selectedInquiry->id === $inq->id;
                        $tone = match ($inq->status) {
                            'confirmed' => 'green',
                            'declined' => 'red',
                            default => 'gold',
                        };
                        $statusText = match ($inq->status) {
                            'confirmed' => 'Confirmed',
                            'declined' => 'Declined',
                            default => 'Pending',
                        };
                    @endphp
                    <a href="{{ route('vendor.inquiries', ['inquiry' => $inq->id]) }}"
                       data-thread-row
                       data-thread-search="{{ strtolower($inq->couple_name.' '.($inq->reference_code ?? '').' '.($inq->event_venue ?? '').' '.$inq->message) }}"
                       class="block p-4 transition {{ $isCurrent ? 'bg-bg-soft border-l-4 border-l-wine' : 'hover:bg-[#fffbfa]' }}">
                        <div class="flex items-start justify-between gap-2">
                            <strong class="truncate text-[13px] font-bold text-ink">{{ $inq->couple_name }}</strong>
                            <x-ws.badge :tone="$tone">{{ $statusText }}</x-ws.badge>
                        </div>
                        <p class="mt-0.5 text-[10.5px] font-mono text-muted">
                            {{ $inq->reference_code ?: 'WS-INQ-#'.$inq->id }}
                            @if ($inq->wedding_date)
                                &bull; {{ $inq->wedding_date->format('M d, Y') }}
                            @endif
                        </p>
                        <p class="mt-1.5 line-clamp-2 text-[11.5px] text-muted">
                            {{ $inq->message }}
                        </p>
                    </a>
                @empty
                    <div class="p-8 text-center">
                        <p class="text-[12.5px] font-semibold text-ink">No client conversations yet</p>
                        <p class="mt-1 text-[11.5px] text-muted">Couple messages appear here when they request quotes on your storefront.</p>
                    </div>
                @endforelse
            </div>
        </x-ws.card>

        {{-- Right Column: Selected Couple Dossier & Actions --}}
        <x-ws.card class="p-6">
            @if ($selectedInquiry)
                @php
                    $selBadge = match ($selectedInquiry->status) {
                        'confirmed' => ['label' => 'Confirmed & Date Locked', 'tone' => 'green'],
                        'declined' => ['label' => 'Declined', 'tone' => 'red'],
                        default => ['label' => 'Pending Decision', 'tone' => 'gold'],
                    };
                @endphp
                <div class="flex flex-col justify-between gap-4 border-b border-line/70 pb-5 sm:flex-row sm:items-start">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="font-serif text-[23px] font-bold text-ink">{{ $selectedInquiry->couple_name }}</h2>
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
                    </div>
                </div>

                {{-- Couple Event Metadata Grid --}}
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

                {{-- Couple Initial Message Bubble --}}
                <div class="mt-6 space-y-3">
                    <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Client Message</span>
                    <div class="rounded-2xl rounded-tl-xs border border-line/80 bg-[#fffdfb] p-4 shadow-2xs">
                        <p class="text-[13px] leading-relaxed text-ink whitespace-pre-line">{{ $selectedInquiry->message }}</p>
                        <div class="mt-3 flex flex-wrap items-center gap-3 border-t border-line/60 pt-2.5 text-[11px] text-muted">
                            <span>Email: <strong class="text-ink">{{ $selectedInquiry->email }}</strong></span>
                            <span>&bull; Phone / WhatsApp: <strong class="text-ink">{{ $selectedInquiry->phone }}</strong></span>
                        </div>
                    </div>
                </div>

                {{-- Direct Response Channels --}}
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
                        <a href="mailto:{{ $selectedInquiry->email }}?subject={{ rawurlencode('WeddingSphere Inquiry '.$selectedInquiry->reference_code.' — '.$vendor->business_name) }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[12px] font-semibold text-white transition hover:bg-wine">
                            <x-ws.icon name="mail" :size="14" /> Email Couple
                        </a>
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', (string) $selectedInquiry->phone) }}"
                           class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine-dark">
                            <x-ws.icon name="phone" :size="14" /> Call Client
                        </a>
                    </div>
                </div>
            @else
                <div class="py-16 text-center">
                    <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                        <x-ws.icon name="message" :size="20" />
                    </span>
                    <h2 class="mt-3 font-serif text-[20px] font-bold text-ink">No inquiry selected</h2>
                    <p class="mx-auto mt-1 max-w-[380px] text-[12px] text-muted">
                        Once couples inquire about your packages and wedding dates, you can review full message threads and contact details right here.
                    </p>
                </div>
            @endif
        </x-ws.card>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var search = document.getElementById('clientThreadSearch');
        var rows = Array.prototype.slice.call(document.querySelectorAll('[data-thread-row]'));
        if (!search || rows.length === 0) return;

        search.addEventListener('input', function () {
            var q = (search.value || '').trim().toLowerCase();
            rows.forEach(function (row) {
                var hay = row.getAttribute('data-thread-search') || '';
                row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
            });
        });
    })();
</script>
@endpush
