@extends('layouts.admin')

@php
    $vendor = $application->vendor;
    $submitter = $application->user;
    $ownerAccount = $vendor?->user;

    $businessName = filled($application->business_name)
        ? $application->business_name
        : ($vendor?->business_name ?: 'Untitled application');

    $ownerName = filled($application->owner_name)
        ? $application->owner_name
        : ($submitter?->name ?: ($ownerAccount?->name ?: 'Not provided'));

    $canonicalCategory = \App\Models\Vendor::normalizeCategory($application->category ?: $vendor?->category);
    $categoryLabel = filled($application->category_label)
        ? $application->category_label
        : ($vendor?->category_label ?: ($canonicalCategory
            ? (\App\Models\Vendor::DIRECTORY_CATEGORIES[$canonicalCategory]['label']
                ?? \App\Models\Vendor::allCategoryLabels()[$canonicalCategory]
                ?? 'Uncategorised')
            : 'Uncategorised'));

    $canonicalDistricts = [
        'ampara' => 'Ampara',
        'anuradhapura' => 'Anuradhapura',
        'badulla' => 'Badulla',
        'batticaloa' => 'Batticaloa',
        'colombo' => 'Colombo',
        'galle' => 'Galle',
        'gampaha' => 'Gampaha',
        'hambantota' => 'Hambantota',
        'jaffna' => 'Jaffna',
        'kalutara' => 'Kalutara',
        'kandy' => 'Kandy',
        'kegalle' => 'Kegalle',
        'kilinochchi' => 'Kilinochchi',
        'kurunegala' => 'Kurunegala',
        'mannar' => 'Mannar',
        'matale' => 'Matale',
        'matara' => 'Matara',
        'monaragala' => 'Monaragala',
        'mullaitivu' => 'Mullaitivu',
        'nuwara-eliya' => 'Nuwara Eliya',
        'polonnaruwa' => 'Polonnaruwa',
        'puttalam' => 'Puttalam',
        'ratnapura' => 'Ratnapura',
        'trincomalee' => 'Trincomalee',
        'vavuniya' => 'Vavuniya',
    ];
    $locationKey = $application->location ?: $vendor?->location;
    $normalizedLocationKey = is_string($locationKey) ? strtolower(trim($locationKey)) : null;
    $districtLabel = $normalizedLocationKey
        ? ($canonicalDistricts[$normalizedLocationKey] ?? (\App\Models\Vendor::LOCATIONS[$normalizedLocationKey] ?? ucwords(str_replace('-', ' ', $normalizedLocationKey))))
        : null;
    $coverageLabel = $application->location_label ?: $vendor?->location_label ?: $districtLabel;
    $headline = filled($application->headline) ? $application->headline : null;

    $vendorType = $application->vendor_type ?: $vendor?->vendor_type;
    $vendorTypeLabel = $vendorType
        ? (\App\Models\Vendor::CLASSIFICATIONS[$vendorType]['label']
            ?? ucfirst(str_replace(['-', '_'], ' ', (string) $vendorType)))
        : null;

    $businessRegistrationNo = $vendor?->business_registration_no;
    $contactEmail = $application->contact_email ?: $vendor?->contact_email ?: $submitter?->email;
    $contactPhone = $application->contact_phone ?: $vendor?->contact_phone;
    $startingPrice = $application->starting_price ?? $vendor?->starting_price;
    $priceNote = $application->price_note ?: $vendor?->price_note;
    $description = $application->description ?: $vendor?->description;

    $specialties = is_array($application->specialties) && $application->specialties !== []
        ? $application->specialties
        : (is_array($vendor?->specialties) ? $vendor->specialties : []);
    $specialties = array_values(array_filter(
        $specialties,
        fn ($item): bool => is_string($item) && trim($item) !== ''
    ));

    $serviceSpecs = $application->service_specs ?: $vendor?->service_specs;
    $deliverySetup = is_array($application->delivery_setup) && $application->delivery_setup !== []
        ? $application->delivery_setup
        : (is_array($vendor?->delivery_setup) ? $vendor->delivery_setup : []);

    $latestDocument = $application->documents->sortByDesc('version')->first();
    $verificationDocPath = $vendor?->verification_doc_path;
    $hasVerificationDoc = $latestDocument !== null || filled($verificationDocPath);
    $verificationDocName = $latestDocument?->original_name ?: ($hasVerificationDoc ? 'Verification document' : null);

    $samples = is_array($vendor?->starter_samples) ? $vendor->starter_samples : [];
    $samples = array_values(array_filter(
        $samples,
        fn ($item): bool => is_string($item) && trim($item) !== ''
    ));

    $statusStyles = [
        'pending' => [
            'label' => 'Pending Review',
            'note' => 'Awaiting administrator review',
            'class' => 'bg-gold-bg text-gold-ink',
            'icon' => 'clipboard-clock',
        ],
        'documents_requested' => [
            'label' => 'Documents Requested',
            'note' => 'Waiting for information from the vendor',
            'class' => 'bg-chip text-ink',
            'icon' => 'file-text',
        ],
        'approved' => [
            'label' => 'Approved – Awaiting Activation',
            'note' => 'Not publicly listed until activation is completed separately',
            'class' => 'bg-[#e4efe6] text-[#3b7a52]',
            'icon' => 'circle-check',
        ],
        'rejected' => [
            'label' => 'Rejected / Incomplete',
            'note' => 'Application was not approved',
            'class' => 'bg-[#fddcdc] text-[#b3303f]',
            'icon' => 'file-x',
        ],
    ];
    $statusMeta = $statusStyles[$application->status] ?? [
        'label' => $application->statusLabel(),
        'note' => '',
        'class' => 'bg-chip text-muted',
        'icon' => 'clipboard-clock',
    ];

    $canDecide = in_array($application->status, ['pending', 'documents_requested'], true);
    $events = $application->events
        ->sortBy([['created_at', 'asc'], ['id', 'asc']])
        ->values();

    $submittedLabel = $application->created_at?->format('M j, Y g:i A') ?? 'Unknown';
    $submittedAgo = $application->created_at?->diffForHumans(short: true) ?? '';
    $termsAcceptedAt = $vendor?->terms_accepted_at?->format('M j, Y g:i A');

    $coverImage = null;
    $coverPath = $vendor?->cover_image_path;

    if (is_string($coverPath) && (str_starts_with($coverPath, 'images/') || str_starts_with($coverPath, '/images/'))) {
        $relativeCover = ltrim($coverPath, '/');
        if (file_exists(public_path($relativeCover))) {
            $coverImage = asset($relativeCover);
        }
    }

    if (! $coverImage && $canonicalCategory && ! empty(\App\Models\Vendor::DIRECTORY_CATEGORIES[$canonicalCategory]['image'])) {
        $defaultImage = \App\Models\Vendor::DIRECTORY_CATEGORIES[$canonicalCategory]['image'];
        if (file_exists(public_path($defaultImage))) {
            $coverImage = asset($defaultImage);
        }
    }

    $coverGradient = $canonicalCategory
        ? (\App\Models\Vendor::DIRECTORY_CATEGORIES[$canonicalCategory]['gradient']
            ?? 'linear-gradient(160deg,#ecd2ad 0%,#b98a5c 100%)')
        : 'linear-gradient(160deg,#ecd2ad 0%,#b98a5c 100%)';

    $eventLabels = \App\Models\VendorApplicationEvent::TYPES;
    $eventBadgeClasses = [
        'submitted' => 'bg-chip text-ink',
        'documents_requested' => 'bg-gold-bg text-gold-ink',
        'documents_submitted' => 'bg-chip text-ink',
        'approved' => 'bg-[#e4efe6] text-[#3b7a52]',
        'rejected' => 'bg-[#fddcdc] text-[#b3303f]',
        'activated' => 'bg-[#e4efe6] text-[#3b7a52]',
    ];
