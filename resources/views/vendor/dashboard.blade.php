@extends('layouts.app')

@section('title', $vendor->business_name.' - Vendor Portal | WeddingSphere')
@section('mode_badge', 'Vendor Portal')

@section('content')
<section class="pb-16 pt-7 sm:pt-9">
    <div class="ws-container space-y-6">

        @if (session('status'))
            <div role="status" class="flex items-center gap-2 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
                <x-icon name="check" :size="16" /> {{ session('status') }}
            </div>
        @endif

        {{-- Vendor Verification & Activation Status Banner --}}
        @php
            $dashboardApplicationStatus = $application?->status;
            $isActiveAndPublic = $vendor->verification_status === 'approved'
                && $vendor->activation_status === 'active'
                && ($isPubliclyVisible ?? $vendor->isPubliclyVisible());
        @endphp
        @if ($dashboardApplicationStatus === 'rejected')
            <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-[#f5c2c7] bg-[#fde3e3]/75 px-5 py-4 text-[#7a1f28] shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-[#b3303f]">
                        <x-icon name="x" :size="16" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-bold">
                            Your vendor application was not approved.
                        </p>
                        <p class="mt-0.5 text-[11px] opacity-90">
                            Your storefront is not publicly listed. Please contact WeddingSphere support if you need more information.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-white/85 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-[#b3303f]">
                    Not Approved
                </span>
            </div>
        @elseif ($dashboardApplicationStatus === 'documents_requested')
            <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                        <x-icon name="file-text" :size="16" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-bold">
                            Additional verification documents have been requested for your application.
                        </p>
                        <p class="mt-0.5 text-[11px] opacity-90">
                            Please review the note in the Verification Document section below and upload an updated file.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-white/85 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-gold-ink">
                    Documents Requested
                </span>
            </div>
        @elseif ($isActiveAndPublic)
            <div role="status" class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-success-ink">
                <span class="inline-flex items-center gap-2 text-[12px] font-semibold">
                    <x-icon name="shield-check" :size="16" /> Sphere Verified Artisan — Your storefront is live to couples across Sri Lanka.
                </span>
                <span class="rounded-full bg-white/80 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em]">Active</span>
            </div>
        @elseif ($vendor->verification_status === 'approved')
            <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                        <x-icon name="clock" :size="16" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-bold">
                            Approved – Awaiting Activation
                        </p>
                        <p class="mt-0.5 text-[11px] opacity-90">
                            An administrator still needs to complete the final readiness checks and activate your vendor account before your storefront becomes publicly visible.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-white/85 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-gold-ink">
                    Awaiting Activation
                </span>
            </div>
        @elseif ($vendor->verification_status === 'pending')
            <div role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-gold-ink/20 bg-gold-bg/75 px-5 py-4 text-gold-ink shadow-xs sm:flex-row sm:items-center">
                <div class="flex items-start gap-3">
                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-white/80 text-gold-ink">
                        <x-icon name="clock" :size="16" />
                    </span>
                    <div>
                        <p class="text-[12.5px] font-bold">
                            Your storefront is currently Pending Admin Verification. Complete your portfolio/packages below to speed up approval.
                        </p>
                        <p class="mt-0.5 text-[11px] opacity-90">
                            BR / NIC Submitted: <strong>{{ $vendor->business_registration_no ?: 'Pending' }}</strong> &bull; Typical review time: 24–48 business hours.
                        </p>
                    </div>
                </div>
                <span class="inline-flex w-fit shrink-0 items-center rounded-full bg-white/85 px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-gold-ink">
                    Pending Review
                </span>
            </div>
        @endif

        {{-- Storefront Summary Header --}}
        <div class="flex flex-col justify-between gap-5 rounded-2xl border border-line/70 bg-white p-6 shadow-[0_12px_32px_rgba(92,19,46,.07)] lg:flex-row lg:items-center">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-3 py-1 text-[10px] font-bold uppercase tracking-[.06em] text-wine-dark">
                        {{ $classification['label'] }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-bg-soft px-2.5 py-1 text-[10.5px] font-medium text-muted">
                        {{ $categoryLabel }}
                    </span>
                </div>

                <h1 class="mt-3 font-serif text-[28px] font-bold leading-tight text-ink sm:text-[32px]">
                    {{ $vendor->business_name }}
                </h1>
                <p class="mt-1 text-[12.5px] text-muted">
                    Managed by <strong class="font-semibold text-ink">{{ $user->name }}</strong>
                    &bull; <span class="inline-flex items-center gap-1"><x-icon name="map-pin" :size="12" /> {{ ucfirst(str_replace('-', ' ', $vendor->location)) }}</span>
                    &bull; Starting from <strong class="font-semibold text-wine-dark">LKR {{ number_format((float) $vendor->starting_price) }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('vendors.explore') }}" class="btn btn-soft w-auto px-4">
                    <x-icon name="compass" :size="14" /> Public Directory
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-primary w-auto px-4">
                        <x-icon name="log-out" :size="14" /> Sign Out
                    </button>
                </form>
            </div>
        </div>

        {{-- Verification Document (private upload & status summary) --}}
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
            <section aria-labelledby="verification-document-heading" class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.06)]">
                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex size-9 shrink-0 items-center justify-center rounded-xl bg-chip text-wine">
                            <x-icon name="file-text" :size="17" />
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
                                <x-icon name="upload" :size="14" />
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

        {{-- Incoming Couple Booking Inquiries (live from vendor_inquiries table) --}}
        <section aria-labelledby="incoming-inquiries-heading" class="rounded-2xl border border-line/70 bg-white p-6 shadow-[0_10px_28px_rgba(92,19,46,.06)]">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div>
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">Live Database Inbox</span>
                    <h2 id="incoming-inquiries-heading" class="mt-1 font-serif text-[22px] font-bold text-ink">
                        Incoming Booking Inquiries
                    </h2>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                    <span class="rounded-full bg-gold-bg px-3 py-1 text-gold-ink">{{ $inquiryStats['new'] }} Pending</span>
                    <span class="rounded-full bg-success-bg px-3 py-1 text-success-ink">{{ $inquiryStats['confirmed'] }} Confirmed</span>
                    <span class="rounded-full bg-bg-soft px-3 py-1 text-muted">{{ $inquiryStats['total'] }} Total</span>
                </div>
            </div>

            @if ($inquiries->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-line bg-[#fbf8f6] px-5 py-8 text-center">
                    <p class="text-[13px] font-semibold text-ink">No booking inquiries received yet</p>
                    <p class="mt-1 text-[12px] text-muted">
                        When couples submit the booking form on your public Vendor Profile page, their request will appear here immediately.
                    </p>
                </div>
            @else
                <div class="mt-5 space-y-3.5">
                    @foreach ($inquiries as $inquiry)
                        @php
                            $badge = match ($inquiry->status) {
                                'confirmed' => ['label' => 'Confirmed & Date Locked', 'cls' => 'bg-success-bg text-success-ink'],
                                'declined' => ['label' => 'Declined', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
                                default => ['label' => 'New Inquiry', 'cls' => 'bg-gold-bg text-gold-ink'],
                            };
                        @endphp
                        <article class="rounded-xl border border-line/80 bg-[#fffdfb] p-4 transition hover:border-wine/30">
                            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-start">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded bg-chip px-2 py-0.5 font-mono text-[10.5px] font-bold text-wine-dark">
                                            {{ $inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->id }}
                                        </span>
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $badge['cls'] }}">
                                            {{ $badge['label'] }}
                                        </span>
                                        @if ($ownedVendorsCount > 1 && $inquiry->vendor)
                                            <a href="{{ route('vendors.show', $inquiry->vendor) }}"
                                               class="text-[11px] font-semibold text-wine underline-offset-2 hover:underline">
                                                {{ $inquiry->vendor->business_name }}
                                            </a>
                                        @endif
                                        <span class="text-[11px] text-muted-2">
                                            &bull; Received {{ $inquiry->created_at?->diffForHumans() }}
                                        </span>
                                    </div>

                                    <div>
                                        <h3 class="text-[15px] font-bold text-ink">{{ $inquiry->couple_name }}</h3>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11.5px] text-muted">
                                            <span>{{ $inquiry->email }}</span>
                                            <span>&bull; {{ $inquiry->phone }}</span>
                                            @if ($inquiry->wedding_date)
                                                <span class="font-semibold text-ink">&bull; Date: {{ $inquiry->wedding_date->format('M d, Y') }}</span>
                                            @endif
                                            @if ($inquiry->event_venue)
                                                <span>&bull; Venue: {{ $inquiry->event_venue }}</span>
                                            @endif
                                        </p>
                                    </div>

                                    <p class="rounded-lg bg-[#fbf8f6] px-3 py-2 text-[12px] leading-relaxed text-[#4a3a3f]">
                                        &ldquo;{{ $inquiry->message }}&rdquo;
                                    </p>
                                </div>

                                <div class="flex shrink-0 flex-col justify-between gap-3 border-t border-line/60 pt-3 lg:w-[240px] lg:border-l lg:border-t-0 lg:pl-4 lg:pt-0">
                                    <div class="text-[11.5px]">
                                        <span class="block text-[9.5px] font-bold uppercase tracking-[.06em] text-muted-2">Requested Package</span>
                                        <strong class="mt-0.5 block font-semibold text-ink">
                                            {{ $inquiry->package_name ?: ($inquiry->package_tier ? $inquiry->package_tier.' Package' : 'Signature Package') }}
                                        </strong>
                                        @if ($inquiry->package_price !== null)
                                            <p class="mt-1 font-serif text-[16px] font-bold text-wine-dark">
                                                LKR {{ number_format((float) $inquiry->package_price) }}
                                            </p>
                                            <p class="text-[10.5px] text-muted">
                                                20% Escrow Deposit: LKR {{ number_format((float) $inquiry->deposit_amount) }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($inquiry->status !== 'confirmed')
                                            <form method="POST" action="{{ route('vendor.inquiries.update', $inquiry) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="confirmed">
                                                <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg bg-wine-dark px-3 text-[11px] font-semibold text-white transition hover:bg-wine">
                                                    <x-icon name="check" :size="12" /> Confirm &amp; Lock Date
                                                </button>
                                            </form>
                                        @endif

                                        @if ($inquiry->status !== 'declined')
                                            <form method="POST" action="{{ route('vendor.inquiries.update', $inquiry) }}">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="declined">
                                                <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-lg border border-line bg-white px-3 text-[11px] font-semibold text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f]">
                                                    Decline
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Classification-Specific Modules Grid --}}
        <div>
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80">{{ $classification['label'] }} Suite</span>
                    <h2 class="mt-1 font-serif text-[22px] font-bold text-ink">Your Storefront Modules</h2>
                </div>
                <span class="text-[11px] text-muted">{{ count($modules) }} modules enabled for <code class="rounded bg-chip px-1.5 py-0.5 text-wine-dark">{{ $vendor->vendor_type }}</code></span>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($modules as $module)
                    <article class="flex flex-col rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)] transition hover:-translate-y-0.5 hover:shadow-[0_14px_32px_rgba(92,19,46,.1)]">
                        <div class="flex items-center justify-between">
                            <span class="inline-flex size-10 items-center justify-center rounded-xl bg-chip text-wine">
                                <x-icon :name="$module['icon']" :size="18" />
                            </span>
                            <span class="rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">
                                {{ $module['badge'] }}
                            </span>
                        </div>
                        <h3 class="mt-4 text-[15px] font-bold text-ink">{{ $module['title'] }}</h3>
                        <p class="mt-1.5 flex-1 text-[12px] leading-relaxed text-muted">{{ $module['desc'] }}</p>
                        <div class="mt-4 border-t border-line/60 pt-3">
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-wine-dark">
                                Ready to configure <x-icon name="arrow-right" :size="11" />
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>

        {{-- Submitted Onboarding Snapshot --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            <div class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)]">
                <h3 class="font-serif text-[18px] font-bold text-ink">Submitted Storefront Pitch</h3>
                <p class="mt-2 text-[12.5px] leading-relaxed text-muted">{{ $vendor->description }}</p>

                @if (! empty($vendor->specialties))
                    <div class="mt-4 flex flex-wrap gap-1.5">
                        @foreach ($vendor->specialties as $tag)
                            <span class="rounded-full bg-chip px-2.5 py-1 text-[10.5px] font-semibold text-wine-dark">{{ $tag }}</span>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-line/70 bg-white p-5 shadow-[0_8px_24px_rgba(92,19,46,.05)]">
                @if ($vendor->vendor_type === 'portfolio')
                    <h3 class="font-serif text-[18px] font-bold text-ink">Starter Work Samples</h3>
                    @if (! empty($vendor->starter_samples))
                        <div class="mt-3 grid grid-cols-3 gap-2.5 sm:grid-cols-5">
                            @foreach ($vendor->starter_samples as $path)
                                <img src="{{ asset('storage/'.$path) }}" alt="Starter sample"
                                     class="aspect-square w-full rounded-lg border border-line object-cover">
                            @endforeach
                        </div>
                    @else
                        <p class="mt-2 text-[12px] text-muted">No starter images uploaded yet. Upload your full gallery in Portfolio / Gallery to speed up admin verification.</p>
                    @endif
                @elseif ($vendor->vendor_type === 'service')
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
            </div>
        </div>
    </div>
</section>
@endsection
