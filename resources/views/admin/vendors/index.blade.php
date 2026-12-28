@extends('layouts.admin')

@section('title', 'Vendor Management - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: account-scoped vendor directory, counts,
     search, filters, pagination and safe CSV export are served by
     App\Http\Controllers\Admin\VendorManagementController.
     ============================================================ --}}
@php
    $statusMeta = [
        \App\Models\User::ACCOUNT_STATUS_ACTIVE => [
            'label' => 'Active',
            'class' => 'bg-[#e4efe6] text-[#3b7a52]',
            'icon' => 'circle-check',
        ],
        \App\Models\User::ACCOUNT_STATUS_SUSPENDED => [
            'label' => 'Suspended',
            'class' => 'bg-gold-bg text-gold-ink',
            'icon' => 'triangle-alert',
        ],
        \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => [
            'label' => 'Deactivated',
            'class' => 'bg-[#fde0e0] text-[#c43d4b]',
            'icon' => 'shield-alert',
        ],
    ];

    $verificationMeta = [
        'verified' => [
            'label' => 'Verified',
            'class' => 'bg-[#e4efe6] text-[#3b7a52]',
            'icon' => 'badge-check',
        ],
        'pending' => [
            'label' => 'Pending Verification',
            'class' => 'bg-gold-bg text-gold-ink',
            'icon' => 'clipboard-clock',
        ],
        'none' => [
            'label' => 'No Business Profile',
            'class' => 'bg-chip text-muted',
            'icon' => 'store',
        ],
    ];

    $summaryCards = [
        ['key' => 'all', 'label' => 'Total Vendors', 'count' => $counts['all'], 'icon' => 'store', 'tone' => 'bg-[#f3e7e5] text-wine-dark'],
        ['key' => 'active', 'label' => 'Active Accounts', 'count' => $counts['active'], 'icon' => 'circle-check', 'tone' => 'bg-[#e4efe6] text-[#3b7a52]'],
        ['key' => 'suspended', 'label' => 'Suspended Accounts', 'count' => $counts['suspended'], 'icon' => 'triangle-alert', 'tone' => 'bg-gold-bg text-gold-ink'],
        ['key' => 'deactivated', 'label' => 'Deactivated Accounts', 'count' => $counts['deactivated'], 'icon' => 'shield-alert', 'tone' => 'bg-[#fde0e0] text-[#c43d4b]'],
        ['key' => 'verified', 'label' => 'Verified Vendors', 'count' => $counts['verified'], 'icon' => 'badge-check', 'tone' => 'bg-[#e4efe6] text-[#3b7a52]'],
        ['key' => 'pending_verification', 'label' => 'Pending Verification', 'count' => $counts['pending_verification'], 'icon' => 'clipboard-clock', 'tone' => 'bg-gold-bg text-gold-ink'],
    ];

    $statusTabs = [
        ['all', 'All Vendors', $counts['all']],
        ['active', 'Active Vendors', $counts['active']],
        ['suspended', 'Suspended Vendors', $counts['suspended']],
        ['deactivated', 'Deactivated Vendors', $counts['deactivated']],
    ];

    $hasActiveFilters = $filters['q'] !== ''
        || $filters['status'] !== 'all'
        || $filters['category'] !== null
        || $filters['subcategory'] !== 'all'
        || $filters['verification'] !== 'all'
        || $filters['from'] !== null
        || $filters['to'] !== null;

    $exportQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
        'category' => $filters['category'],
        'subcategory' => $filters['subcategory'] !== 'all' ? $filters['subcategory'] : null,
        'verification' => $filters['verification'] !== 'all' ? $filters['verification'] : null,
        'from' => $filters['from'],
        'to' => $filters['to'],
    ], fn ($value) => $value !== null && $value !== '');

    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $skip = ['dr.', 'dr', 'mr.', 'mr', 'mrs.', 'mrs', 'ms.', 'ms', 'prof.', 'prof'];

        $parts = array_values(array_filter(
            $parts,
            fn (string $part): bool => ! in_array(mb_strtolower($part), $skip, true)
                && preg_match('/\p{L}/u', $part) === 1,
        ));

        $letters = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'WS';
    };

    $subcategoryLabel = function (?string $vendorType): string {
        if (! filled($vendorType)) {
            return 'Not classified';
        }

        return \App\Models\Vendor::CLASSIFICATIONS[$vendorType]['label']
            ?? ucfirst(str_replace(['-', '_'], ' ', (string) $vendorType));
    };
