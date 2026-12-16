@extends('layouts.admin')

@php
    $demo = require resource_path('views/admin/partials/vendor-applications-demo-data.blade.php');

    $applicationSlug = is_string($application ?? null) ? $application : '';
    $vendorApplication = null;

    foreach ($demo['applications'] as $candidate) {
        if ($candidate['id'] === $applicationSlug) {
            $vendorApplication = $candidate;
            break;
        }
    }

    abort_if($vendorApplication === null, 404);

    $statusMeta = $demo['statuses'][$vendorApplication['status']] ?? [
        'label' => ucfirst((string) $vendorApplication['status']),
        'note' => '',
    ];

    $statusStyles = [
        'pending' => ['bg-gold-bg text-gold-ink', 'clipboard-clock'],
        'documents_under_review' => ['bg-chip text-ink', 'file-text'],
        'approved' => ['bg-[#e4efe6] text-[#3b7a52]', 'circle-check'],
        'rejected' => ['bg-[#fddcdc] text-[#b3303f]', 'file-x'],
    ];
    [$statusClass, $statusIcon] = $statusStyles[$vendorApplication['status']] ?? ['bg-chip text-muted', 'file-text'];

    $specialties = is_array($vendorApplication['specialties'] ?? null) ? $vendorApplication['specialties'] : [];
    $samples = is_array($vendorApplication['starter_samples'] ?? null) ? $vendorApplication['starter_samples'] : [];
    $deliverySetup = is_array($vendorApplication['delivery_setup'] ?? null) ? $vendorApplication['delivery_setup'] : [];
    $verificationDoc = is_string($vendorApplication['verification_doc'] ?? null) ? $vendorApplication['verification_doc'] : null;
    $vendorTypeLabels = [
        'portfolio' => 'Portfolio-based',
        'service' => 'Performance & service',
        'rental' => 'Rental',
    ];
    $vendorType = $vendorApplication['vendor_type'] ?? null;
    $vendorTypeLabel = $vendorType ? ($vendorTypeLabels[$vendorType] ?? ucfirst((string) $vendorType)) : null;
@endphp

@section('title', 'Vendor Application Review - ' . $vendorApplication['business_name'] . ' - WeddingSphere Admin')

@section('content')

