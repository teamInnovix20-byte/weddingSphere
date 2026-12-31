@extends('layouts.vendor-dashboard')

@section('title', $vendor->business_name.' — Vendor Portal | WeddingSphere')
@section('nav', 'Overview / Dashboard')

@section('content')
@php
    $firstName = explode(' ', trim($user->name ?: 'Partner'))[0];
    $dashboardApplicationStatus = $application?->status;
    $isActiveAndPublic = $vendor->verification_status === 'approved'
        && $vendor->activation_status === 'active'
        && ($isPubliclyVisible ?? $vendor->isPubliclyVisible());

    $formattedEscrow = $escrowRevenue >= 1000000
        ? 'LKR '.number_format($escrowRevenue / 1000000, 2).'M'
        : 'LKR '.number_format($escrowRevenue);

    $locationTitle = ucfirst(str_replace('-', ' ', (string) $vendor->location));
    $daysInMonth = $calendarMonth->daysInMonth;
    $startOffset = ($calendarMonth->dayOfWeekIso - 1); // Monday = 0
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-dashboard-app">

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

    {{-- Vendor Verification & Activation Status Banner --}}
    @if ($dashboardApplicationStatus === 'rejected')
        <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-[#f5c2c7] bg-[#fde3e3]/75 px-5 py-4 text-[#7a1f28] shadow-xs sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-[#b3303f]">
                    <x-ws.icon name="x" :size="16" />
                </span>
                <div>
                    <p class="text-[12.5px] font-bold">Your vendor application was not approved.</p>
                    <p class="mt-0.5 text-[11px] opacity-90">Your storefront is not publicly listed. Please contact WeddingSphere support if you need more information.</p>
                </div>
            </div>
            <x-ws.badge tone="red">Not Approved</x-ws.badge>
        </div>
    @elseif ($dashboardApplicationStatus === 'documents_requested')
        <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                    <x-ws.icon name="file-text" :size="16" />
                </span>
                <div>
                    <p class="text-[12.5px] font-bold">Additional verification documents have been requested for your application.</p>
                    <p class="mt-0.5 text-[11px] opacity-90">Please review the note in the Verification Document section below and upload an updated file.</p>
                </div>
            </div>
            <x-ws.badge tone="gold">Documents Requested</x-ws.badge>
        </div>
    @elseif ($isActiveAndPublic)
        <div role="status" class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-success-ink">
            <span class="inline-flex items-center gap-2 text-[12px] font-semibold">
                <x-ws.icon name="shield-check" :size="16" /> Sphere Verified Artisan — Your storefront is live to couples across Sri Lanka.
            </span>
            <x-ws.badge tone="green">Active</x-ws.badge>
        </div>
    @elseif ($vendor->verification_status === 'approved')
        <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                    <x-ws.icon name="clock" :size="16" />
                </span>
                <div>
                    <p class="text-[12.5px] font-bold">Approved – Awaiting Activation</p>
                    <p class="mt-0.5 text-[11px] opacity-90">An administrator still needs to complete the final readiness checks and activate your vendor account before your storefront becomes publicly visible.</p>
                </div>
            </div>
            <x-ws.badge tone="gold">Awaiting Activation</x-ws.badge>
        </div>
    @elseif ($vendor->verification_status === 'pending')
        <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
            <div class="flex items-start gap-3">
                <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                    <x-ws.icon name="clock" :size="16" />
                </span>
                <div>
                    <p class="text-[12.5px] font-bold">Your storefront is currently Pending Admin Verification. Complete your portfolio/packages below to speed up approval.</p>
                    <p class="mt-0.5 text-[11px] opacity-90">
                        BR / NIC Submitted: <strong>{{ $vendor->business_registration_no ?: 'Pending' }}</strong> &bull; Typical review time: 24–48 business hours.
                    </p>
                </div>
            </div>
            <x-ws.badge tone="gold">Pending Review</x-ws.badge>
        </div>
    @endif

    {{-- ================================================================
         1. WELCOME HERO + PROFILE STRENGTH CARD (matching Figma screenshot)
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.badge tone="gold" icon="badge-check">
                        {{ $isActiveAndPublic ? 'Verified Artisan Partner' : $classification['label'] }} &bull; {{ $locationTitle }}
                    </x-ws.badge>
                    <x-ws.badge tone="green" dot>
                        Bookings Open for {{ now()->year }}/{{ now()->addYear()->year }}
                    </x-ws.badge>
                </div>

                <h1 class="mt-3 font-serif text-[30px] font-semibold leading-tight tracking-tight text-ink sm:text-[34px]">
                    Welcome back, {{ $firstName }}
                </h1>
                <p class="mt-1 text-[12.5px] text-muted">
                    {{ $vendor->business_name }} &bull; {{ $categoryLabel }} &bull; Starting from <strong class="font-semibold text-wine-dark">LKR {{ number_format((float) $vendor->starting_price) }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-ws.btn variant="primary" size="md" href="{{ route('vendor.packages') }}" icon="plus">
                    Create Package
                </x-ws.btn>
                <x-ws.btn variant="gold" size="md" href="{{ route('vendor.calendar') }}" icon="calendar">
                    Block Dates
                </x-ws.btn>
                <x-ws.btn variant="outline" size="md" href="{{ $isActiveAndPublic ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="external-link">
                    View Storefront
                </x-ws.btn>
            </div>
        </div>

        {{-- Profile Strength Bar --}}
        <div class="mt-5 rounded-xl border border-line/70 bg-bg-soft/75 p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex size-8 items-center justify-center rounded-full bg-wine text-[11px] font-bold text-white">
                        {{ $profileStrength }}%
                    </span>
                    <p class="text-[12px] text-ink">
                        <strong class="font-bold">Artisan Profile Strength: {{ $profileStrength >= 80 ? 'Impressive' : 'In Progress' }}</strong>
                        <span class="text-muted">&mdash; Complete all storefront readiness checks to maximize couple booking requests.</span>
                    </p>
                </div>
                <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">
                    {{ $isActiveAndPublic ? 'High Visibility Status Active' : 'Storefront Onboarding' }}
                </span>
            </div>

            <div class="mt-3">
                <x-ws.progress :value="$profileStrength" tone="wine" />
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-2">
                @foreach ($strengthChecks as $check)
                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[10.5px] font-semibold
                                 {{ $check['done'] ? 'bg-white text-ink border border-line/80' : 'bg-gold-bg text-gold-ink' }}">
                        <x-ws.icon :name="$check['done'] ? 'circle-check' : 'plus'" :size="12" class="{{ $check['done'] ? 'text-[#2f7544]' : 'text-gold-ink' }}" />
                        {{ $check['label'] }}
                    </span>
                @endforeach
            </div>
        </div>
    </x-ws.card>

    {{-- ================================================================
         2. FIVE KPI STAT CARDS
         ================================================================ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
<<<<<<< HEAD
        <x-ws.stat-card label="Action Required" value="{{ str_pad((string) ($bookingStats['action_required'] ?? (($bookingStats['pending'] ?? 0) + ($bookingStats['deposit_paid'] ?? 0))), 2, '0', STR_PAD_LEFT) }}" icon="calendar-check" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Pending Booking Requests</p>
            <p class="mt-0.5 text-[10.5px] text-muted">SLA countdown: &lt;24h decision</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Full Season" value="{{ str_pad((string) ($bookingStats['confirmed'] ?? 0), 2, '0', STR_PAD_LEFT) }}" icon="rings" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Confirmed Nuptials</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">{{ $bookingStats['total'] ?? 0 }} total booking requests received</p>
=======
        <x-ws.stat-card label="Action Required" value="{{ str_pad((string) ($inquiryStats['new'] + ($bookingStats['pending'] ?? 0)), 2, '0', STR_PAD_LEFT) }}" icon="calendar-check" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Pending Requests & Inquiries</p>
            <p class="mt-0.5 text-[10.5px] text-muted">SLA countdown: &lt;24h decision</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Full Season" value="{{ str_pad((string) ($inquiryStats['confirmed'] + ($bookingStats['confirmed'] ?? 0)), 2, '0', STR_PAD_LEFT) }}" icon="rings" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Confirmed Nuptials</p>
            <p class="mt-0.5 text-[10.5px] text-[#2f7544]">{{ $inquiryStats['total'] + ($bookingStats['total'] ?? 0) }} total requests received</p>
>>>>>>> main
        </x-ws.stat-card>

        <x-ws.stat-card label="Immediate Ops" value="{{ str_pad((string) $upcomingThirtyDays, 2, '0', STR_PAD_LEFT) }}" icon="clock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Next 30 Days</p>
            <p class="mt-0.5 text-[10.5px] text-muted">{{ $totalBlockedCount }} blocked calendar dates</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Secured Revenue" value="{{ $formattedEscrow }}" icon="lock" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Escrow Earnings</p>
            <p class="mt-0.5 text-[10.5px] text-muted">20% confirmed deposits</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Artisan Score" value="{{ number_format((float) $vendor->rating, 2) }}" suffix="({{ $vendor->reviews_count }} couples)" icon="star" iconTone="gold">
            <div class="mt-1.5 flex items-center gap-1 text-[#d29b1f]">
                @for ($i = 0; $i < 5; $i++)
                    <x-ws.icon name="star" :size="11" class="fill-current" />
                @endfor
            </div>
            <p class="mt-1 text-[10.5px] text-muted">100% Poruwa Punctuality</p>
        </x-ws.stat-card>
    </div>

    @if (($vendorBookingRequests ?? collect())->isNotEmpty())
        @include('vendor.partials.booking-requests')
    @endif

    {{-- ================================================================
         3. VERIFICATION DOCUMENT (PRIVATE UPLOAD & STATUS SUMMARY)
         ================================================================ --}}
    @if ($application)
        @php
            $canUploadDocument = in_array($application->status, ['pending', 'documents_requested'], true);
            $docStatusMeta = match ($latestDocument?->review_status) {
                'accepted' => ['label' => 'Accepted', 'cls' => 'bg-success-bg text-success-ink'],
                'changes_requested' => ['label' => 'Replacement Requested', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
                'submitted' => ['label' => 'Submitted', 'cls' => 'bg-gold-bg text-gold-ink'],
                'superseded' => ['label' => 'Superseded', 'cls' => 'bg-chip text-muted'],
                default => ['label' => 'Not Uploaded', 'cls' => 'bg-chip text-muted'],
            };
            $applicationStatusLabel = $application->statusLabel();
            $documentErrors = $errors->get('verification_doc')
                ?: ($errors->get('status')
                    ?: ($errors->get('note') ?: $errors->get('document_type')));
        @endphp
        <section aria-labelledby="verification-document-heading" class="rounded-2xl border border-line/70 bg-white p-6 shadow-2xs">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-chip text-wine">
                        <x-ws.icon name="file-text" :size="17" />
                    </span>
                    <div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">Private Verification Record</span>
                        <h2 id="verification-document-heading" class="mt-0.5 font-serif text-[20px] font-bold text-ink">
                            Verification Document
                        </h2>
                        <p class="mt-0.5 text-[11.5px] text-muted">
                            Stored privately for administrator review only. Never published on your public storefront.
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <span class="rounded-full px-3 py-1 {{ $docStatusMeta['cls'] }}">
                        {{ $docStatusMeta['label'] }}
                    </span>
                    @if ($latestDocument)
                        <span class="rounded-full bg-bg-soft px-3 py-1 text-muted">
                            Version {{ $latestDocument->version }}
                        </span>
                    @endif
                </div>
            </div>

            @if (filled($documentRequestNote ?? null))
                <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3]/60 px-4 py-3 text-[12px] text-[#7a1f28]">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-[10.5px] font-bold uppercase tracking-[.06em] text-[#b3303f]">
                            Administrator Review Note
                        </p>
                        @if ($documentRequestAt ?? null)
                            <span class="text-[10.5px] font-medium text-[#b3303f]/80">
                                Requested {{ $documentRequestAt->format('M j, Y') }}
                            </span>
                        @endif
                    </div>
                    <p class="mt-1 whitespace-pre-line break-words leading-relaxed">{{ $documentRequestNote }}</p>
                </div>
            @elseif ($application->status === 'pending' && $latestDocument && $latestDocument->review_status === 'submitted')
                <div role="status" class="mt-4 rounded-xl border border-gold-ink/20 bg-gold-bg/50 px-4 py-3 text-[12px] text-gold-ink">
                    <p class="text-[10.5px] font-bold uppercase tracking-[.06em]">
                        Awaiting Administrator Review
                    </p>
                    <p class="mt-1 leading-relaxed">
                        Your latest verification document (Version {{ $latestDocument->version }}) has been submitted and is awaiting administrator review.
                    </p>
                </div>
            @endif

            @if ($documentErrors)
                <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[12px] font-medium text-[#b3303f]">
                    {{ $documentErrors[0] }}
                </div>
            @endif

            @if ($canUploadDocument)
                <form method="POST"
                      action="{{ route('vendor.application.documents.store', $application) }}"
                      enctype="multipart/form-data"
                      class="mt-4 rounded-xl border border-line/70 bg-[#fffdfb] p-4">
                    @csrf
                    <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
                        <div>
                            <label for="verification_doc" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted">
                                {{ $latestDocument ? 'Upload Replacement Document' : 'Upload Verification Document' }}
                            </label>
                            <input id="verification_doc"
                                   name="verification_doc"
                                   type="file"
                                   required
                                   accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                   class="mt-1.5 block w-full cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-3 file:py-1.5 file:text-[11px] file:font-semibold file:text-wine-dark hover:file:bg-[#ebd9d7]">
                            <p class="mt-1 text-[10.5px] text-muted">
                                Accepted formats: PDF, JPG, JPEG, or PNG. Maximum size: 5 MB.
                            </p>
                        </div>

                        <div>
                            <label for="verification_doc_note" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted">
                                Note (optional)
                            </label>
                            <textarea id="verification_doc_note"
                                      name="note"
                                      rows="1"
                                      maxlength="2000"
                                      placeholder="Optional note about this upload."
                                      class="mt-1.5 block w-full rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine/40 focus:ring-2 focus:ring-wine/10">{{ old('note') }}</textarea>
                            @if ($errors->has('note'))
                                <p class="mt-1 text-[11px] text-[#b3303f]">{{ $errors->first('note') }}</p>
                            @endif
                        </div>

                        <button type="submit"
                                class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[12px] font-semibold text-white transition hover:bg-wine">
                            <x-ws.icon name="upload" :size="14" />
                            {{ $latestDocument ? 'Upload Replacement' : 'Upload Document' }}
                        </button>
                    </div>
                </form>
            @else
                <div class="mt-4 rounded-xl border border-line/70 bg-[#fbf8f6] px-4 py-3 text-[12px] text-muted">
                    Document uploads are closed because your application status is <strong class="font-semibold text-ink">{{ $applicationStatusLabel }}</strong>.
                </div>
            @endif
        </section>
    @endif

    {{-- ================================================================
         4. BALANCED 2-COLUMN WORKSPACE OVERVIEW
         ================================================================ --}}
    <div class="grid grid-cols-1 items-stretch gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">

        {{-- LEFT COLUMN: Compact Booking Requests Snapshot + Activity Summary --}}
        <div class="flex flex-col gap-6">
            {{-- Compact Booking Requests Preview (Full list lives on /vendor/bookings) --}}
            @php
                $previewPriority = [
                    \App\Models\Booking::STATUS_PENDING_APPROVAL => 0,
                    \App\Models\Booking::STATUS_DEPOSIT_PAID => 1,
                    \App\Models\Booking::STATUS_ACCEPTED => 2,
                    \App\Models\Booking::STATUS_CONFIRMED => 3,
                ];
                $previewRequests = ($vendorBookingRequests ?? collect())
                    ->sortBy(fn ($b) => $previewPriority[$b->status] ?? 4)
                    ->take(2);
            @endphp
            <x-ws.card class="flex flex-1 flex-col p-6" aria-labelledby="booking-requests-preview-heading">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 id="booking-requests-preview-heading" class="font-serif text-[20px] font-bold text-ink">
                            Booking Requests
                        </h2>
                        <x-ws.badge tone="wine">{{ $bookingStats['pending_total'] ?? 0 }} Pending</x-ws.badge>
                    </div>
                    <a href="{{ route('vendor.bookings') }}"
                       class="text-[11.5px] font-semibold text-wine-dark hover:text-wine hover:underline">
                        View All ({{ $bookingStats['total'] ?? 0 }}) &rarr;
                    </a>
                </div>

                @if ($previewRequests->isEmpty())
                    <div class="mt-5 flex flex-1 flex-col items-center justify-center rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-8 text-center">
                        <p class="text-[13px] font-semibold text-ink">No booking requests received yet</p>
                        <p class="mt-1 max-w-[360px] text-[12px] text-muted">
                            When couples send a booking request on your public storefront, it appears here and in Booking Requests.
                        </p>
                        <x-ws.btn variant="outline" size="sm" href="{{ route('vendor.bookings') }}" class="mt-4">
                            Open Booking Requests
                        </x-ws.btn>
                    </div>
                @else
                    <div class="mt-4 space-y-3">
                        @foreach ($previewRequests as $req)
                            @php $meta = $req->statusMeta(); @endphp
                            <article class="rounded-xl border border-line/80 bg-[#fffdfb] p-4 transition hover:border-wine/30">
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-[14px] font-bold text-ink">{{ $req->customer_name }}</h3>
                                            <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10px] font-bold text-wine-dark">
                                                {{ $req->reference_code }}
                                            </span>
                                            <x-ws.badge :tone="$meta['tone']" class="normal-case">{{ $meta['label'] }}</x-ws.badge>
                                        </div>
                                        <p class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-muted">
                                            @if ($req->event_date)
                                                <span class="font-semibold text-ink">{{ $req->event_date->format('D, M d, Y') }}</span>
                                            @endif
                                            @if ($req->venue_name)
                                                <span>&bull; {{ $req->venue_name }}</span>
                                            @endif
                                            <span class="font-semibold text-wine-dark">&bull; LKR {{ number_format((float) $req->total_amount) }}</span>
                                        </p>
                                    </div>

                                    <div class="flex shrink-0 flex-wrap items-center gap-1.5">
                                        @if ($req->canBeDecidedByVendor())
                                            <form method="POST" action="{{ route('vendor.booking-requests.accept', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg bg-[#1f5a2c] px-2.5 text-[11px] font-semibold text-white transition hover:bg-[#174621] cursor-pointer">
                                                    Accept Booking
                                                </button>
                                            </form>
                                        @elseif ($req->canBeConfirmedByVendor())
                                            <form method="POST" action="{{ route('vendor.booking-requests.confirm', $req) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg bg-wine-dark px-2.5 text-[11px] font-semibold text-white transition hover:bg-wine cursor-pointer">
                                                    Confirm Booking
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('vendor.bookings') }}#vendor-booking-requests"
                                           class="inline-flex h-8 items-center gap-1 rounded-lg border border-line bg-white px-2.5 text-[11px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark">
                                            Details
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if (($bookingStats['total'] ?? 0) > 2)
                        <p class="mt-3 text-right text-[11px] text-muted">
                            Showing latest 2 of {{ $bookingStats['total'] ?? 0 }} booking requests &bull;
                            <a href="{{ route('vendor.bookings') }}" class="font-semibold text-wine-dark hover:underline">Manage all &rarr;</a>
                        </p>
                    @endif
                @endif
            </x-ws.card>

            {{-- Compact Live Activity & Escrow Snapshot (Full reviews on /vendor/reviews) --}}
            <x-ws.card class="p-6" id="live-activity">
                <div class="flex items-center justify-between">
                    <h2 class="font-serif text-[20px] font-bold text-ink">Live Activity &amp; Escrow Summary</h2>
                    <a href="{{ route('vendor.reviews') }}" class="text-[11px] font-semibold text-wine-dark hover:underline">
                        Reviews &amp; Reputation &rarr;
                    </a>
                </div>

                <div class="mt-4 divide-y divide-line/60">
                    <div class="flex items-start gap-3 py-2.5">
                        <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-success-bg text-success-ink">
                            <x-ws.icon name="wallet" :size="15" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-[12.5px] font-semibold text-ink">SafeHaven&trade; Escrow Protection Active</strong>
                                <span class="text-[10.5px] text-muted-2">Live</span>
                            </div>
                            <p class="mt-0.5 text-[11.5px] text-muted">
                                {{ $formattedEscrow }} in confirmed 20% milestone deposits tracked across {{ $bookingStats['confirmed'] ?? 0 }} booking(s).
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3 pt-2.5">
                        <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-gold-bg text-gold-ink">
                            <x-ws.icon name="message" :size="15" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <strong class="text-[12.5px] font-semibold text-ink">Client Messaging &amp; Reputation</strong>
                                <a href="{{ route('vendor.messages') }}" class="text-[10.5px] font-semibold text-wine-dark hover:underline">Open Messages &rarr;</a>
                            </div>
                            <p class="mt-0.5 text-[11.5px] text-muted">
                                {{ $bookingStats['total'] ?? 0 }} total booking requests &bull; {{ number_format((float) $vendor->rating, 2) }}&#9733; rating ({{ $vendor->reviews_count }} reviews).
                            </p>
                        </div>
                    </div>
                </div>
            </x-ws.card>
        </div>

        {{-- RIGHT COLUMN: Calendar + Active Profile Spotlight (aligned height) --}}
        <div class="flex flex-col gap-6">
            {{-- Master Availability Mini Calendar --}}
            <x-ws.card class="p-5" id="master-availability">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="font-serif text-[19px] font-bold text-ink">Master Availability</h2>
                        <p class="text-[11px] text-muted">{{ $calendarMonth->format('F Y') }} &bull; Peak Auspicious Month</p>
                    </div>
                    <x-ws.badge tone="green" dot>Synced</x-ws.badge>
                </div>

                <div class="mt-4 grid grid-cols-7 gap-1.5 text-center text-[10px] font-bold uppercase text-muted-2">
                    <span>M</span><span>T</span><span>W</span><span>T</span><span>F</span><span>S</span><span>S</span>
                </div>

                <div class="mt-2 grid grid-cols-7 gap-1.5 text-center text-[11.5px] font-semibold">
                    @for ($empty = 0; $empty < $startOffset; $empty++)
                        <span></span>
                    @endfor

                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $iso = $calendarMonth->copy()->day($day)->toDateString();
                            $isBlocked = in_array($iso, $blockedDates, true);
                            $isPendingHold = in_array($iso, $pendingHoldDates, true);
                            $cellCls = $isBlocked
                                ? 'bg-wine-dark text-white shadow-2xs'
                                : ($isPendingHold ? 'bg-gold-bg text-gold-ink' : 'bg-bg-soft/70 text-ink hover:bg-chip');
                        @endphp
                        <span class="flex h-8 items-center justify-center rounded-lg transition {{ $cellCls }}"
                              title="{{ $isBlocked ? 'Confirmed / Blocked Date' : ($isPendingHold ? 'Pending Booking Hold' : 'Open Slot') }}">
                            {{ $day }}
                        </span>
                    @endfor
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 border-t border-line/60 pt-3 text-[10.5px] text-muted">
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                        <span class="inline-flex items-center gap-1.5"><i class="size-2 rounded-full bg-wine-dark"></i> Confirmed / Blocked ({{ count($blockedDates) }})</span>
                        <span class="inline-flex items-center gap-1.5"><i class="size-2 rounded-full bg-gold-ink"></i> Pending Hold ({{ count($pendingHoldDates) }})</span>
                        <span class="inline-flex items-center gap-1.5"><i class="size-2 rounded-full border border-line bg-bg-soft"></i> Open Slot</span>
                    </div>
                    <a href="{{ route('vendor.calendar') }}" class="font-semibold text-wine-dark hover:underline">
                        Open Full Calendar &rarr;
                    </a>
                </div>
            </x-ws.card>

            {{-- Active Profile Spotlight (flex-1 aligns bottom edge cleanly with Left Column) --}}
            <x-ws.card class="flex flex-1 flex-col overflow-hidden">
                <div class="relative min-h-[175px] flex-1 bg-gradient-to-br from-[#a9808a] via-[#7d3b50] to-[#5c132e] p-5 text-white">
                    @if ($vendor->cover_image_url)
                        <img src="{{ $vendor->cover_image_url }}" alt="{{ $vendor->business_name }}" class="absolute inset-0 size-full object-cover">
                    @endif
                    <div class="pointer-events-none absolute inset-0 bg-[linear-gradient(180deg,transparent_25%,rgba(42,26,31,.88)_100%)]"></div>
                    <div class="relative z-10 flex h-full flex-col justify-between gap-4">
                        <div class="flex items-center justify-between">
                            <span class="rounded-full bg-white/20 px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.06em] backdrop-blur-xs">
                                Active Profile Spotlight
                            </span>
                            <a href="{{ $isActiveAndPublic ? route('vendors.show', $vendor) : route('vendors.explore') }}"
                               class="text-[10.5px] font-semibold text-gold-bg hover:underline">
                                Public View &rarr;
                            </a>
                        </div>
                        <div>
                            <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-gold-bg">{{ $categoryLabel }}</span>
                            <h3 class="font-serif text-[19px] font-semibold leading-tight">{{ $vendor->business_name }}</h3>
                            <p class="mt-1 text-[11px] text-white/80">{{ $locationTitle }} &bull; Starting from LKR {{ number_format((float) $vendor->starting_price) }}</p>
                        </div>
                    </div>
                </div>
            </x-ws.card>

            {{-- Submitted Onboarding Snapshot (Service & Rental only; Portfolio uses dedicated Showcase) --}}
            @if ($vendor->vendor_type !== 'portfolio')
                <x-ws.card class="p-5">
                    @if ($vendor->vendor_type === 'service')
                        <h3 class="font-serif text-[18px] font-bold text-ink">Service Style &amp; Capacity</h3>
                        <p class="mt-2 text-[12.5px] text-muted">{{ $vendor->service_specs ?: 'No service capacity notes added yet.' }}</p>
                    @else
                        <h3 class="font-serif text-[18px] font-bold text-ink">Logistics &amp; Rental Setup</h3>
                        <ul class="mt-3 space-y-2 text-[12px] text-ink">
                            <li class="flex items-center gap-2">
                                <x-icon name="truck" :size="14" class="text-wine" />
                                Delivery Available: <strong>{{ ($vendor->delivery_setup['delivery_available'] ?? false) ? 'Yes' : 'No' }}</strong>
                            </li>
                            <li class="flex items-center gap-2">
                                <x-icon name="wrench" :size="14" class="text-wine" />
                                On-Site Setup &amp; Technician Included: <strong>{{ ($vendor->delivery_setup['setup_included'] ?? false) ? 'Yes' : 'No' }}</strong>
                            </li>
                        </ul>
                    @endif

                    <div class="mt-4 border-t border-line/60 pt-3">
                        <p class="text-[11.5px] leading-relaxed text-muted">{{ $vendor->description }}</p>
                        @if (! empty($vendor->specialties))
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($vendor->specialties as $tag)
                                    <span class="rounded-full bg-chip px-2.5 py-1 text-[10px] font-semibold text-wine-dark">{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-ws.card>
            @endif
        </div>
    </div>

    {{-- ================================================================
         5. CLASSIFICATION-SPECIFIC STOREFRONT MODULES (Service & Rental)
         ================================================================ --}}
    @if ($vendor->vendor_type !== 'portfolio')
        <section id="vendor-modules">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">{{ $classification['label'] }} Suite</span>
                    <h2 class="mt-1 font-serif text-[22px] font-bold text-ink">Your Storefront Modules</h2>
                </div>
                <span class="text-[11px] text-muted">{{ count($modules) }} modules enabled for <code class="rounded bg-chip px-1.5 py-0.5 text-wine-dark">{{ $vendor->vendor_type }}</code></span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $module)
                    <x-ws.card hover class="flex flex-col p-5">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-chip text-wine">
                                <x-ws.icon :name="$module['icon']" :size="18" />
                            </span>
                            <span class="rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">
                                {{ $module['badge'] }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-[15px] font-bold text-ink">{{ $module['title'] }}</h3>
                        <p class="mt-1.5 flex-1 text-[12px] leading-relaxed text-muted">{{ $module['desc'] }}</p>
                        <div class="mt-4 border-t border-line/60 pt-3">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-wine-dark">
                                Ready to configure <x-ws.icon name="arrow-right" :size="11" />
                            </span>
                        </div>
                    </x-ws.card>
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
