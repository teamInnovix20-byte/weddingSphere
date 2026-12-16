@extends('layouts.admin')

@section('title', 'Vendor Applications - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     FRONTEND-ONLY PAGE: every record comes from the shared demo
     dataset in admin/partials/vendor-applications-demo-data.blade.php.
     No controller, model, API or database is used.
     ============================================================ --}}
@php
    $demo = require resource_path('views/admin/partials/vendor-applications-demo-data.blade.php');
    $apps = $demo['applications'];
    $statuses = $demo['statuses'];
    $categories = $demo['categories'];
    $districts = $demo['districts'];
    $total = count($apps);

    $countByStatus = array_count_values(array_column($apps, 'status'));
    $pendingCount = $countByStatus['pending'] ?? 0;
    $reviewCount = $countByStatus['documents_under_review'] ?? 0;
    $approvedCount = $countByStatus['approved'] ?? 0;
    $rejectedCount = $countByStatus['rejected'] ?? 0;
    $categoryCount = count(array_unique(array_column($apps, 'category')));
    $districtCount = count(array_unique(array_column($apps, 'district')));

    // ---- tabs: counts derived from the demo records (no invented numbers) ------
    $tabs = [
        ['pending',  'Pending Review',                 $pendingCount],
        ['audit',    'Documents Under Review',         $reviewCount],
        ['approved', 'Approved – Awaiting Activation', $approvedCount],
        ['rejected', 'Rejected / Incomplete',          $rejectedCount],
        ['all',      'All Applications',               $total],
    ];

    // ---- verification status badge styles --------------------------------------
    $statusStyles = [
        'pending'                => ['bg-gold-bg text-gold-ink',    'clipboard-clock'],
        'documents_under_review' => ['bg-chip text-ink',            'file-text'],
        'approved'               => ['bg-[#e4efe6] text-[#3b7a52]', 'circle-check'],
        'rejected'               => ['bg-[#fddcdc] text-[#b3303f]', 'file-x'],
    ];
@endphp

