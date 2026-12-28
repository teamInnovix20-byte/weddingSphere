@extends('layouts.admin')

@section('title', 'Document Vault - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: Hybrid Document Vault aggregating live
     `vendor_application_documents` (read-only, zero file duplication)
     alongside standalone Admin-managed `vault_documents` on the
     private `local` disk. Served by DocumentVaultController.
     ============================================================ --}}
@php
    $summary = $stats['summary'];
    $categoryCounts = $stats['category_counts'];
    $expiryBuckets = $stats['expiry_buckets'];

    $statusBadgeMap = [
        'pending_verification' => ['label' => 'Pending Verification', 'cls' => 'bg-gold-bg text-gold-ink', 'dot' => 'bg-[#b37b16]'],
        'verified' => ['label' => 'Verified', 'cls' => 'bg-[#e4efe6] text-[#2f7544]', 'dot' => 'bg-[#2f7544]'],
        'changes_requested' => ['label' => 'Changes Requested', 'cls' => 'bg-[#fde3e3] text-[#b3303f]', 'dot' => 'bg-[#b3303f]'],
        'expiring_soon' => ['label' => 'Expiring Soon', 'cls' => 'bg-gold-bg text-gold-ink', 'dot' => 'bg-[#b37b16]'],
        'expired' => ['label' => 'Expired', 'cls' => 'bg-[#fde3e3] text-[#b3303f]', 'dot' => 'bg-[#b3303f]'],
        'flagged' => ['label' => 'Flagged', 'cls' => 'bg-[#fde3e3] text-[#b3303f]', 'dot' => 'bg-[#b3303f]'],
        'superseded' => ['label' => 'Superseded', 'cls' => 'bg-chip text-muted', 'dot' => 'bg-muted-2'],
        'archived' => ['label' => 'Archived', 'cls' => 'bg-chip text-muted', 'dot' => 'bg-muted-2'],
    ];

    $classificationTone = [
        'green' => 'bg-[#e4efe6] text-[#2f7544]',
        'neutral' => 'bg-chip text-[#4a3a3f]',
        'gold' => 'bg-gold-bg text-gold-ink',
        'red' => 'bg-[#fde3e3] text-[#b3303f]',
    ];

    $formatBytes = static function (int|float|null $bytes): string {
        $b = max(0, (int) $bytes);
        if ($b >= 1048576) {
            return number_format($b / 1048576, 1).' MB';
        }
        if ($b >= 1024) {
            return number_format($b / 1024, 0).' KB';
        }
        return $b.' B';
    };

    $mimeShort = static function (?string $mime): string {
        return match ($mime) {
            'application/pdf' => 'PDF',
            'image/jpeg' => 'JPEG',
            'image/png' => 'PNG',
            default => 'FILE',
        };
    };

    $openUploadOnError = $errors->any() && old('_form_action') === 'upload';
    $today = \Illuminate\Support\Carbon::today();
@endphp

