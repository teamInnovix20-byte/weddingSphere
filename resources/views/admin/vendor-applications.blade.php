@extends('layouts.admin')

@section('title', 'Vendor Applications - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     LIVE DATA-BACKED PAGE: queue retrieval, filters, sorting,
     pagination and decisions are served by
     App\Http\Controllers\Admin\VendorApplicationController.
     ============================================================ --}}
@php
    $statusTabs = [
        ['pending', 'Pending Review', $counts['pending']],
        ['documents_requested', 'Documents Requested', $counts['documents_requested']],
        ['approved', 'Approved – Awaiting Activation', $counts['approved']],
        ['rejected', 'Rejected / Incomplete', $counts['rejected']],
        ['all', 'All Applications', $counts['all']],
    ];

    $statusMeta = [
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
        'activated' => [
            'label' => 'Activated',
            'note' => 'Active and publicly visible in the directory',
            'class' => 'bg-[#e4efe6] text-[#3b7a52]',
            'icon' => 'shield-check',
        ],
        'rejected' => [
            'label' => 'Rejected / Incomplete',
            'note' => 'Application was not approved',
            'class' => 'bg-[#fddcdc] text-[#b3303f]',
            'icon' => 'file-x',
        ],
    ];

    $total = $counts['all'];
    $pendingCount = $counts['pending'];
    $approvedCount = $counts['approved'];
    $rejectedCount = $counts['rejected'];
    $hasActiveFilters = $filters['q'] !== '' || $filters['category'] !== null || $filters['location'] !== null;
    $hasExplicitQueueSelection = request()->has('status')
        || $hasActiveFilters
        || $filters['sort'] !== 'default';
    $exportQuery = $hasExplicitQueueSelection
        ? array_filter([
            'status' => request()->has('status') ? $filters['status'] : null,
            'q' => $filters['q'] !== '' ? $filters['q'] : null,
            'category' => $filters['category'],
            'location' => $filters['location'],
            'sort' => $filters['sort'] !== 'default' ? $filters['sort'] : null,
        ], fn ($value) => $value !== null && $value !== '')
        : [];
@endphp