<div>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Vendor Applications"
        title="Vendor Applications"
        description="Review vendor applications and submitted business details before approving them to move to activation.">
        <button type="button" data-toast="Application Guidelines - demo only, no document is available."
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="book-open" :size="14" class="text-muted" /> Application Guidelines
        </button>
        <button type="button" data-toast="Export Applications - demo only, nothing was exported."
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Applications
        </button>
    </x-admin.page-header>

    {{-- ============ Stat cards ============ --}}
    <section class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Queue statistics">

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
            <p class="mt-2 text-[10px] text-muted">Across {{ $categoryCount }} categories and {{ $districtCount }} districts</p>
            <span class="absolute right-4 top-1/2 inline-flex size-9 -translate-y-1/2 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="clipboard-check" :size="17" /></span>
        </article>
    </section>

    {{-- ============ Tabs ============ --}}
    <div class="mt-5 flex gap-1 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="tablist" aria-label="Application status">
        @foreach ($tabs as [$key, $label, $count])
            <button type="button" role="tab" data-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                    class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3.5 py-2 text-[12px] font-medium text-[#4a3a3f] transition
                           hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20 aria-selected:hover:bg-wine-dark">
                {{ $label }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $count }}</span>
            </button>
        @endforeach
    </div>

    {{-- ============ Search + filters ============ --}}
    <div class="mt-4 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:items-center">
        <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
            <x-admin.icon name="search" :size="15" class="text-muted" />
            <input id="appSearch" type="search" placeholder="Search by business name, owner, category, or district..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-[1fr_1fr_auto] lg:flex lg:items-center">
            <div class="relative col-span-2 sm:col-span-1 lg:w-[172px]">
                <select id="appCategory" class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Vendor Categories</option>
                    @foreach ($categories as [$label, $value]) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative col-span-2 sm:col-span-1 lg:w-[128px]">
                <select id="appDistrict" class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Districts</option>
                    @foreach ($districts as [$label, $value]) <option value="{{ $value }}">{{ $label }}</option> @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative lg:w-[178px]">
                <select id="appSort" class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-9 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                    <option value="default">Default order</option>
                    <option value="newest">Newest submitted first</option>
                    <option value="oldest">Oldest submitted first</option>
                </select>
                <x-admin.icon name="list-filter" :size="14" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <button type="button" id="appReset" aria-label="Reset filters"
                    class="inline-flex size-10 items-center justify-center justify-self-start rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine active:rotate-180 sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="15" />
            </button>
        </div>
    </div>

    {{-- ============ Applications table ============ --}}
    <section class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Vendor applications">

        {{-- batch bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5">
            <label class="inline-flex cursor-pointer items-center gap-2.5 text-[11px]">
                <input id="selectAll" type="checkbox" class="size-[15px] cursor-pointer rounded-[4px] border border-[#cfc4c1] accent-wine-dark">
                <strong class="font-bold text-ink">Select All (<span id="queuedCount">{{ $total }}</span> matching)</strong>
                <span class="hidden items-center gap-1.5 text-[10px] font-medium text-gold-ink sm:inline-flex"><i class="inline-block size-[3px] rounded-full bg-gold-ink"></i> Bulk actions available</span>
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
            @foreach ($apps as $a)
                @php
                    $status = $statuses[$a['status']] ?? ['label' => ucfirst($a['status']), 'note' => ''];
                    [$statusCls, $statusIcon] = $statusStyles[$a['status']] ?? ['bg-chip text-muted', 'clipboard-clock'];
                    $docAttached = ! empty($a['verification_doc']);
                    $sampleCount = count($a['starter_samples']);
                    $haystack = strtolower(implode(' ', array_filter([
                        $a['business_name'],
                        $a['owner'],
                        $a['headline'],
                        $a['category'],
                        $a['location'],
                        $a['district'],
                    ])));
                @endphp
                <article data-row data-id="{{ $a['id'] }}" data-age="{{ $a['age_hours'] }}"
                         data-status="{{ $a['status'] }}"
                         data-cat="{{ $a['category'] }}" data-dist="{{ $a['district'] }}" data-name="{{ $a['business_name'] }}" data-search="{{ $haystack }}"
                         class="grid grid-cols-[24px_minmax(0,1fr)] gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8]
                                xl:grid-cols-[24px_minmax(0,2.5fr)_minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.15fr)_minmax(0,1.05fr)_232px] xl:items-center xl:gap-x-4 xl:gap-y-0">

                    {{-- checkbox --}}
                    <input type="checkbox" data-pick aria-label="Select {{ $a['business_name'] }}" class="mt-3 size-[15px] cursor-pointer rounded-[4px] border border-[#cfc4c1] accent-wine-dark xl:mt-0">

                    {{-- applicant --}}
                    <div class="flex min-w-0 items-start gap-3">
                        <span class="relative inline-block size-9 shrink-0 overflow-hidden rounded-lg bg-gradient-to-br {{ $a['tint'] }}">
                            {{-- optional photo: drop it in public/images/vendors/ (if missing the gradient stays) --}}
                            <img src="{{ asset($a['image']) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover" onerror="this.remove()">
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1">
                                <h3 class="text-[11.5px] font-semibold leading-tight text-ink">{{ $a['business_name'] }}</h3>
                            </div>
                            <p class="mt-0.5 text-[9.5px] text-muted-2">Owner: {{ $a['owner'] }}</p>
                        </div>
                    </div>

                    {{-- the four middle cells: 2-col grid on phones/tablets, flattened into the main grid on desktop --}}
                    <div class="col-span-2 grid gap-x-4 gap-y-3.5 border-t border-line/60 pt-3.5 sm:grid-cols-2 xl:contents">

                        {{-- category & location --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Category &amp; Location</p>
                            <p class="text-[10px] font-semibold leading-snug text-ink">{{ $a['headline'] }}</p>
                            <p class="mt-1 flex items-start gap-1 text-[9px] leading-snug text-muted"><x-admin.icon name="map-pin" :size="9" class="mt-0.5 text-gold-ink" /> {{ $a['location'] }}</p>
                        </div>

                        {{-- submitted date --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Submitted</p>
                            <p class="text-[10.5px] font-medium leading-snug text-ink">{{ $a['submitted_label'] }} <span class="text-muted-2">({{ $a['submitted_ago'] }})</span></p>
                        </div>

                        {{-- documents --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Documents</p>
                            <p class="text-[9.5px] font-semibold leading-tight text-muted">{{ $docAttached ? 'Verification doc attached' : 'Verification doc not attached' }}</p>
                            <p class="mt-1 text-[9px] leading-snug text-muted">{{ $sampleCount }} starter {{ $sampleCount === 1 ? 'sample' : 'samples' }}</p>
                        </div>

                        {{-- verification status --}}
                        <div class="min-w-0">
                            <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Verification Status</p>
                            <span class="inline-flex max-w-full items-center gap-1.5 rounded-2xl px-2.5 py-1.5 text-[9px] font-bold leading-tight {{ $statusCls }}">
                                <x-admin.icon :name="$statusIcon" :size="12" /> {{ $status['label'] }}
                            </span>
                            <p class="mt-1 text-[9px] leading-snug text-muted">{{ $status['note'] }}</p>
                        </div>
                    </div>

                    {{-- actions: identical set for every application --}}
                    <div class="col-span-2 flex flex-wrap items-center gap-1.5 xl:col-span-1 xl:flex-nowrap xl:justify-end">
                        <a href="{{ route('admin.vendor-applications.show', $a['id']) }}"
                           class="inline-flex h-7 shrink-0 items-center gap-1.5 whitespace-nowrap rounded-md bg-white px-2 text-[9.5px] font-bold text-wine-dark shadow-[0_1px_3px_rgba(92,19,46,.12)] ring-1 ring-line/60 transition hover:-translate-y-0.5 hover:shadow-md">
                            Review Application <x-admin.icon name="eye" :size="12" />
                        </a>
                        <button type="button" data-decision-open="approve" data-business="{{ $a['business_name'] }}" data-category="{{ $a['category'] ?? '' }}" data-district="{{ $a['district'] ?? '' }}"
                                aria-label="Approve {{ $a['business_name'] }}" title="Approve application"
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-wine-dark text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/30">
                            <x-admin.icon name="check" :size="14" :stroke="2.5" />
                        </button>
                        <button type="button" data-decision-open="documents" data-business="{{ $a['business_name'] }}" data-category="{{ $a['category'] ?? '' }}" data-district="{{ $a['district'] ?? '' }}"
                                aria-label="Request additional documents from {{ $a['business_name'] }}" title="Request additional documents"
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-gold-bg text-gold-ink transition hover:-translate-y-0.5 hover:bg-[#fbe0ad] hover:shadow-md">
                            <x-admin.icon name="mail-plus" :size="14" />
                        </button>
                        <button type="button" data-decision-open="reject" data-business="{{ $a['business_name'] }}" data-category="{{ $a['category'] ?? '' }}" data-district="{{ $a['district'] ?? '' }}"
                                aria-label="Reject {{ $a['business_name'] }}" title="Reject application"
                                class="inline-flex size-7 shrink-0 items-center justify-center rounded-md bg-chip text-muted transition hover:-translate-y-0.5 hover:bg-[#fddcdc] hover:text-[#b3303f]">
                            <x-admin.icon name="x" :size="14" />
                        </button>
                    </div>
                </article>
            @endforeach
        </div>

        {{-- empty state (shown by JS when nothing matches) --}}
        <div id="emptyState" hidden class="bg-white px-4 py-14 text-center">
            <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="search" :size="18" /></span>
            <h3 id="emptyTitle" class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">No applications found</h3>
            <p id="emptyText" class="mt-1 text-[12px] text-muted">Try a different search or reset the filters.</p>
        </div>

        {{-- footer: note + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <p class="flex items-start gap-2">
                <x-admin.icon name="shield" :size="13" class="mt-px text-gold-ink" />
                <span>Approved applications move to <strong class="font-bold text-ink">Approved &ndash; Awaiting Activation</strong>. Activation is a separate later step and is not handled by this queue.</span>
            </p>
            <div class="flex flex-wrap items-center gap-3 sm:justify-between lg:justify-end lg:gap-4">
                <span id="showingText" class="font-semibold">Showing 1&ndash;5 of {{ $total }} applications</span>
                <nav id="pager" class="flex items-center gap-1.5" aria-label="Pagination"></nav>
            </div>
        </div>
    </section>
</div>

{{-- ============ Shared decision popup (UI preview only) + toast ============ --}}
@include('admin.partials.vendor-application-decision-popup')

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    var PAGE_SIZE = 5;
    var list = document.getElementById('appRows');
    var rows = Array.prototype.slice.call(list.querySelectorAll('[data-row]'));
    rows.forEach(function (r, i) { r.dataset.order = i; });
    var els = {
        search: document.getElementById('appSearch'), cat: document.getElementById('appCategory'),
        dist: document.getElementById('appDistrict'), sort: document.getElementById('appSort'),
        reset: document.getElementById('appReset'), selectAll: document.getElementById('selectAll'),
        queued: document.getElementById('queuedCount'), showing: document.getElementById('showingText'),
        pager: document.getElementById('pager'), empty: document.getElementById('emptyState'),
        emptyTitle: document.getElementById('emptyTitle'), emptyText: document.getElementById('emptyText'),
        toast: document.getElementById('toast')
    };
    var state = { tab: 'pending', page: 1 };
    var tabStatus = {
        pending: 'pending',
        audit: 'documents_under_review',
        approved: 'approved',
        rejected: 'rejected',
        all: 'all'
    };
    function currentStatus() { return tabStatus[state.tab] || 'all'; }

    // ---------- helpers ----------
    var toastTimer;
    function toast(msg) {
        els.toast.textContent = msg;
        els.toast.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { els.toast.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }
    function pickOf(row) { return row.querySelector('[data-pick]'); }
    function checkedRows() { return rows.filter(function (r) { return pickOf(r).checked; }); }
    function clearSelection() { rows.forEach(function (r) { pickOf(r).checked = false; }); }
    function syncSelectAll(filtered) {
        var picks = filtered.map(pickOf);
        var checked = picks.filter(function (p) { return p.checked; }).length;
        els.selectAll.checked = picks.length > 0 && checked === picks.length;
        els.selectAll.indeterminate = checked > 0 && checked < picks.length;
    }

    // ---------- filter + sort ----------
    function getFiltered() {
        var status = currentStatus();
        var q = els.search.value.trim().toLowerCase();
        var out = rows.filter(function (r) {
            return (status === 'all' || r.dataset.status === status) &&
                   (!q || r.dataset.search.indexOf(q) > -1) &&
                   (!els.cat.value || r.dataset.cat === els.cat.value) &&
                   (!els.dist.value || r.dataset.dist === els.dist.value);
        });
        var mode = els.sort.value;
        out.sort(function (a, b) {
            if (mode === 'newest') return a.dataset.age - b.dataset.age;
            if (mode === 'oldest') return b.dataset.age - a.dataset.age;
            return a.dataset.order - b.dataset.order;      // default order (as listed)
        });
        return out;
    }

    // ---------- pagination ----------
    var base = 'inline-flex size-8 items-center justify-center rounded-md text-[11.5px] font-semibold transition ';
    function pagerBtn(label, page, opts) {
        opts = opts || {};
        var cls = base + (opts.active ? 'bg-wine-dark text-white shadow-md shadow-wine/25'
                 : opts.disabled ? 'cursor-not-allowed text-muted-2/50'
                 : 'bg-white text-ink shadow-sm hover:bg-chip');
        return '<button type="button" ' + (opts.disabled ? 'disabled ' : '') + 'data-page="' + page + '" class="' + cls + '"' +
               (opts.aria ? ' aria-label="' + opts.aria + '"' : '') + (opts.active ? ' aria-current="page"' : '') + '>' + label + '</button>';
    }
    var chevL = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>';
    var chevR = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>';

    function render() {
        var f = getFiltered();
        var status = currentStatus();
        var pages = Math.max(1, Math.ceil(f.length / PAGE_SIZE));
        if (state.page > pages) state.page = pages;
        var start = (state.page - 1) * PAGE_SIZE;

        rows.forEach(function (r) { r.hidden = true; });
        f.forEach(function (r) { list.appendChild(r); });                 // apply sort order
        f.slice(start, start + PAGE_SIZE).forEach(function (r) { r.hidden = false; });

        els.queued.textContent = f.length;
        syncSelectAll(f);

        var none = f.length === 0;
        var tabHasRecords = rows.some(function (r) { return status === 'all' || r.dataset.status === status; });
        els.empty.hidden = !none;
        if (none) {
            els.emptyTitle.textContent = tabHasRecords ? 'No applications found' : 'No applications in this status';
            els.emptyText.textContent = tabHasRecords ? 'Try a different search or reset the filters.' : 'No demo applications are in this status.';
            els.showing.textContent = 'Showing 0 of 0 applications';
        } else {
            els.showing.textContent = 'Showing ' + (start + 1) + '\u2013' + Math.min(start + PAGE_SIZE, f.length) + ' of ' + f.length + ' applications';
        }

        var html = pagerBtn(chevL, state.page - 1, { disabled: state.page === 1 || none, aria: 'Previous page' });
        for (var p = 1; p <= pages && !none; p++) html += pagerBtn(p, p, { active: p === state.page });
        html += pagerBtn(chevR, state.page + 1, { disabled: state.page === pages || none, aria: 'Next page' });
        els.pager.innerHTML = html;
    }

    els.pager.addEventListener('click', function (e) {
        var b = e.target.closest('[data-page]');
        if (!b || b.disabled) return;
        state.page = parseInt(b.dataset.page, 10);
        render();
    });

    // ---------- controls ----------
    ['input', 'change'].forEach(function (ev) {
        [els.search, els.cat, els.dist, els.sort].forEach(function (el) {
            el.addEventListener(ev, function () {
                if (el !== els.sort) clearSelection();
                state.page = 1;
                render();
            });
        });
    });
    els.reset.addEventListener('click', function () {
        els.search.value = ''; els.cat.value = ''; els.dist.value = ''; els.sort.value = 'default';
        state.tab = 'pending'; state.page = 1;
        clearSelection();
        document.querySelectorAll('[data-tab]').forEach(function (t) { t.setAttribute('aria-selected', String(t.dataset.tab === 'pending')); });
        render();
    });
    document.querySelectorAll('[data-tab]').forEach(function (t) {
        t.addEventListener('click', function () {
            state.tab = t.dataset.tab; state.page = 1;
            clearSelection();
            document.querySelectorAll('[data-tab]').forEach(function (x) { x.setAttribute('aria-selected', String(x === t)); });
            render();
        });
    });
    els.selectAll.addEventListener('change', function () {
        getFiltered().forEach(function (r) { pickOf(r).checked = els.selectAll.checked; });
        syncSelectAll(getFiltered());
    });
    rows.forEach(function (r) {
        pickOf(r).addEventListener('change', function () { syncSelectAll(getFiltered()); });
    });

    // ---------- batch buttons (demo only) ----------
    document.querySelectorAll('[data-batch]').forEach(function (b) {
        b.addEventListener('click', function () {
            var n = checkedRows().length;
            if (!n) { toast('Select at least one application first.'); return; }
            toast('Additional documents request - demo only (' + n + ' selected, nothing saved).');
        });
    });
    document.querySelectorAll('[data-toast]').forEach(function (b) {
        b.addEventListener('click', function () { toast(b.dataset.toast); });
    });

    // Decision actions use the shared popup partial
    // (admin.partials.vendor-application-decision-popup), UI preview only.

    render();
})();
</script>
@endpush