<div data-admin-async>

    {{-- ============ Page header ============ --}}
    <x-admin.page-header
        crumb="Integrity & Compliance / Document Vault"
        title="Artisan Legal & Regulatory Document Vault"
        description="Centralized compliance repository aggregating vendor verification documents alongside Admin-managed regulatory rulings in private storage.">
        <a href="{{ route('admin.document-vault.export', $exportQuery) }}"
           data-export-link
           data-async-sync="export"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export CSV
        </a>
        <button type="submit" form="vaultZipExportForm" id="vaultZipExportBtn" disabled
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9] disabled:cursor-not-allowed disabled:opacity-55">
            <x-admin.icon name="archive" :size="14" class="text-muted" />
            <span>Export Selected (ZIP)</span>
            <span id="vaultSelectedCount" class="hidden rounded-full bg-wine-dark px-1.5 py-px text-[9.5px] font-bold text-white">0</span>
        </button>
        <button type="button" data-vault-upload-open
                class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="circle-plus" :size="14" /> Upload Regulatory Ruling
        </button>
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

    {{-- ============ 4 Live Summary Cards ============ --}}
    <section data-async-region="kpis" class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Document vault summary">
        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Documents Vaulted</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[38px] font-semibold leading-none text-wine-dark">{{ number_format($summary['total_active']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                {{ number_format($summary['total_app_docs']) }} app &middot; {{ number_format($summary['total_vault_managed']) }} admin uploads
                @if ($summary['total_superseded'] > 0)
                    &middot; {{ number_format($summary['total_superseded']) }} superseded retained
                @endif
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine">
                <x-admin.icon name="lock" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Pending Verification</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[38px] font-semibold leading-none text-ink">{{ number_format($summary['pending_verification']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                @if ($summary['pending_verification'] > 0)
                    <a href="{{ route('admin.vendor-applications') }}" class="font-semibold text-gold-ink hover:underline">Review in Vendor Applications &rarr;</a>
                @else
                    No submitted documents awaiting review
                @endif
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink">
                <x-admin.icon name="clipboard-check" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-bg-soft"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Expiring Within 30 Days</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[38px] font-semibold leading-none text-ink">{{ number_format($summary['expiring_30']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                {{ number_format($summary['with_expiry']) }} active {{ $summary['with_expiry'] === 1 ? 'document has' : 'documents have' }} expiry dates
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-bg-soft text-wine">
                <x-admin.icon name="clock" :size="16" />
            </span>
        </article>

        <article class="relative min-h-[118px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] transition duration-300 hover:-translate-y-0.5 hover:shadow-[0_10px_24px_rgba(92,19,46,.10)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#fde3e3]/55"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Flagged / Non-Compliant</p>
            <div class="mt-3 flex items-baseline gap-1.5">
                <span class="font-serif text-[38px] font-semibold leading-none text-[#b3303f]">{{ number_format($summary['flagged_non_compliant']) }}</span>
            </div>
            <p class="mt-2.5 text-[10px] text-muted">
                Flagged, changes requested, or expired
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#fde3e3] text-[#b3303f]">
                <x-admin.icon name="shield-alert" :size="16" />
            </span>
        </article>
    </section>

    {{-- ============ Search + Filter Bar ============ --}}
    <form id="vaultFilters" method="GET" action="{{ route('admin.document-vault') }}" data-async-form data-async-autosubmit
          class="mt-5 flex flex-col gap-2.5 rounded-xl bg-white p-3 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <span data-async-region="category-input" class="hidden">
            @if ($filters['category'] !== 'all')
                <input type="hidden" name="category" value="{{ $filters['category'] }}">
            @endif
        </span>

        <div class="flex flex-col gap-2.5 lg:flex-row lg:items-center">
            <label class="flex h-10 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-[#f6f3ec] px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10">
                <x-admin.icon name="search" :size="15" class="text-muted" />
                <input id="vaultSearch" name="q" value="{{ $filters['q'] }}" type="search" data-async-debounce="400"
                       placeholder="Search by title, filename, vendor business, BR/NIC number, authority, or SHA-256..."
                       class="min-w-0 flex-1 border-0 bg-transparent text-[12px] text-ink outline-none placeholder:text-muted-2">
            </label>

            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap sm:items-center">
                <div class="relative sm:w-[172px]">
                    <select id="vaultStatus" name="status" aria-label="Filter by status"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        @foreach ($statusOptions as $val => $label)
                            <option value="{{ $val }}" @selected($filters['status'] === $val)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[186px]">
                    <select id="vaultProvince" name="province" aria-label="Filter by province"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['province'] === 'all')>All 9 Provinces (Sri Lanka)</option>
                        @foreach ($provinces as $pKey => $pLabel)
                            <option value="{{ $pKey }}" @selected($filters['province'] === $pKey)>{{ $pLabel }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[156px]">
                    <select id="vaultSource" name="source" aria-label="Filter by source"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        <option value="all" @selected($filters['source'] === 'all')>All Sources</option>
                        @foreach ($sources as $sKey => $sMeta)
                            <option value="{{ $sKey }}" @selected($filters['source'] === $sKey)>{{ $sMeta['short_label'] ?? $sMeta['label'] }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[154px]">
                    <select id="vaultSort" name="sort" aria-label="Sort documents"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-8 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        @foreach ($sortOptions as $sVal => $sLabel)
                            <option value="{{ $sVal }}" @selected($filters['sort'] === $sVal)>{{ $sLabel }}</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="list-filter" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative sm:w-[88px]">
                    <select id="vaultPerPage" name="per_page" aria-label="Rows per page"
                            class="h-10 w-full appearance-none rounded-lg bg-[#f6f3ec] pl-3 pr-7 text-[11.5px] font-medium text-ink outline-none transition hover:bg-[#f1ece3] focus:ring-[3px] focus:ring-wine/15">
                        @foreach ($perPageOptions as $size)
                            <option value="{{ $size }}" @selected($filters['per_page'] === $size)>{{ $size }}/pg</option>
                        @endforeach
                    </select>
                    <x-admin.icon name="chevron-down" :size="12" class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <a href="{{ route('admin.document-vault') }}" data-async-link data-async-reset aria-label="Reset filters" title="Reset filters"
                   class="inline-flex size-10 items-center justify-center rounded-lg bg-[#f6f3ec] text-[#4a3a3f] transition hover:bg-[#f1ece3] hover:text-wine">
                    <x-admin.icon name="rotate" :size="15" />
                </a>
                <button type="submit" class="sr-only">Apply filters</button>
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line/50 pt-2">
            <label class="inline-flex cursor-pointer items-center gap-2 text-[11px] font-medium text-[#4a3a3f]">
                <input type="checkbox" name="show_superseded" value="1" @checked($filters['show_superseded'])
                       class="size-3.5 rounded border-line text-wine focus:ring-wine/20">
                <span>Show superseded versions ({{ number_format($summary['total_superseded']) }} retained)</span>
            </label>
            <span class="text-[10.5px] text-muted">
                Private local storage (<code class="font-mono text-[10px]">storage/app/private</code>) &middot; SHA-256 verified
            </span>
        </div>
    </form>

    {{-- ============ Category Tabs ============ --}}
    <div data-async-region="tabs" data-async-links
         class="mt-4 flex gap-1.5 overflow-x-auto rounded-xl bg-white p-2 shadow-[0_1px_3px_rgba(92,19,46,.06)] [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
         role="tablist" aria-label="Document category">
        @php
            $allTabQuery = array_filter([
                'q' => $filters['q'] !== '' ? $filters['q'] : null,
                'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
                'province' => $filters['province'] !== 'all' ? $filters['province'] : null,
                'source' => $filters['source'] !== 'all' ? $filters['source'] : null,
                'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
                'per_page' => $filters['per_page'] !== 15 ? $filters['per_page'] : null,
                'show_superseded' => $filters['show_superseded'] ? '1' : null,
            ], static fn ($v) => $v !== null && $v !== '');
        @endphp
        <a href="{{ route('admin.document-vault', $allTabQuery) }}"
           role="tab"
           data-tab="all"
           aria-selected="{{ $filters['category'] === 'all' ? 'true' : 'false' }}"
           class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-[11.5px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
            All Vault Files
            <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $categoryCounts['all'] ?? 0 }}</span>
        </a>
        @foreach ($categories as $catKey => $catMeta)
            @php
                $tabQuery = array_merge($allTabQuery, ['category' => $catKey]);
            @endphp
            <a href="{{ route('admin.document-vault', $tabQuery) }}"
               role="tab"
               data-tab="{{ $catKey }}"
               aria-selected="{{ $filters['category'] === $catKey ? 'true' : 'false' }}"
               class="group inline-flex shrink-0 items-center gap-2 whitespace-nowrap rounded-lg px-3 py-2 text-[11.5px] font-medium text-[#4a3a3f] transition hover:bg-chip aria-selected:bg-wine-dark aria-selected:font-semibold aria-selected:text-white aria-selected:shadow-md aria-selected:shadow-wine/20">
                {{ $catMeta['short_label'] ?? $catMeta['label'] }}
                <span class="rounded-full bg-chip px-1.5 py-px text-[9.5px] font-bold text-muted group-aria-selected:bg-gold-bg group-aria-selected:text-gold-ink">{{ $categoryCounts[$catKey] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    {{-- ============ Hidden form carrying selected keys for ZIP export ============ --}}
    <form id="vaultZipExportForm" method="POST" action="{{ route('admin.document-vault.export-zip') }}" class="hidden">
        @csrf
        <div id="vaultZipKeysContainer"></div>
    </form>

    {{-- ============ Vault Directory Table ============ --}}
    <section data-async-region="results" data-async-links
             class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]"
             aria-label="Document vault directory">
        <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3">
            <label class="inline-flex cursor-pointer items-center gap-2 text-[10.5px] font-bold uppercase tracking-[.06em] text-ink">
                <input type="checkbox" id="vaultSelectAll"
                       class="size-3.5 rounded border-line text-wine focus:ring-wine/20"
                       @disabled($documents->isEmpty())>
                <span>Select all on current page ({{ $documents->count() }} {{ $documents->count() === 1 ? 'file' : 'files' }})</span>
            </label>
            <p class="text-[10px] font-medium text-muted">
                {{ number_format($documents->total()) }} matching {{ $documents->total() === 1 ? 'record' : 'records' }}
                &middot; Max {{ $zipMaxFiles }} files per ZIP export
            </p>
        </div>

        <div class="overflow-x-auto bg-white">
            <table class="w-full min-w-[1060px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-line/70 bg-bg-soft/60 text-[9.5px] font-bold uppercase tracking-[.1em] text-[#6c5f63]">
                        <th class="w-10 px-3 py-3 text-center"><span class="sr-only">Select</span></th>
                        <th class="px-3 py-3">Document Title &amp; Checksum</th>
                        <th class="px-3 py-3">Vendor / Organization</th>
                        <th class="px-3 py-3">Category &amp; Authority</th>
                        <th class="px-3 py-3">Ingestion &amp; Expiry</th>
                        <th class="px-3 py-3">Compliance Status</th>
                        <th class="px-3 py-3">Classification</th>
                        <th class="px-3 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody id="vaultRows" class="divide-y divide-line/70">
                    @forelse ($documents as $row)
                        @php
                            $catMeta = $categories[$row->category] ?? ['label' => $row->category, 'icon' => 'file-text'];
                            $clsMeta = $classifications[$row->classification] ?? ['label' => ucfirst((string) $row->classification), 'tone' => 'neutral', 'icon' => 'lock'];
                            $clsStyle = $classificationTone[$clsMeta['tone'] ?? 'neutral'] ?? $classificationTone['neutral'];
                            $st = $statusBadgeMap[$row->effective_status] ?? ['label' => ucwords(str_replace('_', ' ', (string) $row->effective_status)), 'cls' => 'bg-chip text-muted', 'dot' => 'bg-muted-2'];
                            $rowTone = in_array($row->effective_status, ['expired', 'flagged', 'changes_requested'], true) ? 'bg-[#fff7f7]' : '';
                            $expiryCarbon = $row->expiry_date ? \Illuminate\Support\Carbon::parse($row->expiry_date) : null;
                            $ingestedCarbon = $row->ingested_at ? \Illuminate\Support\Carbon::parse($row->ingested_at) : null;
                        @endphp
                        <tr class="transition-colors hover:bg-[#fffaf8] {{ $rowTone }}" data-vault-row="{{ $row->doc_key }}">
                            <td class="px-3 py-3.5 text-center align-top">
                                <input type="checkbox"
                                       data-vault-pick
                                       value="{{ $row->doc_key }}"
                                       aria-label="Select {{ $row->title }}"
                                       class="mt-1 size-3.5 rounded border-line text-wine focus:ring-wine/20">
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <div class="flex items-start gap-2.5">
                                    <span class="mt-0.5 inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-chip text-wine">
                                        <x-admin.icon :name="$catMeta['icon'] ?? 'file-text'" :size="15" />
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.document-vault.show', $row->doc_key) }}"
                                           class="block max-w-[260px] truncate text-[12px] font-semibold text-wine-dark transition hover:text-wine">
                                            {{ $row->title }}
                                        </a>
                                        <p class="mt-0.5 max-w-[260px] truncate text-[10px] text-muted">
                                            {{ $row->original_name ?: 'Untitled file' }} &middot; v{{ $row->version }}
                                        </p>
                                        <p class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[9.5px] text-muted-2">
                                            <span class="rounded bg-bg-soft px-1.5 py-px font-semibold text-[#4a3a3f]">{{ $mimeShort($row->mime) }}</span>
                                            <span>{{ $formatBytes($row->size) }}</span>
                                            @if ($row->checksum_sha256)
                                                <code class="font-mono text-[9px] text-muted" title="{{ $row->checksum_sha256 }}">SHA-256: {{ substr($row->checksum_sha256, 0, 10) }}&hellip;</code>
                                            @else
                                                <span>Checksum on inspect</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <p class="text-[11.5px] font-semibold text-ink">{{ $row->organization_name }}</p>
                                @if ($row->br_number !== '')
                                    <p class="mt-0.5 font-mono text-[9.5px] text-muted">{{ $row->br_number }}</p>
                                @endif
                                @if ($row->province)
                                    <p class="mt-0.5 text-[9.5px] text-muted">
                                        {{ \App\Support\SriLankanRegions::provinceLabel($row->province) }}
                                    </p>
                                @endif
                                <span class="mt-1 inline-flex rounded bg-bg-soft px-1.5 py-px text-[8.5px] font-semibold uppercase tracking-[.05em] text-muted">
                                    {{ $row->source_type === 'vendor_application_document' ? 'Vendor App' : 'Admin Vault' }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <p class="text-[11.5px] font-medium text-ink">{{ $catMeta['label'] }}</p>
                                <p class="mt-0.5 max-w-[200px] text-[10px] text-muted">{{ $row->regulatory_authority ?: '—' }}</p>
                            </td>
                            <td class="px-3 py-3.5 align-top text-[10.5px]">
                                <p class="text-ink">
                                    <span class="text-muted">Ingested:</span> {{ $ingestedCarbon?->format('M j, Y') ?? '—' }}
                                </p>
                                @if ($expiryCarbon)
                                    @php $isPast = $expiryCarbon->isBefore($today); @endphp
                                    <p class="mt-0.5 font-medium {{ $isPast ? 'text-[#b3303f]' : 'text-muted' }}">
                                        {{ $isPast ? 'Expired:' : 'Expires:' }} {{ $expiryCarbon->format('M j, Y') }}
                                    </p>
                                @else
                                    <p class="mt-0.5 text-muted-2">No expiry date set</p>
                                @endif
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-1 text-[9.5px] font-bold {{ $st['cls'] }}">
                                    <span class="size-1.5 rounded-full {{ $st['dot'] }}"></span>
                                    {{ $st['label'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 align-top">
                                <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2 py-0.5 text-[9.5px] font-semibold {{ $clsStyle }}">
                                    <x-admin.icon :name="$clsMeta['icon'] ?? 'lock'" :size="10" />
                                    {{ $clsMeta['label'] }}
                                </span>
                            </td>
                            <td class="px-3 py-3.5 text-right align-top">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.document-vault.preview', $row->doc_key) }}" target="_blank" rel="noopener" title="Preview privately"
                                       class="inline-flex size-7 items-center justify-center rounded-md bg-bg-soft text-[#4a3a3f] transition hover:bg-chip hover:text-wine-dark">
                                        <x-admin.icon name="eye" :size="13" />
                                    </a>
                                    <a href="{{ route('admin.document-vault.download', $row->doc_key) }}" data-no-async title="Download file"
                                       class="inline-flex size-7 items-center justify-center rounded-md bg-bg-soft text-[#4a3a3f] transition hover:bg-chip hover:text-wine-dark">
                                        <x-admin.icon name="download" :size="13" />
                                    </a>
                                    <a href="{{ route('admin.document-vault.show', $row->doc_key) }}"
                                       class="inline-flex h-7 items-center rounded-md bg-wine-dark px-2.5 text-[10px] font-semibold text-white transition hover:bg-wine">
                                        Inspect
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                                    <x-admin.icon name="shield-check" :size="20" />
                                </span>
                                <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">
                                    {{ $hasActiveFilters ? 'No documents match your filters' : 'Your Document Vault is currently empty' }}
                                </h3>
                                <p class="mx-auto mt-1 max-w-[460px] text-[12px] text-muted">
                                    @if ($hasActiveFilters)
                                        Try clearing the search term, switching category tabs, or resetting your filters.
                                    @else
                                        Vendor verification documents uploaded during onboarding appear here automatically, or you can upload an Admin-managed regulatory ruling.
                                    @endif
                                </p>
                                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                    @if ($hasActiveFilters)
                                        <a href="{{ route('admin.document-vault') }}" data-async-reset
                                           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                                            <x-admin.icon name="rotate" :size="13" /> Reset Filters
                                        </a>
                                    @endif
                                    <button type="button" data-vault-upload-open
                                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                                        <x-admin.icon name="circle-plus" :size="13" /> Upload Regulatory Ruling
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Footer + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-4 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <span class="font-semibold">
                @if ($documents->total() > 0)
                    Showing {{ $documents->firstItem() }}&ndash;{{ $documents->lastItem() }} of {{ number_format($documents->total()) }} documents
                @else
                    Showing 0 of 0 documents
                @endif
            </span>
            @if ($documents->lastPage() > 1)
                <nav aria-label="Pagination" class="flex flex-wrap items-center gap-1">
                    @if ($documents->onFirstPage())
                        <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&laquo;</span>
                    @else
                        <a href="{{ $documents->previousPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&laquo;</a>
                    @endif
                    @foreach ($documents->getUrlRange(max(1, $documents->currentPage() - 2), min($documents->lastPage(), $documents->currentPage() + 2)) as $pageNum => $pageUrl)
                        @if ($pageNum === $documents->currentPage())
                            <span aria-current="page" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-wine-dark px-2 font-bold text-white">{{ $pageNum }}</span>
                        @else
                            <a href="{{ $pageUrl }}" class="inline-flex h-7 min-w-[28px] items-center justify-center rounded-md bg-white px-2 text-ink ring-1 ring-line/60 hover:bg-chip">{{ $pageNum }}</a>
                        @endif
                    @endforeach
                    @if ($documents->hasMorePages())
                        <a href="{{ $documents->nextPageUrl() }}" class="inline-flex h-7 items-center rounded-md bg-white px-2.5 text-ink ring-1 ring-line/60 hover:bg-chip">&raquo;</a>
                    @else
                        <span class="inline-flex h-7 items-center rounded-md px-2 text-muted-2">&raquo;</span>
                    @endif
                </nav>
            @endif
        </div>
    </section>

    {{-- ============ Bottom Panels: Expiry Engine + Government Gateway Boundary ============ --}}
    <div class="mt-5 grid gap-4 xl:grid-cols-[1.25fr_1fr]">

        {{-- Expiry & Renewal Monitoring --}}
        <section data-async-region="expiry-panel" class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Expiry and renewal monitoring">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex items-start gap-2.5">
                    <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-chip text-wine">
                        <x-admin.icon name="alarm-clock" :size="16" />
                    </span>
                    <div>
                        <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Expiry &amp; Renewal Monitoring</h2>
                        <p class="mt-0.5 text-[10.5px] text-muted">
                            In-app database notifications to active Admins only. External SMS gateways and SMTP email relays are not configured.
                        </p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.document-vault.reminders.run') }}">
                    @csrf
                    <button type="submit"
                            class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3 text-[10.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                        <x-admin.icon name="rotate" :size="12" class="text-muted" /> Run Expiry Check Now
                    </button>
                </form>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-[#f5d9a8] bg-[#fffaf0] p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-gold-ink">T-60 Days</p>
                    <p class="mt-1.5 font-serif text-[26px] font-semibold leading-none text-ink">{{ number_format($expiryBuckets['t60']) }}</p>
                    <p class="mt-1 text-[10px] text-muted">31&ndash;60 days remaining</p>
                </div>
                <div class="rounded-xl border border-[#f5d9a8] bg-gold-bg/50 p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-gold-ink">T-30 Days</p>
                    <p class="mt-1.5 font-serif text-[26px] font-semibold leading-none text-ink">{{ number_format($expiryBuckets['t30']) }}</p>
                    <p class="mt-1 text-[10px] text-muted">8&ndash;30 days remaining</p>
                </div>
                <div class="rounded-xl border border-[#f5c2c7] bg-[#fff5f5] p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-[#b3303f]">T-7 Days</p>
                    <p class="mt-1.5 font-serif text-[26px] font-semibold leading-none text-[#b3303f]">{{ number_format($expiryBuckets['t7']) }}</p>
                    <p class="mt-1 text-[10px] text-muted">0&ndash;7 days remaining</p>
                </div>
                <div class="rounded-xl border border-[#f5c2c7] bg-[#fde3e3]/50 p-3.5">
                    <p class="text-[9.5px] font-bold uppercase tracking-[.06em] text-[#b3303f]">Already Expired</p>
                    <p class="mt-1.5 font-serif text-[26px] font-semibold leading-none text-[#b3303f]">{{ number_format($expiryBuckets['expired']) }}</p>
                    <p class="mt-1 text-[10px] text-muted">Past expiry date</p>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line/60 pt-3 text-[10px] text-muted">
                <span>
                    Last reminder run:
                    <strong class="font-semibold text-ink">
                        {{ $stats['last_reminder_run'] ? \Illuminate\Support\Carbon::parse($stats['last_reminder_run'])->format('M j, Y H:i') : 'Never run yet' }}
                    </strong>
                </span>
                <span>
                    Dispatched this month:
                    <strong class="font-semibold text-ink">{{ number_format($stats['reminders_dispatched_month']) }}</strong>
                    &middot; Total: <strong class="font-semibold text-ink">{{ number_format($stats['reminders_dispatched_total']) }}</strong>
                </span>
            </div>
        </section>

        {{-- Government Gateway Sync Status (Honest Integration Boundary) --}}
        <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Government gateway integration status">
            <div class="flex items-start gap-2.5">
                <span class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-gold-bg text-gold-ink">
                    <x-admin.icon name="server" :size="16" />
                </span>
                <div>
                    <h2 class="font-serif text-[17px] font-semibold leading-tight text-wine-dark">Government Gateway Status</h2>
                    <p class="mt-0.5 text-[10.5px] text-muted">External statutory API connectors are not configured in this environment.</p>
                </div>
            </div>

            <ul class="mt-4 space-y-2.5">
                @foreach ($gateways as $gw)
                    <li class="flex items-center justify-between gap-3 rounded-xl bg-bg-soft/70 px-3.5 py-2.5">
                        <div class="min-w-0">
                            <p class="truncate text-[11.5px] font-semibold text-ink">{{ $gw['name'] }}</p>
                            <p class="truncate text-[10px] text-muted">{{ $gw['description'] }}</p>
                        </div>
                        <span class="shrink-0 rounded-full bg-chip px-2.5 py-0.5 text-[9.5px] font-bold text-muted">
                            {{ ! empty($gw['configured']) ? 'Configured' : 'Not Configured' }}
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line/60 pt-3 text-[10px] text-muted">
                <span>
                    <strong class="font-semibold text-ink">{{ $configuredGatewaysCount }} / {{ $totalGatewaysCount }}</strong> gateways configured
                </span>
                <a href="{{ route('admin.audit') }}" class="inline-flex items-center gap-1 font-semibold text-wine hover:text-wine-dark">
                    View Audit Logs <x-admin.icon name="arrow-right" :size="11" />
                </a>
            </div>
        </section>
    </div>

</div>

{{-- ============ Upload Regulatory Ruling Dialog ============ --}}
<x-admin.dialog
    id="vaultUploadDialog"
    title="Upload Regulatory Document"
    description="Files are stored privately on the local disk with generated UUID filenames and SHA-256 checksums. PDF, JPG, JPEG, or PNG up to {{ $maxUploadMb }} MB."
    width="560">
    <x-slot:body>
        <form id="vaultUploadForm" method="POST" action="{{ route('admin.document-vault.store') }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <input type="hidden" name="_form_action" value="upload">

            <div>
                <label for="uploadTitle" class="block text-[10.5px] font-semibold text-ink">Document Title *</label>
                <input id="uploadTitle" name="title" type="text" required maxlength="200" value="{{ old('title') }}"
                       placeholder="e.g. CAA Commercial Drone Operations Directive 2026"
                       class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="uploadCategory" class="block text-[10.5px] font-semibold text-ink">Category *</label>
                    <select id="uploadCategory" name="category" required
                            class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($categories as $cKey => $cMeta)
                            <option value="{{ $cKey }}" @selected(old('category', 'regulatory_ruling') === $cKey)>{{ $cMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="uploadClassification" class="block text-[10.5px] font-semibold text-ink">Classification *</label>
                    <select id="uploadClassification" name="classification" required
                            class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($classifications as $clKey => $clMeta)
                            <option value="{{ $clKey }}" @selected(old('classification', 'internal') === $clKey)>{{ $clMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="uploadAuthority" class="block text-[10.5px] font-semibold text-ink">Regulatory Authority</label>
                    <input id="uploadAuthority" name="regulatory_authority" list="vaultAuthoritiesList" maxlength="120" value="{{ old('regulatory_authority') }}"
                           placeholder="e.g. WeddingSphere Compliance Office"
                           class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    <datalist id="vaultAuthoritiesList">
                        @foreach ($authorities as $auth)
                            <option value="{{ $auth }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label for="uploadExpiry" class="block text-[10.5px] font-semibold text-ink">Expiry Date (optional)</label>
                    <input id="uploadExpiry" name="expiry_date" type="date" value="{{ old('expiry_date') }}"
                           class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="uploadVendor" class="block text-[10.5px] font-semibold text-ink">Linked Vendor (optional)</label>
                    <select id="uploadVendor" name="vendor_id"
                            class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="">Platform Regulatory (no vendor)</option>
                        @foreach ($vendors as $vendor)
                            <option value="{{ $vendor->getKey() }}" @selected((string) old('vendor_id') === (string) $vendor->getKey())>{{ $vendor->business_name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="uploadDistrict" class="block text-[10.5px] font-semibold text-ink">District (optional)</label>
                    <select id="uploadDistrict" name="district"
                            class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="">Unassigned / Islandwide</option>
                        @foreach ($districts as $dKey => $dLabel)
                            <option value="{{ $dKey }}" @selected(old('district') === $dKey)>{{ $dLabel }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="uploadDescription" class="block text-[10.5px] font-semibold text-ink">Description (optional)</label>
                <textarea id="uploadDescription" name="description" rows="2" maxlength="2000"
                          class="mt-1 w-full rounded-lg border border-line/80 bg-[#f6f3ec] p-2.5 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">{{ old('description') }}</textarea>
            </div>

            <div>
                <label for="uploadFile" class="block text-[10.5px] font-semibold text-ink">Document File (PDF, JPG, JPEG, PNG &middot; max {{ $maxUploadMb }} MB) *</label>
                <input id="uploadFile" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                       class="mt-1 block w-full rounded-lg border border-line/80 bg-[#f6f3ec] p-2 text-[11.5px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-wine-dark file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-white hover:file:bg-wine">
            </div>
        </form>
    </x-slot:body>
    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="vaultUploadForm"
                class="inline-flex h-9 items-center justify-center rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
            Upload to Private Vault
        </button>
    </x-slot:actions>
</x-admin.dialog>

@endsection

@push('scripts')
<script>
(function () {
    var uploadDialog = document.getElementById('vaultUploadDialog');
    var zipBtn = document.getElementById('vaultZipExportBtn');
    var zipCount = document.getElementById('vaultSelectedCount');
    var zipContainer = document.getElementById('vaultZipKeysContainer');
    var zipForm = document.getElementById('vaultZipExportForm');

    function getPicks() {
        return Array.prototype.slice.call(document.querySelectorAll('#vaultRows [data-vault-pick]'));
    }

    function syncSelection() {
        var selectAll = document.getElementById('vaultSelectAll');
        var picks = getPicks();
        var selected = picks.filter(function (el) { return el.checked; });

        if (selectAll) {
            selectAll.checked = picks.length > 0 && selected.length === picks.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < picks.length;
        }

        if (zipBtn) {
            zipBtn.disabled = selected.length === 0;
        }
        if (zipCount) {
            zipCount.textContent = String(selected.length);
            zipCount.classList.toggle('hidden', selected.length === 0);
        }
        if (zipContainer) {
            zipContainer.replaceChildren();
            selected.forEach(function (el) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'doc_keys[]';
                input.value = el.value;
                zipContainer.appendChild(input);
            });
        }
    }

    document.addEventListener('change', function (event) {
        var target = event.target;
        if (!target) return;

        if (target.id === 'vaultSelectAll') {
            var checked = target.checked;
            getPicks().forEach(function (el) { el.checked = checked; });
            syncSelection();
            return;
        }

        if (target.matches && target.matches('#vaultRows [data-vault-pick]')) {
            syncSelection();
            return;
        }

        if (target.name === 'show_superseded' && target.closest && target.closest('#vaultFilters')) {
            var form = target.closest('form');
            if (form) form.requestSubmit();
        }
    });

    if (zipForm) {
        zipForm.addEventListener('submit', function (event) {
            syncSelection();
            if (!zipContainer || zipContainer.children.length === 0) {
                event.preventDefault();
            }
        });
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest && event.target.closest('[data-vault-upload-open]');
        if (opener && uploadDialog && !uploadDialog.open) {
            uploadDialog.showModal();
            return;
        }
        var closer = event.target.closest && event.target.closest('[data-dialog-close]');
        if (closer) {
            var dlg = closer.closest('dialog');
            if (dlg && dlg.open) dlg.close();
        }
    });

    if (uploadDialog) {
        uploadDialog.addEventListener('click', function (event) {
            if (event.target === uploadDialog) uploadDialog.close();
        });
    }

    document.addEventListener('admin:async:updated', syncSelection);
    syncSelection();

    @if ($openUploadOnError)
        if (uploadDialog && !uploadDialog.open) uploadDialog.showModal();
    @endif
})();
</script>
@endpush