@endphp

<div data-admin-async>

    {{-- ============ Breadcrumb + title ============ --}}
    <x-admin.page-header
        crumb="Vendor Management"
        title="Vendor Management"
        description="Browse vendor accounts, their business listings, verification and public visibility. Account status controls sign-in for the vendor account owner and is separate from Vendor Application reviews, verification and business listings.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-md bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-wine-dark">
                <x-admin.icon name="store" :size="10" /> Vendor Accounts
            </span>
        </x-slot:badge>

        <button type="button" data-vendor-guidelines-open
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="book-open" :size="14" class="text-muted" /> Vendor Management Guidelines
        </button>
        <a href="{{ route('admin.vendors.export', $exportQuery) }}"
           data-async-sync="export"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> CSV Export
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-3.5 flex items-start gap-2 rounded-xl bg-[#e4efe6] px-4 py-3 text-[11.5px] font-medium text-[#2f7544] ring-1 ring-[#c6dfcc]">
            <x-admin.icon name="circle-check" :size="15" class="mt-px shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" data-async-flash class="mt-3.5 rounded-xl bg-[#fde0e0] px-4 py-3 text-[11.5px] font-medium text-[#b3303f] ring-1 ring-[#f4c2c2]">
            <p class="font-bold">The action could not be completed.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ============ Live summary cards ============ --}}
    <section data-async-region="summary" data-async-links class="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-6" aria-label="Vendor summary">
        @foreach ($summaryCards as $card)
            @php
                $summaryQuery = match ($card['key']) {
                    'active', 'suspended', 'deactivated' => ['status' => $card['key']],
                    'verified' => ['verification' => 'approved'],
                    'pending_verification' => ['verification' => 'pending'],
                    default => [],
                };
            @endphp
            <a href="{{ route('admin.vendors', $summaryQuery) }}"
               class="flex items-center gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition hover:-translate-y-0.5 hover:shadow-md">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg {{ $card['tone'] }}">
                    <x-admin.icon :name="$card['icon']" :size="14" />
                </span>
                <span class="min-w-0">
                    <span class="block text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">{{ $card['label'] }}</span>
                    <span class="mt-0.5 block text-[16px] font-bold leading-none text-ink">{{ number_format($card['count']) }}</span>
                </span>
            </a>
        @endforeach
    </section>

    {{-- ============ Tabs (server-side account status links) ============ --}}
    <div data-async-region="tabs" data-async-links class="mt-4 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Vendor account status">
        @foreach ($statusTabs as [$key, $label, $count])
            @php
                $tabQuery = array_filter([
                    'q' => $filters['q'] !== '' ? $filters['q'] : null,
                    'category' => $filters['category'],
                    'subcategory' => $filters['subcategory'] !== 'all' ? $filters['subcategory'] : null,
                    'verification' => $filters['verification'] !== 'all' ? $filters['verification'] : null,
                    'from' => $filters['from'],
                    'to' => $filters['to'],
                    'status' => $key === 'all' ? null : $key,
                ], fn ($value) => $value !== null && $value !== '');
            @endphp
            <a href="{{ route('admin.vendors', $tabQuery) }}"
               role="tab" data-tab="{{ $key }}" aria-selected="{{ $filters['status'] === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[12px] font-medium text-[#4a3a3f] transition
                      hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search + filters ============ --}}
    <form id="vendorFilters" method="GET" action="{{ route('admin.vendors') }}" data-async-form data-async-autosubmit
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 lg:min-w-[220px]">
                <x-admin.icon name="search" :size="15" class="text-muted" />
                <input id="vendorSearch" name="q" value="{{ $filters['q'] }}" type="search" placeholder="Search vendor name, business name, email, phone or vendor ID..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </label>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:flex xl:items-center">
                <div class="relative col-span-2 sm:col-span-1 xl:w-[168px]">
                    <select id="vendorCategory" name="category" aria-label="Filter by vendor category"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="">All Vendor Categories</option>
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}" @selected($filters['category'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative xl:w-[172px]">
                    <select id="vendorSubcategory" name="subcategory" aria-label="Filter by subcategory"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['subcategory'] === 'all')>All Subcategories</option>
                        @foreach ($classifications as $value => $label)
                            <option value="{{ $value }}" @selected($filters['subcategory'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative xl:w-[152px]">
                    <select id="vendorStatus" name="status" aria-label="Filter by account status"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['status'] === 'all')>All Account Statuses</option>
                        @foreach (\App\Models\User::ACCOUNT_STATUSES as $value => $label)
                            <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative col-span-2 sm:col-span-1 xl:w-[180px]">
                    <select id="vendorVerification" name="verification" aria-label="Filter by verification status"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['verification'] === 'all')>All Verification Statuses</option>
                        <option value="approved" @selected($filters['verification'] === 'approved')>Verified</option>
                        <option value="pending" @selected($filters['verification'] === 'pending')>Pending Verification</option>
                        <option value="none" @selected($filters['verification'] === 'none')>No Business Profile</option>
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>
            </div>
        </div>

        <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-center">
            <label class="relative sm:w-[176px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">From</span>
                <input id="vendorFrom" name="from" value="{{ $filters['from'] }}" type="date" aria-label="Registered from date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-11 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <label class="relative sm:w-[170px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">To</span>
                <input id="vendorTo" name="to" value="{{ $filters['to'] }}" type="date" aria-label="Registered to date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-8 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit"
                        class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11px] font-semibold text-white transition hover:bg-wine">
                    <x-admin.icon name="list-filter" :size="13" /> Apply Filters
                </button>
                <a href="{{ route('admin.vendors') }}" data-async-link data-async-reset
                   class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-[#f2ede5] px-4 text-[11px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                    <x-admin.icon name="rotate" :size="13" /> Clear Filters
                </a>
            </div>
        </div>
    </form>

    {{-- ============ Vendor accounts table ============ --}}
    <section data-async-region="results" data-async-links class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Vendor accounts">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pb-2.5 pt-3.5">
            <p class="text-[11px] font-semibold text-ink">
                {{ $vendors->total() }} {{ $vendors->total() === 1 ? 'vendor account' : 'vendor accounts' }} found
            </p>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.vendors') }}" data-async-reset class="inline-flex items-center gap-1.5 text-[10.5px] font-semibold text-wine transition hover:text-wine-dark">
                    <x-admin.icon name="rotate" :size="12" /> Clear filters
                </a>
            @endif
        </div>

        {{-- column headings (desktop only) --}}
        <div class="hidden px-4 pb-2.5 pt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63] xl:grid xl:grid-cols-[92px_minmax(0,1.35fr)_minmax(0,1.35fr)_minmax(0,1.25fr)_minmax(0,1.05fr)_minmax(0,.9fr)_minmax(0,.85fr)_88px] xl:gap-x-4">
            <span>Vendor ID</span>
            <span>Vendor Name &amp; Email</span>
            <span>Business Name</span>
            <span>Category &amp; Subcategory</span>
            <span>Verification Status</span>
            <span>Account Status</span>
            <span>Registered</span>
            <span class="text-right">Action</span>
        </div>

        <div id="vendorRows" class="divide-y divide-line/70 bg-white">
            @forelse ($vendors as $account)
                @php
                    $listings = $account->vendors;
                    $primary = $listings->first();
                    $statusKey = $account->account_status ?: \App\Models\User::ACCOUNT_STATUS_ACTIVE;
                    $status = $statusMeta[$statusKey] ?? [
                        'label' => $account->accountStatusLabel(),
                        'class' => 'bg-chip text-muted',
                        'icon' => 'shield',
                    ];

                    $verificationKey = $listings->isEmpty()
                        ? 'none'
                        : ($listings->contains(fn ($vendor): bool => $vendor->verification_status === 'approved') ? 'verified' : 'pending');
                    $verification = $verificationMeta[$verificationKey];
                @endphp

                <article data-row="{{ $account->getKey() }}" class="grid grid-cols-1 gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8] sm:grid-cols-2 xl:grid-cols-[92px_minmax(0,1.35fr)_minmax(0,1.35fr)_minmax(0,1.25fr)_minmax(0,1.05fr)_minmax(0,.9fr)_minmax(0,.85fr)_88px] xl:items-center xl:gap-x-4 xl:gap-y-0">

                    {{-- vendor id --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Vendor ID</p>
                        <span class="inline-flex items-center rounded-md bg-chip px-2 py-1 font-mono text-[9.5px] font-bold text-wine-dark">
                            Vendor #{{ $account->getKey() }}
                        </span>
                    </div>

                    {{-- vendor name + email --}}
                    <div class="flex min-w-0 items-start gap-2.5">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-[10px] font-extrabold text-wine-dark">
                            {{ $initials($account->name) }}
                        </span>
                        <div class="min-w-0">
                            <p class="mb-0.5 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Vendor Name &amp; Email</p>
                            <h3 class="truncate text-[11.5px] font-semibold leading-tight text-ink">{{ $account->name }}</h3>
                            <p class="mt-0.5 truncate text-[9.5px] text-muted">{{ $account->email }}</p>
                        </div>
                    </div>

                    {{-- business name --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Business Name</p>
                        @if ($primary)
                            <p class="truncate text-[10.5px] font-semibold leading-snug text-ink" title="{{ $primary->business_name }}">{{ $primary->business_name }}</p>
                            @if ($listings->count() > 1)
                                <p class="mt-0.5 text-[9px] leading-snug text-muted">
                                    {{ $listings->count() }} business listings linked &middot; counted once
                                </p>
                            @endif
                        @else
                            <p class="text-[10.5px] font-medium leading-snug text-muted">No business profile</p>
                        @endif
                    </div>

                    {{-- category + subcategory --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Category &amp; Subcategory</p>
                        @if ($primary)
                            <p class="truncate text-[10.5px] font-medium leading-snug text-ink">{{ $primary->category_label }}</p>
                            <p class="mt-0.5 truncate text-[9.5px] leading-snug text-muted">{{ $subcategoryLabel($primary->vendor_type) }}</p>
                        @else
                            <p class="text-[10.5px] leading-snug text-muted">Not provided</p>
                        @endif
                    </div>

                    {{-- verification status --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Verification Status</p>
                        <span class="inline-flex max-w-full items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $verification['class'] }}">
                            <x-admin.icon :name="$verification['icon']" :size="12" /> {{ $verification['label'] }}
                        </span>
                    </div>

                    {{-- account status --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Account Status</p>
                        <span class="inline-flex max-w-full items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $status['class'] }}">
                            <x-admin.icon :name="$status['icon']" :size="12" /> {{ $status['label'] }}
                        </span>
                    </div>

                    {{-- registration date --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Registered</p>
                        <p class="text-[10.5px] font-medium leading-snug text-ink">{{ $account->created_at?->format('M j, Y') ?? 'Unknown' }}</p>
                    </div>

                    {{-- action --}}
                    <div class="flex items-center xl:justify-end">
                        <a href="{{ route('admin.vendors.show', $account->getKey()) }}"
                           aria-label="View profile for {{ $account->name }}"
                           title="View profile"
                           class="inline-flex h-7 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md bg-white px-2.5 text-[9.5px] font-bold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                            View Profile <x-admin.icon name="eye" :size="12" />
                        </a>
                    </div>
                </article>
            @empty
                <div class="bg-white px-4 py-14 text-center">
                    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="store" :size="18" /></span>
                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">{{ $hasActiveFilters ? 'No vendors found' : 'No vendors yet' }}</h3>
                    <p class="mt-1 text-[12px] text-muted">
                        {{ $hasActiveFilters ? 'Try a different search or reset the filters.' : 'Registered vendor accounts will appear here.' }}
                    </p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.vendors') }}" data-async-reset class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:bg-wine">
                            <x-admin.icon name="rotate" :size="12" /> Reset filters
                        </a>
                    @endif
                </div>
            @endforelse
        </div>

        {{-- footer: note + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <p class="flex items-start gap-2">
                <x-admin.icon name="shield" :size="13" class="mt-px text-gold-ink" />
                <span>One row represents one vendor account. Multiple business listings owned by the same account (legacy demo data) are grouped and counted once. Account status is separate from verification, activation and Vendor Application decisions.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end lg:gap-4">
                <span class="font-semibold">
                    @if ($vendors->total() > 0)
                        Showing {{ $vendors->firstItem() }}&ndash;{{ $vendors->lastItem() }} of {{ $vendors->total() }} vendor accounts
                    @else
                        Showing 0 of 0 vendor accounts
                    @endif
                </span>
                @php
                    $pagerBase = 'inline-flex size-8 items-center justify-center rounded-md text-[11.5px] font-semibold transition ';
                    $pagerActive = 'bg-wine-dark text-white shadow-md shadow-wine/25';
                    $pagerIdle = 'bg-white text-ink shadow-sm hover:bg-chip';
                    $pagerDisabled = 'cursor-not-allowed text-muted-2/50';
                    $chevL = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
                    $chevR = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
                    $pageStart = max(1, $vendors->currentPage() - 2);
                    $pageEnd = min(max(1, $vendors->lastPage()), $vendors->currentPage() + 2);
                @endphp
                <nav class="flex items-center gap-1.5" aria-label="Pagination">
                    @if ($vendors->onFirstPage())
                        <span aria-disabled="true" aria-label="Previous page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevL !!}</span>
                    @else
                        <a href="{{ $vendors->previousPageUrl() }}" aria-label="Previous page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevL !!}</a>
                    @endif
                    @for ($page = $pageStart; $page <= $pageEnd; $page++)
                        @if ($page === $vendors->currentPage())
                            <span aria-current="page" class="{{ $pagerBase.$pagerActive }}">{{ $page }}</span>
                        @else
                            <a href="{{ $vendors->url($page) }}" class="{{ $pagerBase.$pagerIdle }}">{{ $page }}</a>
                        @endif
                    @endfor
                    @if ($vendors->hasMorePages())
                        <a href="{{ $vendors->nextPageUrl() }}" aria-label="Next page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevR !!}</a>
                    @else
                        <span aria-disabled="true" aria-label="Next page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevR !!}</span>
                    @endif
                </nav>
            </div>
        </div>
    </section>

</div>

{{-- ============ Vendor Management Guidelines dialog ============ --}}
<x-admin.dialog
    id="vendorGuidelinesDialog"
    title="Vendor Management Guidelines"
    description="How vendor accounts, business listings, account controls and CSV exports work in WeddingSphere Admin."
    :width="660">
    <x-slot:body>
        <div class="space-y-4 text-[11.5px] leading-relaxed text-muted">
            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">1. Purpose of Vendor Management</h3>
                <p class="mt-1">Vendor Management is a read-only directory of vendor accounts and their linked business listings. Use it to review account, verification, activation and business activity information, and to suspend, deactivate or reactivate a vendor account owner's sign-in access.</p>
                <p class="mt-1">The directory lists one row per vendor account. Legacy demo accounts that own several business listings are grouped under the same account so they are never counted as multiple vendors.</p>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">2. Vendor Management vs Vendor Applications</h3>
                <p class="mt-1">Vendor Applications is where new applications are reviewed, verification documents are accepted or replaced, decisions are recorded, and approved vendors are activated. Vendor Management never approves, rejects or activates an application and never changes submitted business details. When a business listing has an application, this module links to the existing review page.</p>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">3. Account Statuses</h3>
                <ul class="mt-1.5 space-y-1">
                    <li><strong class="font-semibold text-ink">Active:</strong> The vendor account owner can sign in and use the vendor portal.</li>
                    <li><strong class="font-semibold text-ink">Suspended:</strong> The owner is signed out and blocked from signing in until an administrator reactivates the account.</li>
                    <li><strong class="font-semibold text-ink">Deactivated:</strong> The owner is signed out and blocked from signing in until an administrator activates the account.</li>
                </ul>
                <p class="mt-1.5">Account status controls sign-in only. It is separate from email verification, vendor verification, activation readiness and public profile visibility. Accounts are never deleted from this module.</p>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">4. Verification, Activation &amp; Public Visibility</h3>
                <ul class="mt-1.5 space-y-1">
                    <li><strong class="font-semibold text-ink">Verification status:</strong> Shows whether the vendor's business listing has been approved as verified or is still pending verification. Accounts with no business listing show as No Business Profile.</li>
                    <li><strong class="font-semibold text-ink">Activation status:</strong> Shows whether an approved vendor has completed the separate activation step for its storefront.</li>
                    <li><strong class="font-semibold text-ink">Public visibility:</strong> A business is publicly visible only when its verification is approved and either activation is active or it is a legacy directory listing with no linked application. These statuses are never changed from Vendor Management.</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">5. How Account Controls Work</h3>
                <ul class="mt-1.5 space-y-1">
                    <li>Open a vendor profile and choose <strong class="font-semibold text-ink">Suspend Account</strong>, <strong class="font-semibold text-ink">Deactivate Account</strong>, <strong class="font-semibold text-ink">Reactivate Account</strong> or <strong class="font-semibold text-ink">Activate Account</strong> from the profile header.</li>
                    <li>A confirmation dialog explains the consequence and requires a reason before the status can change.</li>
                    <li>The change is saved to account status history and the Admin audit log with the acting administrator.</li>
                    <li>Only the vendor account owner's sign-in status changes. Vendor Applications, documents, verification status, business listings, inquiries, reviews and packages are not modified or bulk-edited.</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">6. Handling Vendor Information</h3>
                <ul class="mt-1.5 space-y-1">
                    <li>Profile pages are read-only. Administrators cannot edit vendor names, contact details, business descriptions, categories or pricing here.</li>
                    <li>Private verification document paths, passwords, tokens, security settings and customer conversations are never shown.</li>
                    <li>Business activity displays real supported counts only. Inquiries are quote or availability requests and are not confirmed bookings, contracts, payments or revenue.</li>
                    <li>Account history shows genuine account status changes and linked audit entries only.</li>
                </ul>
            </section>

            <section class="rounded-lg bg-field p-3.5 ring-1 ring-line/60">
                <h3 class="text-[10px] font-bold uppercase tracking-[.1em] text-wine-dark">7. CSV Export</h3>
                <p class="mt-1">CSV Export downloads every vendor account matching the current search, tab and filters, not just the current page. It includes Vendor ID, Vendor Name, Email, Business Name, Category, Subcategory, Verification Status, Account Status and Registration Date. Sensitive credentials and private data are excluded, and cells are protected against spreadsheet formula injection.</p>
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

@endsection

@push('scripts')
<script>
(function () {
    var guidelinesDialog = document.getElementById('vendorGuidelinesDialog');
    if (guidelinesDialog) {
        document.addEventListener('click', function (event) {
            var opener = event.target.closest && event.target.closest('[data-vendor-guidelines-open]');
            if (opener && !guidelinesDialog.open) guidelinesDialog.showModal();
        });

        guidelinesDialog.addEventListener('click', function (event) {
            if (event.target === guidelinesDialog) {
                guidelinesDialog.close();
                return;
            }

            var closer = event.target.closest('[data-dialog-close]');
            if (closer && guidelinesDialog.contains(closer)) {
                guidelinesDialog.close();
            }
        });
    }
})();
</script>
@endpush
