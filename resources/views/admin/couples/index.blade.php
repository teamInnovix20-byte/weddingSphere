@extends('layouts.admin')

@section('title', 'Couple Management - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: live couple-only directory counts, search,
     filters, pagination and account status actions are served by
     App\Http\Controllers\Admin\CoupleManagementController.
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

    $summaryCards = [
        ['key' => 'all', 'label' => 'Total Couples', 'count' => $counts['all'], 'icon' => 'heart', 'tone' => 'bg-[#f3e7e5] text-wine-dark'],
        ['key' => 'active', 'label' => 'Active', 'count' => $counts['active'], 'icon' => 'circle-check', 'tone' => 'bg-[#e4efe6] text-[#3b7a52]'],
        ['key' => 'suspended', 'label' => 'Suspended', 'count' => $counts['suspended'], 'icon' => 'triangle-alert', 'tone' => 'bg-gold-bg text-gold-ink'],
        ['key' => 'deactivated', 'label' => 'Deactivated', 'count' => $counts['deactivated'], 'icon' => 'shield-alert', 'tone' => 'bg-[#fde0e0] text-[#c43d4b]'],
        ['key' => 'with_wedding', 'label' => 'With Wedding Profile', 'count' => $counts['with_wedding'], 'icon' => 'calendar-check', 'tone' => 'bg-chip text-wine-dark'],
        ['key' => 'without_wedding', 'label' => 'No Wedding Profile', 'count' => $counts['without_wedding'], 'icon' => 'calendar', 'tone' => 'bg-[#f1ebe6] text-ink'],
    ];

    $hasActiveFilters = $filters['q'] !== ''
        || $filters['status'] !== 'all'
        || $filters['wedding_profile'] !== 'all'
        || $filters['from'] !== null
        || $filters['to'] !== null;

    $exportQuery = array_filter([
        'q' => $filters['q'] !== '' ? $filters['q'] : null,
        'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
        'wedding_profile' => $filters['wedding_profile'] !== 'all' ? $filters['wedding_profile'] : null,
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
@endphp

<div>

    {{-- ============ Breadcrumb + title ============ --}}
    <x-admin.page-header
        crumb="Couple Management"
        title="Couple Management"
        description="Browse couple accounts and their latest wedding profile. Suspend, deactivate or reactivate couple accounts. Account status controls sign-in and is separate from email verification, wedding data and vendor modules.">
        <x-slot:badge>
            <span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-md bg-chip px-2 py-0.5 text-[8.5px] font-bold uppercase tracking-[.06em] text-wine-dark">
                <x-admin.icon name="heart" :size="10" /> Couple Accounts
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.couples.export', $exportQuery) }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Couples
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

    {{-- ============ Live summary cards ============ --}}
    <section class="mt-3.5 grid grid-cols-2 gap-2.5 sm:grid-cols-3 xl:grid-cols-6" aria-label="Couple summary">
        @foreach ($summaryCards as $card)
            @php
                $summaryQuery = match ($card['key']) {
                    'active', 'suspended', 'deactivated' => ['status' => $card['key']],
                    'with_wedding' => ['wedding_profile' => 'with'],
                    'without_wedding' => ['wedding_profile' => 'without'],
                    default => [],
                };
            @endphp
            <a href="{{ route('admin.couples', $summaryQuery) }}"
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

    {{-- ============ Search + filters ============ --}}
    <form id="coupleFilters" method="GET" action="{{ route('admin.couples') }}"
          class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:flex-wrap lg:items-center">

        <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 lg:min-w-[180px]">
            <x-admin.icon name="search" :size="15" class="text-muted" />
            <input id="coupleSearch" name="q" value="{{ $filters['q'] }}" type="search" placeholder="Search by name, email or phone..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[1fr_1fr_auto] lg:flex lg:flex-wrap lg:items-center">
            <div class="relative col-span-2 sm:col-span-1 lg:w-[160px]">
                <select id="coupleStatus" name="status" aria-label="Filter by account status"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="all" @selected($filters['status'] === 'all')>All Account Statuses</option>
                    @foreach (\App\Models\User::ACCOUNT_STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected($filters['status'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative col-span-2 sm:col-span-1 lg:w-[178px]">
                <select id="coupleWeddingProfile" name="wedding_profile" aria-label="Filter by wedding profile"
                        class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="all" @selected($filters['wedding_profile'] === 'all')>All Wedding Profiles</option>
                    <option value="with" @selected($filters['wedding_profile'] === 'with')>Has Wedding Profile</option>
                    <option value="without" @selected($filters['wedding_profile'] === 'without')>No Wedding Profile</option>
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <label class="relative lg:w-[164px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">From</span>
                <input id="coupleFrom" name="from" value="{{ $filters['from'] }}" type="date" aria-label="Registered from date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-11 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <label class="relative lg:w-[158px]">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[9px] font-bold uppercase tracking-[.06em] text-muted-2">To</span>
                <input id="coupleTo" name="to" value="{{ $filters['to'] }}" type="date" aria-label="Registered to date"
                       class="h-10 w-full rounded-lg bg-[#f6f3ec] pl-8 pr-2 text-[11px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
            </label>

            <a href="{{ route('admin.couples') }}" id="coupleReset" aria-label="Reset filters" title="Reset filters"
               class="inline-flex size-10 items-center justify-center justify-self-start rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="15" />
            </a>
            <button type="submit" class="sr-only">Apply filters</button>
        </div>
    </form>

    {{-- ============ Couples table ============ --}}
    <section class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Couple accounts">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 pb-2.5 pt-3.5">
            <p class="text-[11px] font-semibold text-ink">
                {{ $couples->total() }} {{ $couples->total() === 1 ? 'couple' : 'couples' }} found
            </p>
            @if ($hasActiveFilters)
                <a href="{{ route('admin.couples') }}" class="inline-flex items-center gap-1.5 text-[10.5px] font-semibold text-wine transition hover:text-wine-dark">
                    <x-admin.icon name="rotate" :size="12" /> Clear filters
                </a>
            @endif
        </div>

        {{-- column headings (desktop only) --}}
        <div class="hidden px-4 pb-2.5 pt-1 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63] xl:grid xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1.3fr)_minmax(0,1.3fr)_minmax(0,.9fr)_minmax(0,1fr)_220px] xl:gap-x-4">
            <span>Couple</span>
            <span>Latest Wedding Profile</span>
            <span>Contact</span>
            <span>Registered</span>
            <span>Account Status</span>
            <span class="text-right">Actions</span>
        </div>

        <div id="coupleRows" class="divide-y divide-line/70 bg-white">
            @forelse ($couples as $account)
                @php
                    $statusKey = $account->account_status ?: \App\Models\User::ACCOUNT_STATUS_ACTIVE;
                    $status = $statusMeta[$statusKey] ?? [
                        'label' => $account->accountStatusLabel(),
                        'class' => 'bg-chip text-muted',
                        'icon' => 'shield',
                    ];
                    $transitions = $account->availableStatusTransitions();
                    $registered = $account->created_at?->format('M j, Y') ?? 'Unknown';
                    $verified = $account->email_verified_at !== null;
                    $weddingCount = $account->weddings->count();
                    $latestWedding = $account->weddings->first();
                @endphp

                <article data-row="{{ $account->getKey() }}" class="grid grid-cols-1 gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8] sm:grid-cols-2 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1.3fr)_minmax(0,1.3fr)_minmax(0,.9fr)_minmax(0,1fr)_220px] xl:items-center xl:gap-x-4 xl:gap-y-0">

                    {{-- couple --}}
                    <div class="flex min-w-0 items-start gap-2.5">
                        <span class="inline-flex size-9 shrink-0 items-center justify-center rounded-lg bg-chip text-[10px] font-extrabold text-wine-dark">
                            {{ $initials($account->name) }}
                        </span>
                        <div class="min-w-0">
                            <h3 class="truncate text-[11.5px] font-semibold leading-tight text-ink">{{ $account->name }}</h3>
                            <p class="mt-0.5 text-[9.5px] text-muted-2">Couple #{{ $account->getKey() }}</p>
                        </div>
                    </div>

                    {{-- latest wedding profile --}}
                    <div class="min-w-0">
                        <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Latest Wedding Profile</p>
                        @if ($latestWedding)
                            <p class="truncate text-[10.5px] font-semibold leading-snug text-ink" title="{{ $latestWedding->title }}">{{ $latestWedding->title }}</p>
                            <p class="mt-0.5 text-[9.5px] leading-snug text-muted">
                                {{ $latestWedding->wedding_date?->format('M j, Y') ?? 'Date not set' }}
                                @if ($weddingCount > 1)
                                    &middot; {{ $weddingCount }} wedding profiles
                                @endif
                            </p>
                        @else
                            <p class="text-[10.5px] font-medium leading-snug text-muted">No wedding profile yet</p>
                        @endif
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
                        <a href="{{ route('admin.couples.show', $account->getKey()) }}"
                           aria-label="View profile for {{ $account->name }}"
                           title="View profile"
                           class="inline-flex h-7 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md bg-white px-2 text-[9.5px] font-bold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                            View <x-admin.icon name="eye" :size="12" />
                        </a>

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
                                    data-action="{{ route('admin.couples.status.update', $account->getKey()) }}"
                                    aria-label="{{ $actionLabel }} {{ $account->name }}"
                                    title="{{ $actionLabel }} account"
                                    class="inline-flex h-7 shrink-0 items-center justify-center rounded-md px-2 text-[9.5px] font-bold transition hover:-translate-y-0.5 hover:shadow-md {{ $buttonClass }}">
                                {{ $actionLabel }}
                            </button>
                        @endforeach
                    </div>
                </article>
            @empty
                <div class="bg-white px-4 py-14 text-center">
                    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="heart" :size="18" /></span>
                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">{{ $hasActiveFilters ? 'No couples found' : 'No couples yet' }}</h3>
                    <p class="mt-1 text-[12px] text-muted">
                        {{ $hasActiveFilters ? 'Try a different search or reset the filters.' : 'Registered couple accounts will appear here.' }}
                    </p>
                    @if ($hasActiveFilters)
                        <a href="{{ route('admin.couples') }}" class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-lg bg-wine-dark px-3.5 text-[10.5px] font-semibold text-white transition hover:bg-wine">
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
                <span>This directory lists couple accounts only. Account status is separate from email verification, wedding details and vendor modules.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end lg:gap-4">
                <span class="font-semibold">
                    @if ($couples->total() > 0)
                        Showing {{ $couples->firstItem() }}&ndash;{{ $couples->lastItem() }} of {{ $couples->total() }} couples
                    @else
                        Showing 0 of 0 couples
                    @endif
                </span>
                @php
                    $pagerBase = 'inline-flex size-8 items-center justify-center rounded-md text-[11.5px] font-semibold transition ';
                    $pagerActive = 'bg-wine-dark text-white shadow-md shadow-wine/25';
                    $pagerIdle = 'bg-white text-ink shadow-sm hover:bg-chip';
                    $pagerDisabled = 'cursor-not-allowed text-muted-2/50';
                    $chevL = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
                    $chevR = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';
                    $pageStart = max(1, $couples->currentPage() - 2);
                    $pageEnd = min(max(1, $couples->lastPage()), $couples->currentPage() + 2);
                @endphp
                <nav class="flex items-center gap-1.5" aria-label="Pagination">
                    @if ($couples->onFirstPage())
                        <span aria-disabled="true" aria-label="Previous page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevL !!}</span>
                    @else
                        <a href="{{ $couples->previousPageUrl() }}" aria-label="Previous page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevL !!}</a>
                    @endif
                    @for ($page = $pageStart; $page <= $pageEnd; $page++)
                        @if ($page === $couples->currentPage())
                            <span aria-current="page" class="{{ $pagerBase.$pagerActive }}">{{ $page }}</span>
                        @else
                            <a href="{{ $couples->url($page) }}" class="{{ $pagerBase.$pagerIdle }}">{{ $page }}</a>
                        @endif
                    @endfor
                    @if ($couples->hasMorePages())
                        <a href="{{ $couples->nextPageUrl() }}" aria-label="Next page" class="{{ $pagerBase.$pagerIdle }}">{!! $chevR !!}</a>
                    @else
                        <span aria-disabled="true" aria-label="Next page" class="{{ $pagerBase.$pagerDisabled }}">{!! $chevR !!}</span>
                    @endif
                </nav>
            </div>
        </div>
    </section>

</div>

<x-admin.account-status-dialog />

@endsection

@push('scripts')
<script>
(function () {
    var form = document.getElementById('coupleFilters');
    if (form) {
        form.querySelectorAll('select, input[type="date"]').forEach(function (control) {
            control.addEventListener('change', function () { form.submit(); });
        });

        var search = document.getElementById('coupleSearch');
        var searchTimer;
        if (search) {
            search.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () { form.submit(); }, 500);
            });
        }
    }
})();
</script>
@endpush