<div>

    {{-- ============ Local header with three-level breadcrumb ============ --}}
    <section class="rounded-xl border border-line/70 bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <nav aria-label="Breadcrumb" class="flex min-w-0 flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
                <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin</a>
                <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
                <a href="{{ route('admin.vendor-applications') }}" class="transition hover:text-wine">Vendor Applications</a>
                <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
                <strong class="min-w-0 break-words font-semibold text-wine-dark">{{ $vendorApplication['business_name'] }}</strong>
            </nav>

            <a href="{{ route('admin.vendor-applications') }}"
               class="inline-flex h-9 shrink-0 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                <x-admin.icon name="chevron-left" :size="14" class="text-muted" /> Back to Applications
            </a>
        </div>

        <div class="mt-2 flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0 max-w-[720px]">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                    <h1 class="font-serif text-[24px] font-semibold leading-[1.2] text-wine-dark sm:text-[26px]">Vendor Application Review</h1>
                    <span class="inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusClass }}">
                        <x-admin.icon :name="$statusIcon" :size="12" /> {{ $statusMeta['label'] }}
                    </span>
                </div>
                <p class="mt-1.5 text-[12px] leading-relaxed text-muted">Review the vendor's submitted business details and application information before approving, requesting more information, or rejecting.</p>
            </div>
        </div>
    </section>

    <div class="mt-5 grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)] xl:gap-5">

        {{-- ===================== Main column ===================== --}}
        <div class="min-w-0 space-y-4">

            {{-- Business overview --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-label="Business overview">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative inline-flex size-14 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br {{ $vendorApplication['tint'] }}">
                        <img src="{{ asset($vendorApplication['image']) }}" alt="" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-serif text-[19px] font-semibold leading-tight text-wine-dark">{{ $vendorApplication['business_name'] }}</h2>
                        <p class="mt-1 text-[11.5px] leading-relaxed text-muted">{{ $vendorApplication['headline'] }}</p>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-2.5 py-1 text-[9.5px] font-semibold text-ink">
                                <x-admin.icon name="shapes" :size="11" class="text-wine" /> {{ $vendorApplication['category'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-semibold text-muted">
                                <x-admin.icon name="map-pin" :size="11" class="text-gold-ink" /> {{ $vendorApplication['district'] }} &middot; {{ $vendorApplication['location'] }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-semibold text-muted">
                                <x-admin.icon name="user" :size="11" class="text-muted" /> Owner: {{ $vendorApplication['owner'] }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Business information --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="businessInfoTitle">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="businessInfoTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Business Information</h2>
                    <span class="text-[10px] font-medium text-muted">Submitted details only</span>
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3.5 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Owner / primary contact</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $vendorApplication['owner'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Business category</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $vendorApplication['category'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">District</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $vendorApplication['district'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Location / coverage</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $vendorApplication['location'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Vendor type</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if ($vendorTypeLabel)
                                {{ $vendorTypeLabel }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Business registration no.</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (! empty($vendorApplication['business_registration_no']))
                                {{ $vendorApplication['business_registration_no'] }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Contact email</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (! empty($vendorApplication['contact_email']))
                                {{ $vendorApplication['contact_email'] }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Contact phone</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (! empty($vendorApplication['contact_phone']))
                                {{ $vendorApplication['contact_phone'] }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Starting price</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (isset($vendorApplication['starting_price']) && $vendorApplication['starting_price'] !== '')
                                LKR {{ number_format((float) $vendorApplication['starting_price'], 2) }}
                                @if (! empty($vendorApplication['price_note']))
                                    <span class="block text-[9.5px] font-normal text-muted">{{ $vendorApplication['price_note'] }}</span>
                                @endif
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Business profile --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="businessProfileTitle">
                <h2 id="businessProfileTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Business Profile</h2>

                <div class="mt-3.5">
                    <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Business description</p>
                    @if (! empty($vendorApplication['description']))
                        <p class="mt-1.5 text-[11.5px] leading-relaxed text-ink">{{ $vendorApplication['description'] }}</p>
                    @else
                        <p class="mt-1.5 text-[11px] text-muted-2">Not provided</p>
                    @endif
                </div>

                <div class="mt-4 border-t border-line/60 pt-3.5">
                    <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Specialties</p>
                    @if (count($specialties))
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            @foreach ($specialties as $specialty)
                                <span class="rounded-full bg-chip px-2.5 py-1 text-[9.5px] font-medium text-ink">{{ $specialty }}</span>
                            @endforeach
                        </div>
                    @else
                        <p class="mt-1.5 text-[11px] text-muted-2">Not provided</p>
                    @endif
                </div>

                @if (! empty($vendorApplication['service_specs']))
                    <div class="mt-4 border-t border-line/60 pt-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Service details</p>
                        <p class="mt-1.5 text-[11.5px] leading-relaxed text-ink">{{ $vendorApplication['service_specs'] }}</p>
                    </div>
                @endif

                @if (count($deliverySetup))
                    <div class="mt-4 border-t border-line/60 pt-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Delivery &amp; setup</p>
                        <dl class="mt-2 grid gap-x-6 gap-y-2.5 sm:grid-cols-2">
                            <div>
                                <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Delivery available</dt>
                                <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ ! empty($deliverySetup['delivery_available']) ? 'Yes' : 'No' }}</dd>
                            </div>
                            <div>
                                <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Setup included</dt>
                                <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ ! empty($deliverySetup['setup_included']) ? 'Yes' : 'No' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endif
            </section>

            {{-- Submitted documents --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="documentsTitle">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <h2 id="documentsTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Submitted Documents</h2>
                    <span class="text-[10px] text-muted">Documents are not verified until review is complete.</span>
                </div>

                {{-- Verification document --}}
                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Verification document</p>
                        <span class="rounded-full bg-chip px-2 py-0.5 text-[9px] font-semibold text-muted">
                            {{ $verificationDoc ? 'Submitted' : 'Not submitted' }}
                        </span>
                    </div>

                    @if ($verificationDoc)
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-field px-3 py-2.5 ring-1 ring-line/60">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-wine"><x-admin.icon name="file-text" :size="15" /></span>
                                <div class="min-w-0">
                                    <p class="truncate text-[11px] font-semibold text-ink">{{ basename($verificationDoc) }}</p>
                                    <p class="mt-0.5 text-[9.5px] text-muted">Verification document</p>
                                </div>
                            </div>
                            <a href="{{ asset('storage/' . ltrim($verificationDoc, '/')) }}" target="_blank" rel="noopener"
                               class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md bg-white px-3 text-[10.5px] font-semibold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                                View <x-admin.icon name="external-link" :size="12" />
                            </a>
                        </div>
                    @else
                        <div class="mt-2 flex items-start gap-3 rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-muted"><x-admin.icon name="file-text" :size="15" /></span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-ink">No verification document has been submitted yet.</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-muted">No business registration or identity document is attached to this application.</p>
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Starter samples / portfolio --}}
                <div class="mt-4 border-t border-line/60 pt-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Starter samples / portfolio</p>
                        <span class="rounded-full bg-chip px-2 py-0.5 text-[9px] font-semibold text-muted">
                            {{ count($samples) ? count($samples) . ' uploaded' : 'Not submitted' }}
                        </span>
                    </div>

                    @if (count($samples))
                        <div class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                            @foreach ($samples as $sample)
                                <a href="{{ asset('storage/' . ltrim($sample, '/')) }}" target="_blank" rel="noopener"
                                   class="group block overflow-hidden rounded-lg bg-chip ring-1 ring-line/60">
                                    <img src="{{ asset('storage/' . ltrim($sample, '/')) }}"
                                         alt="Starter sample {{ $loop->iteration }} for {{ $vendorApplication['business_name'] }}"
                                         loading="lazy" class="aspect-[4/3] w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                                </a>
                            @endforeach
                        </div>
                    @else
                        <div class="mt-2 flex items-start gap-3 rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-muted"><x-admin.icon name="images" :size="15" /></span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-ink">No starter samples have been submitted yet.</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-muted">Portfolio images or sample work uploaded with the application will appear here.</p>
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Application information --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="applicationInfoTitle">
                <h2 id="applicationInfoTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Application Information</h2>

                <dl class="mt-4 grid gap-x-6 gap-y-3.5 sm:grid-cols-3">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Submitted</dt>
                        <dd class="mt-1 text-[11px] font-medium leading-snug text-ink">
                            {{ $vendorApplication['submitted_label'] }}
                            <span class="font-normal text-muted-2">({{ $vendorApplication['submitted_ago'] }})</span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Verification status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusClass }}">
                                <x-admin.icon :name="$statusIcon" :size="12" /> {{ $statusMeta['label'] }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Terms acceptance</dt>
                        <dd class="mt-1 text-[11px] font-medium leading-snug text-ink">
                            @if (! empty($vendorApplication['terms_accepted_at']))
                                {{ $vendorApplication['terms_accepted_at'] }}
                            @else
                                <span class="font-normal text-muted-2">Not recorded</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>
        </div>

        {{-- ===================== Side column ===================== --}}
        <aside class="min-w-0 space-y-4" aria-label="Application review panel">

            {{-- Status and decision actions --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="decisionTitle">
                <h2 id="decisionTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Review Decision</h2>

                <div class="mt-3 flex items-start gap-2.5">
                    <span class="mt-0.5 inline-flex size-7 shrink-0 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="clipboard-clock" :size="14" /></span>
                    <div class="min-w-0">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Current status</p>
                        <span class="mt-1 inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusClass }}">
                            <x-admin.icon :name="$statusIcon" :size="12" /> {{ $statusMeta['label'] }}
                        </span>
                        <p class="mt-1 text-[10px] leading-relaxed text-muted">{{ $statusMeta['note'] }}</p>
                    </div>
                </div>

                <div class="mt-4 rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                    <p class="flex items-start gap-2 text-[10.5px] font-semibold leading-snug text-ink">
                        <x-admin.icon name="shield" :size="14" class="mt-px shrink-0 text-gold-ink" />
                        Approval and activation are separate steps
                    </p>
                    <p class="mt-1.5 pl-[22px] text-[10px] leading-relaxed text-muted">
                        Approving this application moves it to <strong class="font-semibold text-ink">Approved &ndash; Awaiting Activation</strong>. It does not activate the vendor account or publish the vendor publicly; activation is completed separately.
                    </p>
                </div>

                <div class="mt-4 grid gap-2">
                    <button type="button" data-decision-open="approve" data-business="{{ $vendorApplication['business_name'] }}" data-category="{{ $vendorApplication['category'] ?? '' }}" data-district="{{ $vendorApplication['district'] ?? '' }}"
                            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                        <x-admin.icon name="check" :size="14" :stroke="2.5" /> Approve Application
                    </button>
                    <button type="button" data-decision-open="documents" data-business="{{ $vendorApplication['business_name'] }}" data-category="{{ $vendorApplication['category'] ?? '' }}" data-district="{{ $vendorApplication['district'] ?? '' }}"
                            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                        <x-admin.icon name="mail-plus" :size="14" class="text-[#b0701a]" /> Request Additional Documents
                    </button>
                    <button type="button" data-decision-open="reject" data-business="{{ $vendorApplication['business_name'] }}" data-category="{{ $vendorApplication['category'] ?? '' }}" data-district="{{ $vendorApplication['district'] ?? '' }}"
                            class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-white px-3.5 text-[11.5px] font-semibold text-[#b3303f] shadow-[0_1px_2px_rgba(92,19,46,.08)] ring-1 ring-line/70 transition hover:-translate-y-0.5 hover:bg-[#fddcdc] hover:shadow-md">
                        <x-admin.icon name="x" :size="14" /> Reject Application
                    </button>
                </div>
                <p class="mt-2.5 text-center text-[9.5px] leading-relaxed text-muted-2">Preview only &mdash; decisions are not saved until the review workflow is connected.</p>
            </section>

            {{-- Review guidance --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="guidanceTitle">
                <h2 id="guidanceTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Review Guidance</h2>
                <ul class="mt-3 space-y-2.5 text-[10.5px] leading-relaxed text-muted">
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="circle-check" :size="13" class="mt-px shrink-0 text-[#3b7a52]" />
                        Confirm the business name, category and service area match the submitted details.
                    </li>
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="circle-check" :size="13" class="mt-px shrink-0 text-[#3b7a52]" />
                        Check the owner's name and contact details where provided.
                    </li>
                    <li class="flex items-start gap-2">
                        <x-admin.icon name="circle-check" :size="13" class="mt-px shrink-0 text-[#3b7a52]" />
                        Review the verification document and starter samples once they are submitted.
                    </li>
                </ul>
            </section>
        </aside>
    </div>
</div>

@include('admin.partials.vendor-application-decision-popup', [
    'applicationName' => $vendorApplication['business_name'],
    'applicationCategory' => $vendorApplication['category'] ?? null,
    'applicationDistrict' => $vendorApplication['district'] ?? null,
])

@endsection