<div data-admin-async>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Vendor Applications"
        title="Vendor Applications"
        description="Review vendor applications and submitted business details before approving them to move to activation.">
        <button type="button" data-guidelines-open
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="book-open" :size="14" class="text-muted" /> Application Guidelines
        </button>
        <a href="{{ route('admin.vendor-applications.export', $exportQuery) }}"
           data-export-link
           data-async-sync="export"
           data-export-base="{{ route('admin.vendor-applications.export') }}"
           data-export-has-status="{{ request()->has('status') ? '1' : '0' }}"
           data-export-initial-q="{{ $filters['q'] }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Applications
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" data-async-flash class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============ Stat cards ============ --}}
    <section data-async-region="stats" class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Queue statistics">

        {{-- Pending applications --}}
        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Pending Applications</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-wine-dark">{{ $pendingCount }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Awaiting review</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="clipboard-clock" :size="17" /></span>
        </article>

        {{-- Approved applications awaiting activation --}}
        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-[#e4ece6]"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Approved &ndash; Awaiting Activation</p>
            <div class="mt-3 flex items-baseline gap-1">
                <span class="font-serif text-[40px] font-semibold leading-none text-ink">{{ $approvedCount }}</span>
            </div>
            <p class="mt-2 text-[10px] font-medium text-[#3b7a52]">Not publicly listed until activation</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-[#e4efe6] text-[#3b7a52]"><x-admin.icon name="circle-check" :size="17" /></span>
        </article>

        {{-- Rejected / incomplete applications --}}
        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Rejected / Incomplete</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-ink">{{ $rejectedCount }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Declined or incomplete submissions</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-chip text-muted"><x-admin.icon name="file-x" :size="17" /></span>
        </article>

        {{-- All applications --}}
        <article class="relative min-h-[112px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">All Applications</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[40px] font-semibold leading-none text-[#735a22]">{{ $total }}</span>
            </div>
            <p class="mt-2 text-[10px] text-muted">Across {{ $categoryCount }} categories and {{ $locationCount }} locations</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="clipboard-check" :size="17" /></span>
        </article>
    </section>

    {{-- ============ Tabs (server-side status links) ============ --}}
    <div data-async-region="tabs" data-async-links class="mt-5 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Application status">
        @foreach ($statusTabs as [$key, $label, $count])
            @php
                $tabQuery = array_filter([
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'category' => $filters['category'],
                    'location' => $filters['location'],
                    'sort' => $filters['sort'] !== 'default' ? $filters['sort'] : null,
                    'status' => $key,
                ], fn ($value) => $value !== null && $value !== '');
            @endphp
            <a href="{{ route('admin.vendor-applications', $tabQuery) }}"
               role="tab" data-tab="{{ $key }}" aria-selected="{{ $filters['status'] === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[12px] font-medium text-[#4a3a3f] transition
                      hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search + filters ============ --}}
    <form id="appFilters" method="GET" action="{{ route('admin.vendor-applications') }}" data-async-form data-async-autosubmit
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:items-center">
        <input type="hidden" name="status" value="{{ $filters['status'] }}" data-async-sync="status-input">
        <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
            <x-admin.icon name="search" :size="15" class="text-muted" />
            <input id="appSearch" name="q" value="{{ $filters['q'] }}" type="search" data-async-debounce="500" placeholder="Search by business name, owner, category, or location..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[1fr_1fr_auto] lg:flex lg:items-center">
            <div class="relative col-span-2 sm:col-span-1 lg:w-[172px]">
                <select id="appCategory" name="category" aria-label="Filter by category"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Vendor Categories</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected($filters['category'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative col-span-2 sm:col-span-1 lg:w-[142px]">
                <select id="appDistrict" name="location" aria-label="Filter by location"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Districts</option>
                    @foreach ($locations as $value => $label)
                        <option value="{{ $value }}" @selected($filters['location'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative lg:w-[178px]">
                <select id="appSort" name="sort" aria-label="Sort applications"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-9 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="default" @selected($filters['sort'] === 'default')>Default order</option>
                    <option value="newest" @selected($filters['sort'] === 'newest')>Newest submitted first</option>
                    <option value="oldest" @selected($filters['sort'] === 'oldest')>Oldest submitted first</option>
                </select>
                <x-admin.icon name="list-filter" :size="14" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <a href="{{ route('admin.vendor-applications') }}" id="appReset" data-async-link data-async-reset aria-label="Reset filters"
               title="Reset filters and return to Pending Review"
               class="inline-flex size-10 items-center justify-center justify-self-start rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="15" />
            </a>
            <button type="submit" class="sr-only">Apply filters</button>
        </div>
    </form>

    {{-- ============ Applications table ============ --}}
    <section data-async-region="results" data-async-links class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Vendor applications">

        {{-- batch bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5">
            <label class="inline-flex cursor-pointer items-center gap-2.5 text-[11px]">
                <input id="selectAll" type="checkbox" class="size-[15px] cursor-pointer rounded-[4px] border border-[#cfc4c1] accent-wine-dark">
                <strong class="font-bold text-ink">Select All (<span id="queuedCount">{{ $applications->total() }}</span> matching)</strong>
                <span class="hidden items-center gap-1.5 text-[10px] font-medium text-gold-ink sm:inline-flex"><i class="inline-block size-[3px] rounded-full bg-gold-ink"></i> Decide from row actions</span>
            </label>

            <div class="flex flex-wrap gap-2">
                <button type="button" data-batch="resubmission"
                        class="inline-flex h-8 items-center gap-2 rounded-md bg-white px-3 text-[10.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.08)] transition hover:-translate-y-0.5 hover:shadow-md">
                    <x-admin.icon name="mail-plus" :size="13" class="text-[#b0701a]" /> Request Additional Documents
                </button>
            </div>
        </div>

        {{-- column headings (desktop only) --}}
        <div class="hidden px-4 pb-2.5 pt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63] xl:grid xl:grid-cols-[24px_minmax(0,2.5fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,1.05fr)_232px] xl:gap-x-4">
            <span></span>
            <span>Business / Applicant</span>
            <span>Category &amp; Location</span>
            <span>Submitted</span>
            <span>Documents</span>
            <span>Verification Status</span>
            <span class="text-right">Actions</span>
        </div>

        {{-- rows --}}
        <div id="appRows" class="divide-y divide-line/70 bg-white">
            @forelse ($queue as $application)
                @php
                    $vendor = $application->vendor;
                    $isActivated = $application->status === 'approved' && $vendor?->activation_status === 'active';
                    $status = $isActivated
                        ? $statusMeta['activated']
                        : ($statusMeta[$application->status] ?? [
                            'label' => $application->statusLabel(),
                            'note' => '',
                            'class' => 'bg-chip text-muted',
                            'icon' => 'clipboard-clock',
                        ]);

                    $businessName = filled($application->business_name)
                        ? $application->business_name
                        : ($vendor?->business_name ?: 'Untitled application');
                    $ownerName = filled($application->owner_name)
                        ? $application->owner_name
                        : ($application->user?->name ?: 'Not provided');
                    $canonical = \App\Models\Vendor::normalizeCategory($application->category ?: $vendor?->category);
                    $categoryLabel = filled($application->category_label)
                        ? $application->category_label
                        : ($vendor?->category_label ?: ($canonical
                            ? (\App\Models\Vendor::DIRECTORY_CATEGORIES[$canonical]['label']
                                ?? \App\Models\Vendor::allCategoryLabels()[$canonical]
                                ?? 'Uncategorised')
                            : 'Uncategorised'));
                    $locationColour = $application->location ?: $vendor?->location;
                    $locationLabel = filled($application->location_label)
                        ? $application->location_label
                        : ($vendor?->location_label ?: ($locationColour
                            ? (\App\Models\Vendor::LOCATIONS[$locationColour] ?? ucwords(str_replace('-', ' ', (string) $locationColour)))
                            : 'Not provided'));
                    $headline = filled($application->headline) ? $application->headline : $categoryLabel;

                    $coverImage = null;
                    $coverPath = $vendor?->cover_image_path;

                    if (is_string($coverPath) && (str_starts_with($coverPath, 'images/') || str_starts_with($coverPath, '/images/'))) {
                        $relativeCover = ltrim($coverPath, '/');
                        if (file_exists(public_path($relativeCover))) {
                            $coverImage = asset($relativeCover);
                        }
                    }

                    if (! $coverImage && $canonical && ! empty(\App\Models\Vendor::DIRECTORY_CATEGORIES[$canonical]['image'])) {
                        $defaultImage = \App\Models\Vendor::DIRECTORY_CATEGORIES[$canonical]['image'];
                        if (file_exists(public_path($defaultImage))) {
                            $coverImage = asset($defaultImage);
                        }
                    }

                    $documentAttached = ($application->documents_count ?? 0) > 0 || filled($vendor?->verification_doc_path);
                    $sampleCount = is_array($vendor?->starter_samples) ? count($vendor->starter_samples) : 0;
                    $submittedLabel = $application->created_at?->format('M j, Y g:i A') ?? 'Unknown';
                    $submittedAgo = $application->created_at?->diffForHumans(short: true) ?? '';
                    $canDecide = in_array($application->status, ['pending', 'documents_requested'], true);
                @endphp
                <article data-row @if ($application->isDemo()) data-demo-row @endif data-id="{{ $application->getKey() }}" data-status="{{ $application->status }}"
                         class="grid grid-cols-[24px_minmax(0,1fr)] gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8]
                                xl:grid-cols-[24px_minmax(0,2.5fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,1.05fr)_232px] xl:items-center xl:gap-x-4 xl:gap-y-0">

                    {{-- checkbox --}}
                    <input type="checkbox" data-pick aria-label="Select {{ $businessName }}" class="mt-3 size-[15px] cursor-pointer rounded-[4px] border border-[#cfc4c1] accent-wine-dark xl:mt-0">

                    {{-- applicant --}}
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="relative inline-block size-9 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br from-[#ecd2ad] to-[#b98a5c]">
                            @if ($coverImage)
                                <img src="{{ $coverImage }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
                            @endif
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                                <h3 class="text-[11.5px] font-semibold leading-tight text-ink">{{ $businessName }}</h3>
                                @if ($application->isDemo())
                                    <span data-demo-badge class="inline-flex shrink-0 items-center rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-wine-dark">Demo</span>
                                @endif
                            </div>
                            <p class="mt-0.5 text-[9.5px] text-muted-2">Owner: {{ $ownerName }}</p>
                        </div>
                    </div>

                    {{-- the four middle cells: 2-col grid on phones/tablets, flattened into the main grid on desktop --}}
                    <div class="col-span-2 grid gap-x-4 gap-y-3.5 border-t border-line/60 pt-3.5 sm:grid-cols-2 xl:contents">

                        {{-- category & location --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Category &amp; Location</p>
                            <p class="text-[10px] font-semibold leading-snug text-ink">{{ $headline }}</p>
                            <p class="mt-1 flex items-start gap-1 text-[9px] leading-snug text-muted"><x-admin.icon name="map-pin" :size="9" class="mt-0.5 text-gold-ink" /> {{ $locationLabel }}</p>
                        </div>

                        {{-- submitted date --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Submitted</p>
                            <p class="text-[10.5px] font-medium leading-snug text-ink">{{ $submittedLabel }} @if ($submittedAgo !== '')<span class="text-muted-2">({{ $submittedAgo }})</span>@endif</p>
                        </div>

                        {{-- documents --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Documents</p>
                            <p class="text-[9.5px] font-semibold leading-tight text-muted">{{ $documentAttached ? 'Verification doc attached' : 'Verification doc not attached' }}</p>
                            <p class="mt-1 text-[9px] leading-snug text-muted">{{ $sampleCount }} starter {{ $sampleCount === 1 ? 'sample' : 'samples' }}</p>
                        </div>

                        {{-- verification status --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Verification Status</p>
                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $status['class'] }}">
                                <x-admin.icon :name="$status['icon']" :size="12" /> {{ $status['label'] }}
                            </span>
                            <p class="mt-1 text-[9px] leading-snug text-muted">{{ $status['note'] }}</p>
                        </div>
                    </div>

                    {{-- actions --}}
                    <div class="col-span-2 flex flex-wrap items-center gap-1.5 xl:col-span-1 xl:flex-nowrap xl:justify-end">
                        <a href="{{ route('admin.vendor-applications.show', $application->getKey()) }}"
                           class="inline-flex h-7 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md bg-white px-2 text-[9.5px] font-bold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                            Review Application <x-admin.icon name="eye" :size="12" />
                        </a>
                        @if ($canDecide)
                            <button type="button" data-decision-open="approve" data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $locationLabel }}"
                                    data-approve-url="{{ route('admin.vendor-applications.approve', $application->getKey()) }}"
                                    aria-label="Approve {{ $businessName }}" title="Approve application"
                                    class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-wine-dark text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/30">
                                <x-admin.icon name="check" :size="14" :stroke="2.5" />
                            </button>
                            <button type="button" data-decision-open="documents" data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $locationLabel }}"
                                    data-documents-url="{{ route('admin.vendor-applications.documents.request', $application->getKey()) }}"
                                    aria-label="Request additional documents from {{ $businessName }}" title="Request additional documents"
                                    class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-gold-bg text-gold-ink transition hover:-translate-y-0.5 hover:bg-[#fbe0ad] hover:shadow-md">
                                <x-admin.icon name="mail-plus" :size="14" />
                            </button>
                            <button type="button" data-decision-open="reject" data-business="{{ $businessName }}" data-category="{{ $categoryLabel }}" data-district="{{ $locationLabel }}"
                                    data-reject-url="{{ route('admin.vendor-applications.reject', $application->getKey()) }}"
                                    aria-label="Reject {{ $businessName }}" title="Reject application"
                                    class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-chip text-muted transition hover:-translate-y-0.5 hover:bg-[#fddcdc] hover:text-[#b3303f]">
                                <x-admin.icon name="x" :size="14" />
                            </button>
                        @else
                            <span class="shrink-0 whitespace-nowrap rounded-md bg-chip px-2 py-1 text-[9px] font-semibold text-muted">Decision final</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="bg-white px-4 py-14 text-center">
                    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="search" :size="18" /></span>
                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">{{ $hasActiveFilters ? 'No applications found' : 'No applications in this status' }}</h3>
                    <p class="mt-1 text-[12px] text-muted">{{ $hasActiveFilters ? 'Try a different search or reset the filters.' : 'No applications are in this status.' }}</p>
                </div>
            @endforelse
        </div>

        {{-- footer: note + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <p class="flex items-start gap-2">
                <x-admin.icon name="shield" :size="13" class="mt-px text-gold-ink" />
                <span>Approved applications move to <strong class="font-bold text-ink">Approved &ndash; Awaiting Activation</strong>. Activation is a separate later step and is not handled by this queue.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end lg:gap-4">
                <span id="showingText" class="font-semibold">
                    @if ($queue->total() > 0)
                        Showing {{ $queue->firstItem() }}&ndash;{{ $queue->lastItem() }} of {{ $queue->total() }} applications
                    @else
                        Showing 0 of 0 applications
                    @endif
                </span>
                @php
                    $pagerBase = 'inline-flex size-8 items-center justify-center rounded-md text-[11.5px] font-semibold transition ';
                    $pagerActive = 'bg-wine-dark text-white shadow-md shadow-wine/25';
                    $pagerIdle = 'bg-white text-ink shadow-sm hover:bg-chip';
                    $pagerDisabled = 'cursor-not-allowed text-muted-2/50';
                    $chevL = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
                    $chevR = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
                @endphp
                <nav id="pager" class="flex items-center gap-1.5" aria-label="Pagination">
                    @if ($queue->onFirstPage())
                        <span aria-disabled="true" aria-label="Previous page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevL !!}</span>
                    @else
                        <a href="{{ $queue->previousPageUrl() }}" aria-label="Previous page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevL !!}</a>
                    @endif
                    @for ($page = 1; $page <= max(1, $queue->lastPage()); $page++)
                        @if ($page === $queue->currentPage())
                            <span aria-current="page" class="{{ $pagerBase.$pagerActive }}">{{ $page }}</span>
                        @else
                            <a href="{{ $queue->url($page) }}" class="{{ $pagerBase.$pagerIdle }}">{{ $page }}</a>
                        @endif
                    @endfor
                    @if ($queue->hasMorePages())
                        <a href="{{ $queue->nextPageUrl() }}" aria-label="Next page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevR !!}</a>
                    @else
                        <span aria-disabled="true" aria-label="Next page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevR !!}</span>
                    @endif
                </nav>
            </div>
        </div>
    </section>

</div>

{{-- ============ Application Guidelines dialog ============ --}}
<x-admin.dialog
    id="applicationGuidelinesDialog"
    title="Application Review Guidelines"
    description="Follow these steps when reviewing genuine and demo vendor applications in WeddingSphere."
    :width="640">
    <x-slot:body>
        <div class="space-y-4 text-[11.5px] leading-relaxed text-muted">
            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">1. Review Submitted Details</h3>
                <p class="mt-1">Check the business name, owner/contact name, canonical category, Sri Lankan district, vendor type, business registration number, contact details, description, starting price, and starter sample count on the review page.</p>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">2. Application &amp; Activation Statuses</h3>
                <ul class="mt-1.5 space-y-1">
                    <li><strong class="font-semibold text-ink">Pending Review:</strong> Awaiting administrator review or document acceptance.</li>
                    <li><strong class="font-semibold text-ink">Documents Requested:</strong> Waiting for the vendor to upload corrected or replacement verification documents.</li>
                    <li><strong class="font-semibold text-ink">Approved &ndash; Awaiting Activation:</strong> Application approved, but the vendor is not yet active or publicly visible.</li>
                    <li><strong class="font-semibold text-ink">Activated:</strong> Application is approved and the vendor has been explicitly activated and is eligible for public visibility.</li>
                    <li><strong class="font-semibold text-ink">Rejected / Incomplete:</strong> Application was declined with a required rejection reason recorded in the application history.</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">3. Verification Documents &amp; Replacements</h3>
                <ul class="mt-1.5 space-y-1">
                    <li>Verification documents are stored privately and downloaded as attachments only. Private paths are never shown publicly.</li>
                    <li>Review only the latest submitted version. Previous versions remain retained in Document History as <strong class="font-semibold text-ink">Superseded</strong>.</li>
                    <li>Click <strong class="font-semibold text-ink">Accept Document</strong> when valid. Accepting a document does <strong class="font-semibold text-ink">not</strong> approve the overall application.</li>
                    <li>Click <strong class="font-semibold text-ink">Request Replacement</strong> with a clear note if the file is unclear, expired, or incomplete. A pending application moves to <strong class="font-semibold text-ink">Documents Requested</strong> until the vendor uploads a replacement (PDF, JPG, JPEG, or PNG up to 5 MB).</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">4. Approving or Rejecting an Application</h3>
                <ul class="mt-1.5 space-y-1">
                    <li><strong class="font-semibold text-ink">Approval requirement:</strong> The latest required verification document must already be <strong class="font-semibold text-ink">Accepted</strong> before an application can be approved.</li>
                    <li>Approval and activation are separate steps. Approving changes the status to <strong class="font-semibold text-ink">Approved &ndash; Awaiting Activation</strong> and does not make the vendor public.</li>
                    <li><strong class="font-semibold text-ink">Rejection:</strong> A non-empty reason is required and recorded in the application history. Central audit logs store safe structured metadata only, not free-text notes or private file paths.</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">5. Four Activation Readiness Checks</h3>
                <p class="mt-1">After approval, complete all four checks before clicking <strong class="font-semibold text-ink">Activate Vendor</strong> (each check can only be marked complete when its automatic requirements pass):</p>
                <ol class="mt-1.5 list-decimal space-y-1 pl-4">
                    <li><strong class="font-semibold text-ink">Vendor Account Readiness:</strong> Linked vendor user account exists with the vendor role, name, email, and accepted terms timestamp.</li>
                    <li><strong class="font-semibold text-ink">Business Profile Completeness:</strong> Required business fields, canonical category, and non-negative starting price are complete.</li>
                    <li><strong class="font-semibold text-ink">Required Document Readiness:</strong> Latest verification document is accepted and validly stored on the private local disk.</li>
                    <li><strong class="font-semibold text-ink">Public Profile Readiness:</strong> Valid public slug, complete storefront information, and approved application and vendor statuses (custom cover image is optional).</li>
                </ol>
                <p class="mt-2 text-[10.5px]">Once activated, the vendor status displays <strong class="font-semibold text-ink">Activated</strong>, moves out of <strong class="font-semibold text-ink">Approved &ndash; Awaiting Activation</strong> (remaining under <strong class="font-semibold text-ink">All Applications</strong>), and becomes eligible for public directory visibility.</p>
            </section>
        </div>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            Close Guidelines
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- ============ Shared decision popup + toast ============ --}}
@include('admin.partials.vendor-application-decision-popup')

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('appFilters');
    var exportLink = document.querySelector('[data-export-link]');
    var initialExportHref = exportLink ? exportLink.getAttribute('href') : null;

    function syncExportLink() {
        if (!exportLink || !form) return;

        var base = exportLink.dataset.exportBase;
        if (!base) return;

        var qInput = form.querySelector('#appSearch');
        var statusInput = form.querySelector('input[name="status"]');
        var categoryInput = form.querySelector('#appCategory');
        var locationInput = form.querySelector('#appDistrict');
        var sortInput = form.querySelector('#appSort');

        var q = qInput ? qInput.value.trim() : '';
        var category = categoryInput ? categoryInput.value : '';
        var location = locationInput ? locationInput.value : '';
        var sort = sortInput ? sortInput.value : 'default';
        var hasExplicitStatus = exportLink.dataset.exportHasStatus === '1';
        var searchChanged = q !== (exportLink.dataset.exportInitialQ || '');

        var hasAnySelection = hasExplicitStatus || q !== '' || category !== '' || location !== '' || sort !== 'default' || searchChanged;

        if (!hasAnySelection) {
            exportLink.setAttribute('href', initialExportHref || base);
            return;
        }

        var params = new URLSearchParams();
        if (hasExplicitStatus && statusInput && statusInput.value) {
            params.set('status', statusInput.value);
        } else if (searchChanged && q !== '' && statusInput && statusInput.value) {
            params.set('status', statusInput.value);
        }

        if (q !== '') params.set('q', q);
        if (category !== '') params.set('category', category);
        if (location !== '') params.set('location', location);
        if (sort !== '' && sort !== 'default') params.set('sort', sort);

        var queryString = params.toString();
        exportLink.setAttribute('href', queryString ? base + '?' + queryString : base);
    }

    if (exportLink) {
        exportLink.addEventListener('click', syncExportLink);
    }

    if (form) {
        form.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', syncExportLink);
        });

        var search = document.getElementById('appSearch');
        if (search) {
            search.addEventListener('input', syncExportLink);
            search.addEventListener('search', syncExportLink);
        }
    }

    var toast = document.getElementById('toast');
    var toastTimer;
    function showToast(message) {
        if (!toast) return;
        toast.textContent = message;
        toast.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toast.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }

    document.addEventListener('click', function (event) {
        var toastBtn = event.target.closest('[data-toast]');
        if (toastBtn) {
            showToast(toastBtn.dataset.toast);
        }
    });

    var guidelinesDialog = document.getElementById('applicationGuidelinesDialog');
    if (guidelinesDialog) {
        document.querySelectorAll('[data-guidelines-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                if (!guidelinesDialog.open) guidelinesDialog.showModal();
            });
        });

        guidelinesDialog.addEventListener('click', function (event) {
            if (event.target === guidelinesDialog) guidelinesDialog.close();
        });
    }

    function getPicks() {
        var list = document.getElementById('appRows');
        return list ? Array.prototype.slice.call(list.querySelectorAll('[data-pick]')) : [];
    }

    function syncSelectAll() {
        var selectAll = document.getElementById('selectAll');
        if (!selectAll) return;
        var picks = getPicks();
        var checked = picks.filter(function (pick) { return pick.checked; }).length;
        selectAll.checked = picks.length > 0 && checked === picks.length;
        selectAll.indeterminate = checked > 0 && checked < picks.length;
    }

    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'selectAll') {
            var checked = event.target.checked;
            getPicks().forEach(function (pick) { pick.checked = checked; });
            syncSelectAll();
            return;
        }
        if (event.target && event.target.matches && event.target.matches('#appRows [data-pick]')) {
            syncSelectAll();
        }
    });

    document.addEventListener('click', function (event) {
        var batchBtn = event.target.closest('[data-batch]');
        if (!batchBtn) return;
        var count = getPicks().filter(function (pick) { return pick.checked; }).length;
        if (!count) {
            showToast('Select at least one application first.');
            return;
        }
        showToast('Select one application and use its Request Additional Documents action.');
    });

    document.addEventListener('admin:async:updated', function () {
        if (exportLink) {
            initialExportHref = exportLink.getAttribute('href');
        }
        syncExportLink();
        syncSelectAll();
    });
})();
</script>
@endpush