@endphp

@section('title', 'Vendor Application Review - ' . $businessName . ' - WeddingSphere Admin')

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
                <strong class="min-w-0 break-words font-semibold text-wine-dark">{{ $businessName }}</strong>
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
                    <span class="inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusMeta['class'] }}">
                        <x-admin.icon :name="$statusMeta['icon']" :size="12" /> {{ $statusMeta['label'] }}
                    </span>
                </div>
                <p class="mt-1.5 text-[12px] leading-relaxed text-muted">Review the vendor's submitted business details and application information before approving, requesting more information, or rejecting.</p>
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

    <div class="mt-5 grid items-start gap-4 xl:grid-cols-[minmax(0,1.75fr)_minmax(0,1fr)] xl:gap-5">

        {{-- ===================== Main column ===================== --}}
        <div class="min-w-0 space-y-4">

            {{-- Business overview --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-label="Business overview">
                <div class="flex min-w-0 items-start gap-4">
                    <span class="relative inline-flex size-14 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br"
                          style="background-image: {{ $coverGradient }}">
                        @if ($coverImage)
                            <img src="{{ $coverImage }}" alt="" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
                        @endif
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-serif text-[19px] font-semibold leading-tight text-wine-dark">{{ $businessName }}</h2>
                        <p class="mt-1 text-[11.5px] leading-relaxed text-muted">{{ $headline ?? $categoryLabel }}</p>
                        <div class="mt-2.5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-chip px-2.5 py-1 text-[9.5px] font-semibold text-ink">
                                <x-admin.icon name="shapes" :size="11" class="text-wine" /> {{ $categoryLabel }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-semibold text-muted">
                                <x-admin.icon name="map-pin" :size="11" class="text-gold-ink" /> {{ $districtLabel ?: 'Not provided' }} &middot; {{ $coverageLabel ?: 'Not provided' }}
                            </span>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-bg-soft px-2.5 py-1 text-[9.5px] font-semibold text-muted">
                                <x-admin.icon name="user" :size="11" class="text-muted" /> Owner: {{ $ownerName }}
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Business information --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="businessInfoTitle">
                <div class="flex items-center justify-between gap-2">
                    <h2 id="businessInfoTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Business Information</h2>
                    <span class="text-[10px] font-medium text-muted">Application snapshot and linked profile</span>
                </div>

                <dl class="mt-4 grid gap-x-6 gap-y-3.5 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Owner / primary contact</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $ownerName }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Business category</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">{{ $categoryLabel }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">District</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if ($districtLabel)
                                {{ $districtLabel }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Location / coverage</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if ($coverageLabel)
                                {{ $coverageLabel }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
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
                            @if (filled($businessRegistrationNo))
                                {{ $businessRegistrationNo }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Contact email</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (filled($contactEmail))
                                {{ $contactEmail }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Contact phone</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if (filled($contactPhone))
                                {{ $contactPhone }}
                            @else
                                <span class="font-normal text-muted-2">Not provided</span>
                            @endif
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Starting price</dt>
                        <dd class="mt-0.5 text-[11px] font-medium text-ink">
                            @if ($startingPrice !== null && $startingPrice !== '')
                                LKR {{ number_format((float) $startingPrice, 2) }}
                                @if (filled($priceNote))
                                    <span class="block text-[9.5px] font-normal text-muted">{{ $priceNote }}</span>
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
                    @if (filled($description))
                        <p class="mt-1.5 text-[11.5px] leading-relaxed text-ink">{{ $description }}</p>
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

                @if (filled($serviceSpecs))
                    <div class="mt-4 border-t border-line/60 pt-3.5">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Service details</p>
                        <p class="mt-1.5 text-[11.5px] leading-relaxed text-ink">{{ $serviceSpecs }}</p>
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

            {{-- Submitted documents (presence only; document workflow belongs to Stage 5) --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="documentsTitle">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <h2 id="documentsTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Submitted Documents</h2>
                    <span class="text-[10px] text-muted">Document review and download are handled separately.</span>
                </div>

                {{-- Verification document --}}
                <div class="mt-4">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Verification document</p>
                        <span class="rounded-full bg-chip px-2 py-0.5 text-[9px] font-semibold text-muted">
                            {{ $hasVerificationDoc ? 'Submitted' : 'Not submitted' }}
                        </span>
                    </div>

                    @if ($hasVerificationDoc)
                        <div class="mt-2 flex flex-wrap items-start justify-between gap-3 rounded-lg bg-field px-3 py-2.5 ring-1 ring-line/60">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-wine"><x-admin.icon name="file-text" :size="15" /></span>
                                <div class="min-w-0">
                                    <p class="truncate text-[11px] font-semibold text-ink">{{ $verificationDocName }}</p>
                                    <p class="mt-0.5 text-[9.5px] text-muted">Verification document &middot; stored privately</p>
                                </div>
                            </div>
                            <span class="inline-flex h-8 shrink-0 items-center gap-1.5 rounded-md bg-white px-3 text-[10.5px] font-semibold text-muted shadow-[0_1px_3px_rgba(92,19,46,.08)] ring-1 ring-line/60">
                                <x-admin.icon name="lock" :size="12" /> Private
                            </span>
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
                            {{ count($samples) ? count($samples) . ' attached' : 'Not submitted' }}
                        </span>
                    </div>

                    @if (count($samples))
                        <div class="mt-2 flex items-start gap-3 rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-wine"><x-admin.icon name="images" :size="15" /></span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-ink">{{ count($samples) }} starter {{ count($samples) === 1 ? 'sample' : 'samples' }} attached.</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-muted">Portfolio samples are reviewed through a separate document workflow.</p>
                            </div>
                        </div>
                    @else
                        <div class="mt-2 flex items-start gap-3 rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                            <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-md bg-chip text-muted"><x-admin.icon name="images" :size="15" /></span>
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold text-ink">No starter samples have been submitted yet.</p>
                                <p class="mt-0.5 text-[10px] leading-relaxed text-muted">Portfolio images or sample work uploaded with the application will appear separately.</p>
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
                            {{ $submittedLabel }}
                            @if ($submittedAgo !== '')
                                <span class="font-normal text-muted-2">({{ $submittedAgo }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Verification status</dt>
                        <dd class="mt-1">
                            <span class="inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusMeta['class'] }}">
                                <x-admin.icon :name="$statusMeta['icon']" :size="12" /> {{ $statusMeta['label'] }}
                            </span>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Terms acceptance</dt>
                        <dd class="mt-1 text-[11px] font-medium leading-snug text-ink">
                            @if ($termsAcceptedAt)
                                {{ $termsAcceptedAt }}
                            @else
                                <span class="font-normal text-muted-2">Not recorded</span>
                            @endif
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Application history --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-labelledby="historyTitle">
                <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <h2 id="historyTitle" class="font-serif text-[18px] font-semibold text-wine-dark">Application History</h2>
                    <span class="text-[10px] text-muted">Append-only review timeline</span>
                </div>

                @if ($events->isEmpty())
                    <p class="mt-3 text-[11px] text-muted-2">No history events have been recorded for this application.</p>
                @else
                    <ol class="mt-4 space-y-3">
                        @foreach ($events as $event)
                            @php
                                $eventLabel = $eventLabels[$event->type] ?? ucfirst(str_replace('_', ' ', (string) $event->type));
                                $eventBadgeClass = $eventBadgeClasses[$event->type] ?? 'bg-chip text-muted';
                            @endphp
                            <li class="rounded-lg bg-field px-3.5 py-3 ring-1 ring-line/60">
                                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[9px] font-bold leading-tight {{ $eventBadgeClass }}">
                                        {{ $eventLabel }}
                                    </span>
                                    <span class="text-[9.5px] text-muted">{{ $event->created_at?->format('M j, Y g:i A') ?? 'Unknown time' }}</span>
                                </div>
                                @if ($event->from_status || $event->to_status)
                                    <p class="mt-2 text-[10px] font-medium text-muted">
                                        {{ $event->from_status ? ucfirst(str_replace('_', ' ', $event->from_status)) : 'New application' }}
                                        &rarr;
                                        {{ $event->to_status ? ucfirst(str_replace('_', ' ', $event->to_status)) : 'No status' }}
                                    </p>
                                @endif
                                @if (filled($event->note))
                                    <p class="mt-1 text-[11px] leading-relaxed text-ink">{{ $event->note }}</p>
                                @endif
                                <p class="mt-1 text-[9.5px] text-muted">
                                    {{ $event->actor_name ?: 'System' }}@if ($event->actor_role) ({{ $event->actor_role }})@endif
                                </p>
                            </li>
                        @endforeach
                    </ol>
                @endif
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
                        <span class="mt-1 inline-flex items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusMeta['class'] }}">
                            <x-admin.icon :name="$statusMeta['icon']" :size="12" /> {{ $statusMeta['label'] }}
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

                @if ($canDecide)
                    <div class="mt-4 grid gap-2">
                        <button type="button" data-decision-open="approve"
                                data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $districtLabel ?: '' }}"
                                data-approve-url="{{ route('admin.vendor-applications.approve', $application->getKey()) }}"
                                class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                            <x-admin.icon name="check" :size="14" :stroke="2.5" /> Approve Application
                        </button>
                        <button type="button" data-decision-open="documents"
                                data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $districtLabel ?: '' }}"
                                data-documents-url="{{ route('admin.vendor-applications.documents.request', $application->getKey()) }}"
                                class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
                            <x-admin.icon name="mail-plus" :size="14" class="text-[#b0701a]" /> Request Additional Documents
                        </button>
                        <button type="button" data-decision-open="reject"
                                data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $districtLabel ?: '' }}"
                                data-reject-url="{{ route('admin.vendor-applications.reject', $application->getKey()) }}"
                                class="inline-flex h-9 w-full items-center justify-center gap-2 rounded-lg bg-white px-3.5 text-[11.5px] font-semibold text-[#b3303f] shadow-[0_1px_2px_rgba(92,19,46,.08)] ring-1 ring-line/70 transition hover:-translate-y-0.5 hover:bg-[#fddcdc] hover:shadow-md">
                            <x-admin.icon name="x" :size="14" /> Reject Application
                        </button>
                    </div>
                    <p class="mt-2.5 text-center text-[9.5px] leading-relaxed text-muted-2">Decisions are final and recorded in the application history.</p>
                @else
                    <div class="mt-4 rounded-lg bg-chip px-3.5 py-3 text-center">
                        <p class="text-[10.5px] font-semibold text-ink">Decision final</p>
                        <p class="mt-1 text-[10px] leading-relaxed text-muted">This application has already been finalized and cannot be changed or reopened.</p>
                    </div>
                @endif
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
                        Review the verification document metadata and starter samples before deciding.
                    </li>
                </ul>
            </section>
        </aside>
    </div>
</div>

@include('admin.partials.vendor-application-decision-popup', [
    'applicationName' => $businessName,
    'applicationCategory' => $categoryLabel,
    'applicationDistrict' => $districtLabel,
    'approveUrl' => $canDecide ? route('admin.vendor-applications.approve', $application->getKey()) : null,
    'requestDocumentsUrl' => $canDecide ? route('admin.vendor-applications.documents.request', $application->getKey()) : null,
    'rejectUrl' => $canDecide ? route('admin.vendor-applications.reject', $application->getKey()) : null,
])

@endsection
