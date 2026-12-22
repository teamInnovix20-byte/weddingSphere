@extends('layouts.admin')

@section('title', 'User Management - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: live directory counts, search, filters,
     pagination and account status actions are served by
     App\Http\Controllers\Admin\UserManagementController.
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

    $typeTabs = [
        ['all', 'All Accounts', $counts['all']],
        ['couple', 'Couples', $counts['couple']],
        ['vendor', 'Vendors', $counts['vendor']],
        ['admin', 'Admin Accounts', $counts['admin']],
    ];

    $summaryCards = [
        ['key' => 'all', 'label' => 'Total Users', 'count' => $counts['all'], 'icon' => 'users', 'tone' => 'bg-chip text-wine-dark'],
        ['key' => 'active', 'label' => 'Active', 'count' => $counts['active'], 'icon' => 'circle-check', 'tone' => 'bg-[#e4efe6] text-[#3b7a52]'],
        ['key' => 'suspended', 'label' => 'Suspended', 'count' => $counts['suspended'], 'icon' => 'triangle-alert', 'tone' => 'bg-gold-bg text-gold-ink'],
        ['key' => 'deactivated', 'label' => 'Deactivated', 'count' => $counts['deactivated'], 'icon' => 'shield-alert', 'tone' => 'bg-[#fde0e0] text-[#c43d4b]'],
        ['key' => 'couple', 'label' => 'Couples', 'count' => $counts['couple'], 'icon' => 'heart', 'tone' => 'bg-[#f3e7e5] text-wine-dark'],
        ['key' => 'vendor', 'label' => 'Vendors', 'count' => $counts['vendor'], 'icon' => 'store', 'tone' => 'bg-[#f1ebe6] text-ink'],
        ['key' => 'admin', 'label' => 'Admin Accounts', 'count' => $counts['admin'], 'icon' => 'shield-user', 'tone' => 'bg-chip text-wine-dark'],
    ];

    $hasActiveFilters = $filters['q'] !== ''
        || $filters['type'] !== 'all'
        || $filters['status'] !== 'all'
        || $filters['from'] !== null
        || $filters['to'] !== null;

    $baseFilterQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
        'from' => $filters['from'],
        'to' => $filters['to'],
    ], fn ($value) => $value !== null && $value !== '');

    $exportQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'type' => $filters['type'] !== 'all' ? $filters['type'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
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

    $viewer = auth()->user();
    $canManageStatus = $viewer instanceof \App\Models\User && $viewer->isAdmin();
@endphp

<div>

    {{-- ============ Breadcrumb + title ============ --}}
    <x-admin.page-header
        crumb="User Management"
        title="User Management"
        description="View all couple, vendor and admin accounts. Suspend, deactivate or reactivate couple and vendor accounts. Account status controls sign-in and is separate from email verification.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-md bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-wine-dark">
                <x-admin.icon name="shield-user" :size="10" /> Account Status
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.users.export', $exportQuery) }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Users
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-3.5 flex items-start gap-2 rounded-xl bg-[#e4efe6] px-4 py-3 text-[11.5px] font-medium text-[#2f7544] ring-1 ring-[#c6dfcc]">
            <x-admin.icon name="circle-check" :size="15" class="mt-px shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-3.5 rounded-xl bg-[#fde0e0] px-4 py-3 text-[11.5px] font-medium text-[#b3303f] ring-1 ring-[#f4c2c2]">
            <p class="font-bold">The account status could not be changed.</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-4">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @unless ($canManageStatus)
        <div class="mt-3.5 flex items-start gap-2 rounded-xl bg-white px-4 py-3 text-[11px] font-medium text-muted ring-1 ring-line/70">
            <x-admin.icon name="shield" :size="14" class="mt-px shrink-0 text-gold-ink" />
            <span>
                @auth
                    You are signed in as a {{ auth()->user()->accountTypeLabel() }} account. Sign in with an Admin account to suspend, deactivate or reactivate accounts.
                @else
                    Read-only admin preview. Sign in with an Admin account to suspend, deactivate or reactivate accounts.
                @endauth
                <a href="{{ route('login') }}" class="font-semibold text-wine underline decoration-wine/30 underline-offset-2 transition hover:text-wine-dark">Sign in as Admin</a>
            </span>
        </div>
    @endunless

    {{-- ============ Live summary cards ============ --}}
    <section class="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-4 xl:grid-cols-7" aria-label="User summary">
        @foreach ($summaryCards as $card)
            @php
                $summaryQuery = match (true) {
                    in_array($card['key'], ['couple', 'vendor', 'admin'], true) => ['type' => $card['key']],
                    in_array($card['key'], ['active', 'suspended', 'deactivated'], true) => ['status' => $card['key']],
                    default => [],
                };
            @endphp
            <a href="{{ route('admin.users', $summaryQuery) }}"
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

    {{-- ============ Account type tabs ============ --}}
    <div class="mt-4 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Account type">
        @foreach ($typeTabs as [$key, $label, $count])
            @php
                $tabQuery = array_filter(
                    array_merge($baseFilterQuery, ['type' => $key]),
                    fn ($value) => $value !== null && $value !== '',
                );
            @endphp
            <a href="{{ route('admin.users', $tabQuery) }}"
               role="tab" data-tab="{{ $key }}" aria-selected="{{ $filters['type'] === $key ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[12px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Search + filters ============ --}}
    <form id="userFilters" method="GET" action="{{ route('admin.users') }}"
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:flex-wrap lg:items-center">

        <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 lg:min-w-[180px]">
            <x-admin.icon name="search" :size="15" class="text-muted" />
            <input id="userSearch" name="q" value="{{ $filters['q'] }}" type="search" placeholder="Search by name, email or phone..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[1fr_1fr_auto] lg:flex lg:flex-wrap lg:items-center">
            <div class="relative col-span-2 sm:col-span-1 lg:w-[146px]">
                <select id="userType" name="type" aria-label="Filter by account type"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="all" @selected($filters['type'] === 'all')>All Account Types</option>
                    @foreach ($typeTabs as [$typeKey, $typeLabel])
                        @if ($typeKey !== 'all')
                            <option value="{{ $typeKey }}" @selected($filters['type'] === $typeKey)>{{ $typeLabel }}</option>
                        @endif
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative col-span-2 sm:col-span-1 lg:w-[158px]">
                <select id="userStatus" name="status" aria-label="Filter by account status"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="all" @selected($filters['status'] === 'all')>All Account Statuses</option>
                    @foreach (\App\Models\User::ACCOUNT_STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <label class="relative lg:w-[164px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">From</span>
                <input id="userFrom" name="from" value="{{ $filters['from'] }}" type="date" aria-label="Registered from date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-11 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <label class="relative lg:w-[158px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">To</span>
                <input id="userTo" name="to" value="{{ $filters['to'] }}" type="date" aria-label="Registered to date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-8 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <a href="{{ route('admin.users') }}" id="userReset" aria-label="Reset filters" title="Reset filters"
               class="inline-flex size-10 items-center justify-center justify-self-start rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="15" />
            </a>
            <button type="submit" class="sr-only">Apply filters</button>
        </div>
    </form>

    {{-- ============ Users table ============ --}}
    <section class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="User accounts">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pb-2.5 pt-3.5">
            <p class="text-[11px] font-semibold text-ink">
                {{ $users->total() }} {{ $users->total() === 1 ? 'account' : 'accounts' }} found
            </p>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.users') }}" class="inline-flex items-center gap-1.5 text-[10.5px] font-semibold text-wine transition hover:text-wine-dark">
                    <x-admin.icon name="rotate" :size="12" /> Clear filters
                </a>
            @endif
        </div>

        {{-- column headings (desktop only) --}}
        <div class="hidden px-4 pb-2.5 pt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63] xl:grid xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.15fr)_220px] xl:gap-x-4">
            <span>User</span>
            <span>Account Type</span>
            <span>Contact</span>
            <span>Registered</span>
            <span>Account Status</span>
            <span class="text-right">Actions</span>
        </div>

        <div id="userRows" class="divide-y divide-line/70 bg-white">
            @forelse ($users as $account)
                @php
                    $statusKey = $account->account_status ?: \App\Models\User::ACCOUNT_STATUS_ACTIVE;
                    $status = $statusMeta[$statusKey] ?? [
                        'label' => $account->accountStatusLabel(),
                        'class' => 'bg-chip text-muted',
                        'icon' => 'shield',
                    ];
                    $isAdmin = $account->role === 'admin';
                    $transitions = $account->availableStatusTransitions();
                    $registered = $account->created_at?->format('M j, Y') ?? 'Unknown';
                    $verified = $account->email_verified_at !== null;
                @endphp

                <article data-row="{{ $account->getKey() }}" class="grid grid-cols-1 gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8] sm:grid-cols-2 xl:grid-cols-[minmax(0,1.7fr)_minmax(0,1fr)_minmax(0,1.5fr)_minmax(0,1fr)_minmax(0,1.15fr)_220px] xl:items-center xl:gap-x-4 xl:gap-y-0">

                    {{-- user --}}
                    <div class="flex min-w-0 items-start gap-2.5">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-[10px] font-extrabold text-wine-dark">
                            {{ $initials($account->name) }}
                        </span>
                        <div class="min-w-0">
                            <h3 class="truncate text-[11.5px] font-semibold leading-tight text-ink">{{ $account->name }}</h3>
                            <p class="mt-0.5 text-[9.5px] text-muted-2">User #{{ $account->getKey() }}</p>
                        </div>
                    </div>

                    {{-- account type --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Account Type</p>
                        <span class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-chip px-2 py-1 text-[9.5px] font-bold text-wine-dark">
                            {{ $account->accountTypeLabel() }}
                        </span>
                    </div>

                    {{-- contact --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Contact</p>
                        <p class="truncate text-[10.5px] font-medium leading-snug text-ink">{{ $account->email }}</p>
                        <p class="mt-0.5 text-[9.5px] leading-snug text-muted">{{ $account->phone ?: 'No phone number' }}</p>
                    </div>

                    {{-- registered --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Registered</p>
                        <p class="text-[10.5px] font-medium leading-snug text-ink">{{ $registered }}</p>
                    </div>

                    {{-- account status --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Account Status</p>
                        <span class="inline-flex max-w-full items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $status['class'] }}">
                            <x-admin.icon :name="$status['icon']" :size="12" /> {{ $status['label'] }}
                        </span>
                        <p class="mt-1 flex items-center gap-1 text-[9px] leading-snug text-muted">
                            <x-admin.icon :name="$verified ? 'badge-check' : 'mail-plus'" :size="10" class="{{ $verified ? 'text-[#3b7a52]' : 'text-muted-2' }}" />
                            {{ $verified ? 'Email verified' : 'Email not verified' }}
                        </p>
                    </div>

                    {{-- actions --}}
                    <div class="flex flex-wrap items-center gap-1.5 xl:flex-nowrap xl:justify-end">
                        <a href="{{ route('admin.users.show', $account->getKey()) }}"
                           aria-label="View profile for {{ $account->name }}"
                           title="View profile"
                           class="inline-flex h-7 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md bg-white px-2 text-[9.5px] font-bold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                            View <x-admin.icon name="eye" :size="12" />
                        </a>

                        @if ($isAdmin)
                            <span class="inline-flex h-7 shrink-0 items-center whitespace-nowrap rounded-md bg-chip px-2 text-[9px] font-semibold text-muted">Monitoring only</span>
                        @elseif ($canManageStatus)
                            @foreach ($transitions as $targetStatus)
                                @php
                                    $actionLabel = match ($targetStatus) {
                                        \App\Models\User::ACCOUNT_STATUS_SUSPENDED => 'Suspend',
                                        \App\Models\User::ACCOUNT_STATUS_DEACTIVATED => 'Deactivate',
                                        default => $statusKey === \App\Models\User::ACCOUNT_STATUS_SUSPENDED ? 'Reactivate' : 'Activate',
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
                                        data-user="{{ $account->name }}"
                                        data-action="{{ route('admin.users.status.update', $account->getKey()) }}"
                                        aria-label="{{ $actionLabel }} {{ $account->name }}"
                                        title="{{ $actionLabel }} account"
                                        class="inline-flex h-7 shrink-0 items-center justify-center rounded-md px-2 text-[9.5px] font-bold transition hover:-translate-y-0.5 hover:shadow-md {{ $buttonClass }}">
                                    {{ $actionLabel }}
                                </button>
                            @endforeach
                        @endif
                    </div>
                </article>
            @empty
                <div class="bg-white px-4 py-14 text-center">
                    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="users" :size="18" /></span>
                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">{{ $hasActiveFilters ? 'No users found' : 'No users yet' }}</h3>
                    <p class="mt-1 text-[12px] text-muted">
                        {{ $hasActiveFilters ? 'Try a different search or reset the filters.' : 'Registered couple, vendor and admin accounts will appear here.' }}
                    </p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.users') }}" class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:bg-wine">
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
                <span>Admin accounts are monitoring only. Account status is separate from email verification, vendor application status and vendor activation.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end lg:gap-4">
                <span class="font-semibold">
                    @if ($users->total() > 0)
                        Showing {{ $users->firstItem() }}&ndash;{{ $users->lastItem() }} of {{ $users->total() }} users
                    @else
                        Showing 0 of 0 users
                    @endif
                </span>
                @php
                    $pagerBase = 'inline-flex size-8 items-center justify-center rounded-md text-[11.5px] font-semibold transition ';
                    $pagerActive = 'bg-wine-dark text-white shadow-md shadow-wine/25';
                    $pagerIdle = 'bg-white text-ink shadow-sm hover:bg-chip';
                    $pagerDisabled = 'cursor-not-allowed text-muted-2/50';
                    $chevL = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
                    $chevR = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
                    $pageStart = max(1, $users->currentPage() - 2);
                    $pageEnd = min(max(1, $users->lastPage()), $users->currentPage() + 2);
                @endphp
                <nav class="flex items-center gap-1.5" aria-label="Pagination">
                    @if ($users->onFirstPage())
                        <span aria-disabled="true" aria-label="Previous page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevL !!}</span>
                    @else
                        <a href="{{ $users->previousPageUrl() }}" aria-label="Previous page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevL !!}</a>
                    @endif
                    @for ($page = $pageStart; $page <= $pageEnd; $page++)
                        @if ($page === $users->currentPage())
                            <span aria-current="page" class="{{ $pagerBase.$pagerActive }}">{{ $page }}</span>
                        @else
                            <a href="{{ $users->url($page) }}" class="{{ $pagerBase.$pagerIdle }}">{{ $page }}</a>
                        @endif
                    @endfor
                    @if ($users->hasMorePages())
                        <a href="{{ $users->nextPageUrl() }}" aria-label="Next page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevR !!}</a>
                    @else
                        <span aria-disabled="true" aria-label="Next page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevR !!}</span>
                    @endif
                </nav>
            </div>
        </div>
    </section>

</div>

{{-- ============ Account status confirmation dialog ============ --}}
<x-admin.dialog
    id="accountStatusDialog"
    title="Change account status?"
    description="Confirm the new account status. A reason is required and will be recorded."
    :width="460">
    <x-slot:body>
        <form id="accountStatusForm" method="POST" action="">
            @csrf
            <input type="hidden" name="status" id="accountStatusValue" value="">

            <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Account</p>
                <p id="accountStatusUser" class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink"></p>
                <p id="accountStatusSummary" class="mt-0.5 text-[10px] leading-snug text-muted"></p>
            </div>

            <p id="accountStatusHelp" class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]"></p>

            <div class="mt-3">
                <label for="accountStatusReason" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reason (required)</label>
                <textarea id="accountStatusReason" name="reason" rows="3" maxlength="1000" required
                          placeholder="Explain why this account status is changing."
                          class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
                <p class="mt-1.5 text-[10px] leading-relaxed text-muted-2">The reason is saved in account status history and the Admin audit log.</p>
            </div>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="accountStatusForm" id="accountStatusConfirm"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            Confirm
        </button>
    </x-slot:actions>
</x-admin.dialog>

@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('userFilters');
    if (form) {
        form.querySelectorAll('select, input[type="date"]').forEach(function (control) {
            control.addEventListener('change', function () { form.submit(); });
        });

        var search = document.getElementById('userSearch');
        var searchTimer;
        if (search) {
            search.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () { form.submit(); }, 500);
            });
        }
    }

    var dialog = document.getElementById('accountStatusDialog');
    if (!dialog) return;

    var formEl = document.getElementById('accountStatusForm');
    var statusInput = document.getElementById('accountStatusValue');
    var reasonInput = document.getElementById('accountStatusReason');
    var userEl = document.getElementById('accountStatusUser');
    var summaryEl = document.getElementById('accountStatusSummary');
    var helpEl = document.getElementById('accountStatusHelp');
    var titleEl = document.getElementById('accountStatusDialog-title');
    var confirmEl = document.getElementById('accountStatusConfirm');

    var labels = { active: 'Active', suspended: 'Suspended', deactivated: 'Deactivated' };

    function copyFor(status, current) {
        if (status === 'suspended') {
            return {
                title: 'Suspend account?',
                confirm: 'Suspend Account',
                help: 'Suspending signs the user out and blocks sign-in until the account is reactivated.'
            };
        }
        if (status === 'deactivated') {
            return {
                title: 'Deactivate account?',
                confirm: 'Deactivate Account',
                help: 'Deactivating signs the user out and blocks sign-in until the account is activated.'
            };
        }
        return current === 'suspended'
            ? {
                title: 'Reactivate account?',
                confirm: 'Reactivate Account',
                help: 'Reactivating restores account access and allows the user to sign in again.'
            }
            : {
                title: 'Activate account?',
                confirm: 'Activate Account',
                help: 'Activating restores account access and allows the user to sign in again.'
            };
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-status-open]');
        if (opener) {
            var status = opener.getAttribute('data-status');
            var current = opener.getAttribute('data-current');
            var copy = copyFor(status, current);

            formEl.setAttribute('action', opener.getAttribute('data-action') || '');
            statusInput.value = status;
            reasonInput.value = '';
            userEl.textContent = opener.getAttribute('data-user') || '';
            titleEl.textContent = copy.title;
            confirmEl.textContent = copy.confirm;
            helpEl.textContent = copy.help;
            summaryEl.textContent = 'Status change: ' + (labels[current] || current) + ' to ' + (labels[status] || status) + '.';
            if (!dialog.open) dialog.showModal();
            reasonInput.focus();
            return;
        }

        var closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            var owner = closer.closest('dialog');
            if (owner && owner.open) owner.close();
        }
    });

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) dialog.close();
    });
})();
</script>
@endpush
