@extends('layouts.admin')

@section('title', $account->name.' - Vendor Profile - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     READ-ONLY VENDOR PROFILE: account overview, account details,
     business information (including optional Vendor Application
     link), real business activity counts and genuine account
     history served by App\Http\Controllers\Admin\VendorManagementController@show.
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

    $statusKey = $account->account_status ?: \App\Models\User::ACCOUNT_STATUS_ACTIVE;
    $status = $statusMeta[$statusKey] ?? [
        'label' => $account->accountStatusLabel(),
        'class' => 'bg-chip text-muted',
        'icon' => 'shield',
    ];
    $transitions = $account->availableStatusTransitions();
    $verified = $account->email_verified_at !== null;

    $hasApprovedListing = $vendorListings->contains(
        fn (\App\Models\Vendor $vendor): bool => $vendor->verification_status === 'approved',
    );
    $verificationKey = $vendorListings->isEmpty()
        ? 'none'
        : ($hasApprovedListing ? 'verified' : 'pending');
    $verification = $verificationMeta[$verificationKey];

    $primaryBusinessName = $primaryVendor?->business_name ?: 'No business profile';

    $applicationsByVendor = $applications
        ->filter(fn (\App\Models\VendorApplication $application): bool => $application->vendor_id !== null)
        ->keyBy('vendor_id');

    $unlinkedApplications = $applications
        ->filter(fn (\App\Models\VendorApplication $application): bool => $application->vendor_id === null);

    $subcategoryLabel = function (?string $vendorType): string {
        if (! filled($vendorType)) {
            return 'Not classified';
        }

        return \App\Models\Vendor::CLASSIFICATIONS[$vendorType]['label']
            ?? ucfirst(str_replace(['-', '_'], ' ', (string) $vendorType));
    };

    $activationMeta = function (?string $activationStatus): array {
        return $activationStatus === 'active'
            ? ['label' => 'Active', 'class' => 'bg-[#e4efe6] text-[#3b7a52]', 'icon' => 'circle-check']
            : ['label' => 'Not Ready', 'class' => 'bg-chip text-muted', 'icon' => 'clock'];
    };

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

    $formatDateTime = function ($value): string {
        if (! $value) {
            return 'Not recorded';
        }

        return $value->copy()->setTimezone('Asia/Colombo')->format('M j, Y g:i A');
    };

    $tabs = [
        'overview' => ['label' => 'Overview', 'icon' => 'layout-grid'],
        'account' => ['label' => 'Account Information', 'icon' => 'user'],
        'business' => ['label' => 'Business Information', 'icon' => 'store'],
        'activity' => ['label' => 'Business Activity', 'icon' => 'trending-up'],
        'history' => ['label' => 'Account History', 'icon' => 'history'],
    ];

    $domainMeta = [
        'esc' => ['label' => 'Payments & Finance', 'icon' => 'banknote', 'class' => 'bg-[#fedb9b] text-[#8a5a10]'],
        'int' => ['label' => 'Compliance', 'icon' => 'gavel', 'class' => 'bg-[#f3e7e5] text-wine-dark'],
        'sec' => ['label' => 'Security & Login', 'icon' => 'shield', 'class' => 'bg-[#fddcdc] text-[#b3303f]'],
        'ven' => ['label' => 'Vendor Management', 'icon' => 'badge-check', 'class' => 'bg-[#f1ebe6] text-ink'],
        'usr' => ['label' => 'User Management', 'icon' => 'users', 'class' => 'bg-[#e4efe6] text-[#3b7a52]'],
        'cfg' => ['label' => 'Platform Settings', 'icon' => 'settings', 'class' => 'bg-chip text-wine-dark'],
    ];
@endphp

<div data-admin-async>

    {{-- ============ Breadcrumb + title + actions ============ --}}
    <x-admin.page-header
        crumb="Vendor Management"
        :title="$account->name"
        description="Read-only vendor profile with account details, business information, real activity counts and genuine account history.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                <x-admin.icon :name="$status['icon']" :size="11" /> {{ $status['label'] }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.vendors') }}"
           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="chevron-left" :size="13" /> Back to Vendor Directory
        </a>

        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Account Controls">
            @forelse ($transitions as $targetStatus)
                @php
                    $actionLabel = match ($targetStatus) {
                        \App\Models\User::ACCOUNT_STATUS_SUSPENDED => 'Suspend Account',
                        \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => 'Deactivate Account',
                        default => $statusKey === \App\Models\User::ACCOUNT_STATUS_SUSPENDED ? 'Reactivate Account' : 'Activate Account',
                    };
                    $buttonClass = match ($targetStatus) {
                        \App\Models\User::ACCOUNT_STATUS_SUSPENDED => 'bg-gold-bg text-gold-ink hover:bg-[#fbe0ad]',
                        \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => 'bg-[#fde0e0] text-[#b3303f] hover:bg-[#fbd0d0]',
                        default => 'bg-wine-dark text-white hover:bg-wine',
                    };
                @endphp
                <button type="button"
                        data-status-open
                        data-status="{{ $targetStatus }}"
                        data-current="{{ $statusKey }}"
                        data-account-kind="vendor"
                        data-user="{{ $account->name }}"
                        data-action="{{ route('admin.vendors.status.update', $account->getKey()) }}"
                        class="inline-flex h-8 items-center justify-center whitespace-nowrap rounded-lg px-3.5 text-[11px] font-semibold shadow-[0_1px_2px_rgba(92,19,46,.15)] transition hover:-translate-y-0.5 {{ $buttonClass }}">
                    {{ $actionLabel }}
                </button>
            @empty
                <span class="text-[10.5px] text-muted">No account status actions available</span>
            @endforelse
        </div>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" data-async-flash class="mt-3.5 flex items-start gap-2 rounded-xl bg-[#e4efe6] px-4 py-3 text-[11.5px] font-medium text-[#2f7544] ring-1 ring-[#c6dfcc]">
            <x-admin.icon name="circle-check" :size="15" class="mt-px shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" data-async-flash class="mt-3.5 rounded-xl bg-[#fde0e0] px-4 py-3 text-[11.5px] font-medium text-[#b3303f] ring-1 ring-[#f4c2c2]">
            <p class="font-bold">The account status could not be changed.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ============ Vendor profile header ============ --}}
    <section class="mt-3.5 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] sm:p-5" aria-label="Vendor profile header">
        <div class="flex flex-col gap-4">
            <div class="flex min-w-0 items-start gap-3.5 sm:items-center">
                <span class="inline-flex size-12 shrink-0 items-center justify-center rounded-xl bg-chip text-[14px] font-extrabold text-wine-dark">
                    {{ $initials($account->name) }}
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor Name</p>
                    <h2 class="break-words font-serif text-[20px] font-semibold leading-tight text-wine-dark sm:text-[22px]">{{ $account->name }}</h2>
                    <p class="mt-1 break-words text-[11.5px] font-medium text-ink sm:whitespace-nowrap">{{ $account->email }}</p>
                    <p class="mt-0.5 text-[10.5px] text-muted">{{ $account->phone ?: 'No phone number' }}</p>
                </div>
            </div>

            <dl class="grid grid-cols-2 gap-x-6 gap-y-3 border-t border-line/60 pt-4 sm:grid-cols-3 xl:grid-cols-5">
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor ID</dt>
                    <dd class="mt-1 font-mono text-[10.5px] font-bold text-wine-dark">Vendor #{{ $account->getKey() }}</dd>
                </div>
                <div class="col-span-1 sm:col-span-2 xl:col-span-1">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Business Name</dt>
                    <dd class="mt-1 break-words text-[11px] font-semibold text-ink">{{ $primaryBusinessName }}</dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Account Status</dt>
                    <dd class="mt-1">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                            <x-admin.icon :name="$status['icon']" :size="10" /> {{ $status['label'] }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Verification Status</dt>
                    <dd class="mt-1">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $verification['class'] }}">
                            <x-admin.icon :name="$verification['icon']" :size="10" /> {{ $verification['label'] }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Registration Date</dt>
                    <dd class="mt-1 text-[11px] font-semibold text-ink">{{ $account->created_at?->format('M j, Y') ?? 'Unknown' }}</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- ============ Profile tabs ============ --}}
    <nav data-async-region="tabs" data-async-links class="mt-4 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         role="tablist" aria-label="Vendor profile sections">
        @foreach ($tabs as $key => $meta)
            <a href="{{ route('admin.vendors.show', ['user' => $account->getKey(), 'tab' => $key]) }}"
               role="tab" data-profile-tab="{{ $key }}"
               aria-selected="{{ $tab === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-1.5 whitespace-nowrap rounded-lg px-3.5 py-2 text-[11.5px] font-medium text-[#4a3a3f] transition
                      hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                <x-admin.icon :name="$meta['icon']" :size="13" />
                {{ $meta['label'] }}
            </a>
        @endforeach
    </nav>

    <div data-async-region="panel">
    {{-- ============================================================
         TAB: OVERVIEW
         ============================================================ --}}
    @if ($tab === 'overview')
        <div class="mt-4 grid gap-4 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)]">

            {{-- Account overview --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Account overview">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="user" :size="14" /></span>
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Account Overview</h2>
                    <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Read only</span>
                </div>

                <dl class="mt-3 grid gap-x-5 gap-y-3 sm:grid-cols-2">
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor Name</dt>
                        <dd class="mt-0.5 break-words text-[11.5px] font-medium text-ink">{{ $account->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor ID</dt>
                        <dd class="mt-0.5 font-mono text-[11px] font-semibold text-wine-dark">Vendor #{{ $account->getKey() }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Business Name</dt>
                        <dd class="mt-0.5 break-words text-[11.5px] font-medium text-ink">{{ $primaryBusinessName }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Type</dt>
                        <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $account->accountTypeLabel() }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Status</dt>
                        <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $status['label'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Verification Status</dt>
                        <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $verification['label'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Email Verification</dt>
                        <dd class="mt-0.5 text-[11.5px] font-medium text-ink">
                            {{ $verified ? 'Verified on '.$account->email_verified_at->format('M j, Y') : 'Not verified' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Registration Date</dt>
                        <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $formatDateTime($account->created_at) }}</dd>
                    </div>
                </dl>

                <p class="mt-3 rounded-lg bg-bg-soft px-3 py-2 text-[10px] leading-relaxed text-muted">
                    Account status controls only the vendor account owner's sign-in access. It is separate from verification, activation, public visibility and Vendor Application decisions.
                </p>
            </section>

            {{-- Business snapshot --}}
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Business snapshot">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="store" :size="14" /></span>
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Business Snapshot</h2>
                    <span class="ml-auto text-[10px] text-muted">
                        {{ $vendorListings->count() }} {{ $vendorListings->count() === 1 ? 'listing' : 'listings' }}
                    </span>
                </div>

                @if ($primaryVendor)
                    @php
                        $primaryActivation = $activationMeta($primaryVendor->activation_status);
                    @endphp
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="break-words text-[12.5px] font-semibold text-ink">{{ $primaryVendor->business_name }}</h3>
                                <p class="mt-0.5 text-[10px] text-muted">
                                    {{ $primaryVendor->category_label }} &middot; {{ $subcategoryLabel($primaryVendor->vendor_type) }}
                                </p>
                            </div>
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $isPrimaryPublic ? 'bg-[#e4efe6] text-[#3b7a52]' : 'bg-chip text-muted' }}">
                                <x-admin.icon :name="$isPrimaryPublic ? 'eye' : 'lock'" :size="10" />
                                {{ $isPrimaryPublic ? 'Publicly visible' : 'Not publicly visible' }}
                            </span>
                        </div>

                        <dl class="mt-2.5 grid gap-x-4 gap-y-2 text-[10px] sm:grid-cols-3">
                            <div>
                                <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Location</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $primaryVendor->locationLabel }}</dd>
                            </div>
                            <div>
                                <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Verification</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ ucfirst((string) $primaryVendor->verification_status) }}</dd>
                            </div>
                            <div>
                                <dt class="font-bold uppercase tracking-[.06em] text-muted-2">Activation</dt>
                                <dd class="mt-0.5 font-medium text-ink">{{ $primaryActivation['label'] }}</dd>
                            </div>
                        </dl>

                        @if ($primaryApplication)
                            <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 ring-1 ring-line/60">
                                <div class="min-w-0">
                                    <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor Application</p>
                                    <p class="mt-0.5 text-[10.5px] font-semibold text-ink">
                                        {{ $primaryApplication->statusLabel() }}
                                        <span class="font-normal text-muted">({{ $primaryApplication->isDemo() ? 'Demo Application' : 'Live Application' }})</span>
                                    </p>
                                </div>
                                <a href="{{ route('admin.vendor-applications.show', $primaryApplication->getKey()) }}"
                                   class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-md bg-[#f2ede5] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                    Open Vendor Application Review <x-admin.icon name="external-link" :size="11" />
                                </a>
                            </div>
                        @else
                            <p class="mt-2.5 rounded-lg bg-white px-3 py-2 text-[10px] leading-relaxed text-muted ring-1 ring-line/60">
                                No Vendor Application linked. This is a legacy directory or standalone storefront profile.
                            </p>
                        @endif
                    </div>

                    @if ($vendorListings->count() > 1)
                        <p class="mt-2.5 flex items-start gap-1.5 rounded-lg bg-gold-bg/60 px-3 py-2 text-[10px] leading-relaxed text-gold-ink">
                            <x-admin.icon name="shield" :size="12" class="mt-px shrink-0" />
                            <span>Legacy demo account: this vendor account owns {{ $vendorListings->count() }} business listings. They are grouped under this account and counted once as one vendor.</span>
                        </p>
                    @endif

                    <a href="{{ route('admin.vendors.show', ['user' => $account->getKey(), 'tab' => 'business']) }}"
                       class="mt-3 inline-flex items-center gap-1.5 text-[10.5px] font-semibold text-wine transition hover:text-wine-dark">
                        View business information <x-admin.icon name="arrow-right" :size="12" />
                    </a>
                @else
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-6 text-center">
                        <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="store" :size="16" /></span>
                        <p class="mt-2 text-[11px] font-semibold text-ink">No business profile linked</p>
                        <p class="mt-0.5 text-[10px] text-muted">This vendor account has no business listing records yet.</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Compact activity strip --}}
        <section class="mt-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Activity snapshot">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="trending-up" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Activity Snapshot</h2>
                <a href="{{ route('admin.vendors.show', ['user' => $account->getKey(), 'tab' => 'activity']) }}"
                   class="ml-auto inline-flex items-center gap-1 text-[10.5px] font-semibold text-wine transition hover:text-wine-dark">
                    Full business activity <x-admin.icon name="arrow-right" :size="12" />
                </a>
            </div>
            <dl class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-6">
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Business Listings</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($activity['listings_total']) }}</dd>
                </div>
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Public Listings</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-[#3b7a52]">{{ number_format($activity['listings_public']) }}</dd>
                </div>
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Inquiries</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($activity['inquiries_total']) }}</dd>
                </div>
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Reviews</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($activity['reviews_total']) }}</dd>
                </div>
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Packages</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($activity['packages_total']) }}</dd>
                </div>
                <div class="rounded-lg bg-bg-soft px-3.5 py-2.5 ring-1 ring-line/60">
                    <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Saved by Couples</dt>
                    <dd class="mt-1 text-[16px] font-bold leading-none text-ink">{{ number_format($activity['saved_count']) }}</dd>
                </div>
            </dl>
            <p class="mt-2 text-[9.5px] text-muted-2">Inquiries are quote or availability requests, not confirmed bookings, payments or revenue.</p>
        </section>

    {{-- ============================================================
         TAB: ACCOUNT INFORMATION (read-only)
         ============================================================ --}}
    @elseif ($tab === 'account')
        <section class="mt-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Account information">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="id-card" :size="14" /></span>
                <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Account Information</h2>
                <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Read only</span>
            </div>

            <dl class="mt-3 grid gap-x-6 gap-y-3.5 sm:grid-cols-2 xl:grid-cols-3">
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Full Name</dt>
                    <dd class="mt-0.5 break-words text-[11.5px] font-medium text-ink">{{ $account->name }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor ID</dt>
                    <dd class="mt-0.5 font-mono text-[11px] font-semibold text-wine-dark">Vendor #{{ $account->getKey() }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Type</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $account->accountTypeLabel() }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Email Address</dt>
                    <dd class="mt-0.5 break-all text-[11.5px] font-medium text-ink">{{ $account->email }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Phone Number</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $account->phone ?: 'Not provided' }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Account Status</dt>
                    <dd class="mt-0.5">
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $status['class'] }}">
                            <x-admin.icon :name="$status['icon']" :size="10" /> {{ $status['label'] }}
                        </span>
                    </dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Email Verification</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">
                        {{ $verified ? 'Verified on '.$account->email_verified_at->format('M j, Y') : 'Not verified' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Registered</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $formatDateTime($account->created_at) }}</dd>
                </div>
                <div>
                    <dt class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Last Updated</dt>
                    <dd class="mt-0.5 text-[11.5px] font-medium text-ink">{{ $formatDateTime($account->updated_at) }}</dd>
                </div>
            </dl>

            <p class="mt-4 rounded-lg bg-bg-soft px-3 py-2 text-[10px] leading-relaxed text-muted">
                Administrators cannot edit vendor account details here. Passwords, remember tokens, security settings, notification preferences and private profile files are never exposed in Vendor Management. Use Account Controls in the header to change the account owner's sign-in status; that never modifies business listings or Vendor Applications.
            </p>
        </section>

    {{-- ============================================================
         TAB: BUSINESS INFORMATION (read-only)
         ============================================================ --}}
    @elseif ($tab === 'business')
        <div class="mt-4 space-y-4">
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Business information">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="store" :size="14" /></span>
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Business Information</h2>
                    <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Read only</span>
                </div>

                <p class="mt-2 text-[10.5px] leading-relaxed text-muted">
                    Read-only business listing details for this vendor account. Verification, activation, review decisions and document requests are handled in Vendor Applications and are never changed from this profile.
                </p>

                @if ($vendorListings->isEmpty())
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-8 text-center">
                        <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="store" :size="16" /></span>
                        <p class="mt-2 text-[11.5px] font-semibold text-ink">No business profile linked</p>
                        <p class="mt-0.5 text-[10.5px] text-muted">This vendor account has no business listing details yet.</p>
                    </div>
                @else
                    <div class="mt-3 space-y-3">
                        @foreach ($vendorListings as $listing)
                            @php
                                $listingActivation = $activationMeta($listing->activation_status);
                                $listingApplication = $applicationsByVendor->get($listing->getKey());
                                $listingVerification = $listing->verification_status === 'approved'
                                    ? $verificationMeta['verified']
                                    : $verificationMeta['pending'];
                                $listingPublic = $listing->verification_status === 'approved'
                                    && ($listing->activation_status === 'active' || ! $listingApplication);
                                $highlights = is_array($listing->highlights) ? array_values(array_filter($listing->highlights, fn ($tag) => filled($tag))) : [];
                                $specialties = is_array($listing->specialties) ? array_values(array_filter($listing->specialties, fn ($tag) => filled($tag))) : [];
                            @endphp

                            <article class="rounded-lg bg-bg-soft px-3.5 py-3.5 ring-1 ring-line/60">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <h3 class="break-words text-[12.5px] font-semibold text-ink">{{ $listing->business_name }}</h3>
                                            @if ($loop->first)
                                                <span class="rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-wine-dark">Primary listing</span>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 break-all text-[9.5px] text-muted-2">Storefront: {{ $listing->slug }}</p>
                                    </div>
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $listingPublic ? 'bg-[#e4efe6] text-[#3b7a52]' : 'bg-chip text-muted' }}">
                                        <x-admin.icon :name="$listingPublic ? 'eye' : 'lock'" :size="10" />
                                        {{ $listingPublic ? 'Publicly visible' : 'Not publicly visible' }}
                                    </span>
                                </div>

                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $listingVerification['class'] }}">
                                        <x-admin.icon :name="$listingVerification['icon']" :size="10" /> {{ $listingVerification['label'] }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $listingActivation['class'] }}">
                                        <x-admin.icon :name="$listingActivation['icon']" :size="10" /> Activation: {{ $listingActivation['label'] }}
                                    </span>
                                </div>

                                <dl class="mt-3 grid gap-x-5 gap-y-2.5 text-[10.5px] sm:grid-cols-2 xl:grid-cols-4">
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Category</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $listing->category_label }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Subcategory</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $subcategoryLabel($listing->vendor_type) }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Location &amp; Coverage</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $listing->locationLabel }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Business Registration No.</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $listing->business_registration_no ?: 'Not provided' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Contact Email</dt>
                                        <dd class="mt-0.5 break-all font-medium text-ink">{{ $listing->contact_email ?: 'Not provided' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Contact Phone</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $listing->contact_phone ?: 'Not provided' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Website</dt>
                                        <dd class="mt-0.5 break-all font-medium text-ink">{{ $listing->website_url ?: 'Not provided' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Starting Price</dt>
                                        <dd class="mt-0.5 font-medium text-ink">
                                            @if ((float) $listing->starting_price > 0)
                                                LKR {{ number_format((float) $listing->starting_price, 2) }}
                                                @if ($listing->price_note)
                                                    <span class="block text-[9.5px] font-normal text-muted">{{ $listing->price_note }}</span>
                                                @endif
                                            @else
                                                Not provided
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Activated</dt>
                                        <dd class="mt-0.5 font-medium text-ink">
                                            {{ $listing->activated_at ? $formatDateTime($listing->activated_at) : 'Not activated' }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Application</dt>
                                        <dd class="mt-0.5 font-medium text-ink">
                                            @if ($listingApplication)
                                                <a href="{{ route('admin.vendor-applications.show', $listingApplication->getKey()) }}"
                                                   class="inline-flex items-center gap-1 font-semibold text-wine underline decoration-wine/30 underline-offset-2 transition hover:text-wine-dark">
                                                    {{ $listingApplication->statusLabel() }}
                                                    <x-admin.icon name="external-link" :size="11" />
                                                </a>
                                                <span class="block text-[9.5px] font-normal text-muted">
                                                    {{ $listingApplication->isDemo() ? 'Demo Application' : 'Live Application' }} &middot; submitted {{ $formatDateTime($listingApplication->created_at) }}
                                                </span>
                                            @else
                                                Not linked
                                            @endif
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[8.5px] font-bold uppercase tracking-[.06em] text-muted-2">Listing Added</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $formatDateTime($listing->created_at) }}</dd>
                                    </div>
                                </dl>

                                <div class="mt-3 rounded-lg bg-white px-3 py-2.5 ring-1 ring-line/60">
                                    <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Description</p>
                                    <p class="mt-1 whitespace-pre-line break-words text-[10.5px] leading-relaxed text-ink">
                                        {{ $listing->description ?: 'No business description provided.' }}
                                    </p>

                                    @if ($specialties !== [] || $highlights !== [])
                                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                                            @foreach ($specialties as $tag)
                                                <span class="rounded-full bg-chip px-2 py-0.5 text-[9px] font-medium text-wine-dark">{{ $tag }}</span>
                                            @endforeach
                                            @foreach ($highlights as $tag)
                                                <span class="rounded-full bg-gold-bg px-2 py-0.5 text-[9px] font-medium text-gold-ink">{{ $tag }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @if ($listingApplication)
                                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 ring-1 ring-line/60">
                                        <div class="min-w-0">
                                            <p class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Vendor Application Review</p>
                                            <p class="mt-0.5 text-[10px] text-muted">
                                                {{ $listingApplication->business_name ?: $listing->business_name }} &middot; {{ $listingApplication->statusLabel() }}
                                            </p>
                                        </div>
                                        <a href="{{ route('admin.vendor-applications.show', $listingApplication->getKey()) }}"
                                           class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-md bg-[#f2ede5] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                            Open Vendor Application Review <x-admin.icon name="external-link" :size="11" />
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif

                @if ($unlinkedApplications->isNotEmpty())
                    <div class="mt-3 rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                        <h3 class="text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">Related Vendor Applications Without a Listing</h3>
                        <div class="mt-2 space-y-1.5">
                            @foreach ($unlinkedApplications as $application)
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-white px-3 py-2 ring-1 ring-line/60">
                                    <div class="min-w-0">
                                        <p class="text-[10.5px] font-semibold text-ink">{{ $application->business_name ?: 'Untitled application' }}</p>
                                        <p class="mt-0.5 text-[9.5px] text-muted">
                                            {{ $application->statusLabel() }} &middot; {{ $application->isDemo() ? 'Demo Application' : 'Live Application' }}
                                        </p>
                                    </div>
                                    <a href="{{ route('admin.vendor-applications.show', $application->getKey()) }}"
                                       class="inline-flex h-7 shrink-0 items-center gap-1.5 rounded-md bg-[#f2ede5] px-2.5 text-[10px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                        Open Vendor Application Review <x-admin.icon name="external-link" :size="11" />
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <p class="mt-3 text-[9.5px] leading-relaxed text-muted-2">
                    Private verification document paths, uploaded files, authentication secrets and customer inquiry conversations are never shown on this profile. Business details are owned by the vendor and reviewed through Vendor Applications.
                </p>
            </section>
        </div>

    {{-- ============================================================
         TAB: BUSINESS ACTIVITY (real supported metrics only)
         ============================================================ --}}
    @elseif ($tab === 'activity')
        <div class="mt-4 space-y-4">
            <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Business activity">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="trending-up" :size="14" /></span>
                    <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Business Activity</h2>
                    <span class="ml-auto rounded-full bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-muted">Real data only</span>
                </div>

                <p class="mt-2 text-[10.5px] leading-relaxed text-muted">
                    Real counts recorded on this vendor account's business listings. Inquiries are quote or availability requests, not confirmed bookings, contracts, payments or revenue. The platform does not yet persist booking, payment or payout records for this module, so none of those figures are shown or estimated.
                </p>

                {{-- Listings & visibility --}}
                <div class="mt-4">
                    <h3 class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Listings &amp; Public Visibility</h3>
                    <dl class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Business Listings</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">{{ number_format($activity['listings_total']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Publicly Visible Listings</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-[#3b7a52]">{{ number_format($activity['listings_public']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Saved by Couples</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">{{ number_format($activity['saved_count']) }}</dd>
                        </div>
                    </dl>
                </div>

                {{-- Inquiry activity --}}
                <div class="mt-4">
                    <h3 class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Inquiry Activity (not bookings)</h3>
                    <dl class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Total Inquiries</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">{{ number_format($activity['inquiries_total']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">New Inquiries</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-gold-ink">{{ number_format($activity['inquiries_new']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Confirmed Inquiries</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-[#3b7a52]">{{ number_format($activity['inquiries_confirmed']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Declined Inquiries</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-[#b3303f]">{{ number_format($activity['inquiries_declined']) }}</dd>
                        </div>
                    </dl>
                    <p class="mt-2 rounded-lg bg-gold-bg/60 px-3 py-2 text-[10px] leading-relaxed text-gold-ink">
                        Inquiry figures count quote and availability requests only. They are not bookings, contracts, confirmed revenue, invoices or payouts. Couple names, emails, phone numbers and private messages are not exposed here.
                    </p>
                </div>

                {{-- Reviews & packages --}}
                <div class="mt-4">
                    <h3 class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reviews &amp; Price Packages</h3>
                    <dl class="mt-2 grid grid-cols-2 gap-2.5 sm:grid-cols-5">
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Total Reviews</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">{{ number_format($activity['reviews_total']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Verified Reviews</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-[#3b7a52]">{{ number_format($activity['reviews_verified']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Average Rating</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">
                                {{ $activity['reviews_average'] !== null ? number_format($activity['reviews_average'], 2) : 'No ratings' }}
                            </dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Price Packages</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-ink">{{ number_format($activity['packages_total']) }}</dd>
                        </div>
                        <div class="rounded-lg bg-bg-soft px-3.5 py-3 ring-1 ring-line/60">
                            <dt class="text-[8.5px] font-bold uppercase tracking-[.08em] text-muted-2">Active Packages</dt>
                            <dd class="mt-1 text-[18px] font-bold leading-none text-[#3b7a52]">{{ number_format($activity['packages_active']) }}</dd>
                        </div>
                    </dl>
                </div>

                @if ($vendorListings->isEmpty())
                    <p class="mt-4 rounded-lg bg-bg-soft px-3 py-3 text-[10.5px] leading-relaxed text-muted">
                        This vendor account has no business listing, so there is no listing-level activity to report yet.
                    </p>
                @endif
            </section>
        </div>

    {{-- ============================================================
         TAB: ACCOUNT HISTORY (genuine status history + audit log)
         ============================================================ --}}
    @else
        <div class="mt-4 space-y-4">
            {{-- Account status history --}}
            <section class="overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Account status history">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 px-4 py-3.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="history" :size="14" /></span>
                        <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Account Status History</h2>
                    </div>
                    <span class="text-[10px] text-muted">{{ $statusHistory->count() }} {{ $statusHistory->count() === 1 ? 'change' : 'changes' }} recorded</span>
                </div>

                @forelse ($statusHistory as $entry)
                    @php
                        $previousMeta = $statusMeta[$entry->previous_status] ?? ['label' => \App\Models\User::accountStatusLabelFor($entry->previous_status), 'class' => 'bg-chip text-muted'];
                        $newMeta = $statusMeta[$entry->new_status] ?? ['label' => \App\Models\User::accountStatusLabelFor($entry->new_status), 'class' => 'bg-chip text-muted'];
                    @endphp
                    <article class="grid gap-2.5 border-b border-line/60 px-4 py-3.5 last:border-b-0 sm:grid-cols-[minmax(0,240px)_minmax(0,1fr)] sm:gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-bold {{ $previousMeta['class'] }}">{{ $previousMeta['label'] }}</span>
                                <x-admin.icon name="arrow-right" :size="11" class="text-muted-2" />
                                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-bold {{ $newMeta['class'] }}">{{ $newMeta['label'] }}</span>
                            </div>
                            <p class="mt-1.5 text-[9.5px] text-muted">Changed by <strong class="font-semibold text-ink">{{ $entry->changedBy?->name ?: 'Administrator unavailable' }}</strong></p>
                            <p class="mt-0.5 text-[9.5px] text-muted-2">{{ $formatDateTime($entry->created_at) }}</p>
                        </div>
                        <div class="min-w-0 rounded-lg bg-bg-soft px-3 py-2">
                            <p class="text-[9px] font-bold uppercase tracking-[.08em] text-muted-2">Reason</p>
                            <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-ink">{{ $entry->reason }}</p>
                        </div>
                    </article>
                @empty
                    <div class="px-4 py-10 text-center">
                        <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="history" :size="16" /></span>
                        <p class="mt-2 text-[11.5px] font-semibold text-ink">No status changes recorded</p>
                        <p class="mt-0.5 text-[10.5px] text-muted">This account is {{ $status['label'] }} and has no earlier account status history.</p>
                    </div>
                @endforelse
            </section>

            {{-- Relevant audit activity --}}
            <section class="overflow-hidden rounded-xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Relevant system activity">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 px-4 py-3.5">
                    <div class="flex items-center gap-2">
                        <span class="inline-flex size-7 items-center justify-center rounded-lg bg-chip text-wine-dark"><x-admin.icon name="scroll" :size="14" /></span>
                        <h2 class="font-serif text-[17px] font-semibold text-wine-dark">Relevant System Activity</h2>
                    </div>
                    <span class="text-[10px] text-muted">From the Admin audit log</span>
                </div>

                @forelse ($activityLogs as $log)
                    @php
                        $domain = $domainMeta[$log->domain] ?? [
                            'label' => \Illuminate\Support\Str::headline((string) $log->domain),
                            'icon' => 'hash',
                            'class' => 'bg-chip text-wine-dark',
                        ];
                    @endphp
                    <article class="flex flex-col gap-2 border-b border-line/60 px-4 py-3.5 last:border-b-0 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[9px] font-bold {{ $domain['class'] }}">
                                    <x-admin.icon :name="$domain['icon']" :size="10" /> {{ $domain['label'] }}
                                </span>
                                <span class="text-[9.5px] text-muted-2">{{ $formatDateTime($log->occurred_at) }}</span>
                            </div>
                            <h3 class="mt-1.5 text-[11.5px] font-semibold leading-snug text-ink">{{ $log->title }}</h3>
                            @if ($log->summary || $log->description)
                                <p class="mt-0.5 break-words text-[10.5px] leading-relaxed text-muted">{{ $log->summary ?: $log->description }}</p>
                            @endif
                            <p class="mt-1 text-[9.5px] text-muted-2">By {{ $log->actor_name ?: 'Unknown actor' }}{{ $log->actor_role ? ' ('.$log->actor_role.')' : '' }}</p>
                        </div>
                        <span class="shrink-0 font-mono text-[9px] text-muted-2" title="{{ $log->event_id }}">{{ $log->event_id }}</span>
                    </article>
                @empty
                    <div class="px-4 py-10 text-center">
                        <span class="mx-auto inline-flex size-10 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="scroll" :size="16" /></span>
                        <p class="mt-2 text-[11.5px] font-semibold text-ink">No related activity recorded</p>
                        <p class="mt-0.5 text-[10.5px] text-muted">Audit entries linked to this account or its Vendor Applications will appear here.</p>
                    </div>
                @endforelse
            </section>

            <p class="rounded-lg bg-white px-3.5 py-2.5 text-[9.5px] leading-relaxed text-muted shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                Only genuine account status changes and linked Admin audit entries are listed. No synthetic or preview history is generated.
            </p>
        </div>
    @endif
    </div>

</div>

@if (count($transitions) > 0)
    <x-admin.account-status-dialog />
@endif

@endsection
