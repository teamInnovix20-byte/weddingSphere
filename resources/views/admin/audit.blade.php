@extends('layouts.admin')

@section('title', 'System Activity & Audit Logs - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     DATA-BACKED PAGE: records, filters, pagination, CSV export and
     hash-chain verification are served by App\Http\Controllers\Admin\AuditLogController
     (routes: admin.audit, admin.audit.verify, admin.audit.export).
     ============================================================ --}}
@php
    // Catalogues come from the model so the page and the backend never drift apart.
    $domains = \App\Models\AuditLog::DOMAINS;
    $severities = \App\Models\AuditLog::SEVERITIES;
    $actorTypes = \App\Models\AuditLog::ACTOR_TYPES;

    // Presentation-only metadata for the activity-category badge.
    $domainMeta = [
        'esc' => ['icon' => 'banknote',    'class' => 'bg-[#fedb9b] text-[#8a5a10]'],
        'int' => ['icon' => 'gavel',       'class' => 'bg-[#f3e7e5] text-wine-dark'],
        'sec' => ['icon' => 'shield',      'class' => 'bg-[#fddcdc] text-[#b3303f]'],
        'ven' => ['icon' => 'badge-check', 'class' => 'bg-[#f1ebe6] text-ink'],
        'usr' => ['icon' => 'users',       'class' => 'bg-[#e4efe6] text-[#3b7a52]'],
        'cfg' => ['icon' => 'settings',    'class' => 'bg-chip text-wine-dark'],
    ];

    // The actual chain protocol label, taken from the writer itself.
    $chainVersion = \App\Services\AuditLogger::CHAIN_VERSION;

    // Only the ranges the controller advertises, labelled for humans.
    $rangeLabels = array_intersect_key([
        '24h' => 'Past 24 Hours',
        '3d' => 'Past 3 Days',
        '7d' => 'Past 7 Days',
        '30d' => 'Past 30 Days',
        'all' => 'All Time',
    ], array_flip($availableRanges));

    // max() returns a raw string from the database; normalise it explicitly.
    $latestEvent = $latestOccurredAt
        ? \Illuminate\Support\Carbon::parse($latestOccurredAt, 'UTC')->setTimezone('Asia/Colombo')
        : null;

    // Quick filters use the same query parameters the controller validates.
    $presets = [
        ['key' => 'mfa', 'label' => 'Failed Login Attempts (24h)', 'icon' => 'shield-alert', 'tone' => 'text-[#c43d4b]', 'params' => ['q' => 'login', 'domain' => 'sec', 'range' => '24h']],
        ['key' => 'escrow', 'label' => 'Manual Payment Releases', 'icon' => 'dollar', 'tone' => 'text-[#b0701a]', 'params' => ['q' => 'released', 'domain' => 'esc', 'range' => '7d']],
        ['key' => 'privilege', 'label' => 'Administrator Permission Changes', 'icon' => 'shield-user', 'tone' => 'text-wine-dark', 'params' => ['q' => 'permission', 'domain' => 'sec', 'range' => '7d']],
        ['key' => 'deletion', 'label' => 'Data Deletion Activities', 'icon' => 'file-x', 'tone' => 'text-muted', 'params' => ['q' => 'deletion', 'domain' => 'int', 'range' => '7d']],
    ];

    // Empty filters are dropped from the export URL so it stays readable.
    $exportFilters = array_filter($filters, fn ($value) => $value !== null && $value !== '');

    // Two-letter avatar initials for human actors (honorifics are skipped).
    $initials = function (?string $name): string {
        $parts = preg_split('/\s+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $skip = ['dr.', 'dr', 'mr.', 'mr', 'mrs.', 'mrs', 'ms.', 'ms', 'prof.', 'prof'];

        $parts = array_values(array_filter(
            $parts,
            fn (string $part): bool => ! in_array(mb_strtolower($part), $skip, true),
        ));

        $letters = '';

        foreach (array_slice($parts, 0, 2) as $part) {
            $letters .= mb_strtoupper(mb_substr($part, 0, 1));
        }

        return $letters !== '' ? $letters : 'WS';
    };

    $number = fn (int|float|null $value): string => number_format((int) $value);
@endphp

<div class="mx-auto max-w-[1180px]">

    {{-- ============ Breadcrumb + title + header actions ============ --}}
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-1.5 text-[10.5px] text-muted">
        <a href="{{ route('admin.overview') }}" class="transition hover:text-wine">Admin Console</a>
        <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
        <a href="#" data-toast="Governance &amp; Security - this section index is built in a later feature." class="transition hover:text-wine">Governance &amp; Security</a>
        <x-admin.icon name="chevron-right" :size="10" class="text-muted-2" />
        <strong class="font-semibold text-wine-dark">System Activity &amp; Audit Logs</strong>
    </nav>

    <div class="mt-2 flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0 max-w-[720px]">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                <h1 class="font-serif text-[20px] font-semibold leading-[1.2] text-wine-dark sm:text-[21px] lg:text-[22px]">System Activity &amp; Audit Logs</h1>
                <span class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-[3px] text-[9.5px] font-semibold text-gold-ink shadow-[0_1px_3px_rgba(92,19,46,.08)]">
                    <x-admin.icon name="shield" :size="10" /> Protected Audit Records
                </span>
            </div>
            <p class="mt-2 text-[12px] leading-relaxed text-muted">Track administrative actions, payment activities, account changes, and security events across WeddingSphere.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2 lg:shrink-0 lg:pt-1">
            <button type="button" id="verifyBtn"
                    class="inline-flex h-8 items-center gap-2 rounded-lg bg-white px-3.5 text-[11px] font-semibold text-ink shadow-[0_1px_3px_rgba(92,19,46,.08)] transition hover:-translate-y-0.5 hover:shadow-md disabled:cursor-wait disabled:opacity-70 disabled:hover:translate-y-0">
                <x-admin.icon name="shield-check" :size="14" /> <span id="verifyLabel">Verify Audit Integrity</span>
            </button>

            <div class="relative">
                <button type="button" id="exportBtn" aria-haspopup="menu" aria-expanded="false"
                        class="inline-flex h-8 items-center gap-2 rounded-lg bg-wine-dark px-3.5 text-[11px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
                    <x-admin.icon name="download" :size="14" /> Export Audit Logs <x-admin.icon name="chevron-down" :size="12" class="opacity-80" />
                </button>
                <div id="exportMenu" role="menu" hidden
                     class="absolute right-0 top-full z-30 mt-1.5 w-[250px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.18)] ring-1 ring-line/70">
                    <a role="menuitem" href="{{ route('admin.audit.export', $exportFilters) }}"
                       class="flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-chip">
                        <x-admin.icon name="download" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">CSV &mdash; current filtered view</strong><span class="block text-[9.5px] text-muted">Up to 500 matching records, oldest first</span></span>
                    </a>
                    <button type="button" role="menuitem" disabled aria-disabled="true"
                            class="flex w-full cursor-not-allowed items-start gap-2.5 rounded-lg px-2.5 py-2 text-left opacity-60">
                        <x-admin.icon name="file-lock" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">Certified PDF &mdash; signed</strong><span class="block text-[9.5px] text-muted">Not available yet</span></span>
                    </button>
                    <button type="button" role="menuitem" disabled aria-disabled="true"
                            class="flex w-full cursor-not-allowed items-start gap-2.5 rounded-lg px-2.5 py-2 text-left opacity-60">
                        <x-admin.icon name="hash" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">JSON &mdash; with integrity proofs</strong><span class="block text-[9.5px] text-muted">Not available yet</span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Audit ledger status card ============ --}}
    <section class="mt-3.5 flex flex-col gap-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:items-center lg:justify-between" aria-label="Audit ledger status">
        <div class="flex min-w-0 items-center gap-4">
            <span class="inline-flex size-[38px] shrink-0 items-center justify-center rounded-xl bg-[#eee5e5] text-wine-dark"><x-admin.icon name="shield-user" :size="18" /></span>
            <div class="min-w-0">
                <p class="text-[8px] font-bold uppercase tracking-[.1em] text-gold-ink">Audit Ledger Status</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1">
                    <h2 class="text-[13.5px] font-semibold leading-tight text-wine-dark">Hash-Chained Audit Ledger</h2>
                    <span id="verifyStateBadge" class="inline-flex items-center gap-1 rounded-full bg-chip-2 px-2 py-[2px] text-[8.5px] font-bold text-muted">
                        <i id="verifyStateDot" class="inline-block size-[5px] rounded-full bg-muted-2"></i>
                        <span id="verifyStateText">Not yet verified</span>
                    </span>
                </div>
                <p class="mt-1.5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-gold-bg px-2 py-[2px] text-[8.5px] font-bold text-gold-ink"><x-admin.icon name="lock" :size="9" /> Append-only &mdash; edits and deletions are rejected</span>
                </p>
                <p class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[9px] text-muted">
                    <span class="inline-flex items-center gap-2"><i class="inline-block size-[3px] rounded-full bg-muted-2"></i><span>Total Audit Records: {{ $number($totalRecords) }}</span></span>
                    <span class="inline-flex items-center gap-2"><i class="inline-block size-[3px] rounded-full bg-muted-2"></i><span>Most recent event: {{ $latestEvent ? $latestEvent->format('M j, Y').' '."\u{2022}".' '.$latestEvent->format('H:i').' UTC+05:30' : 'No events recorded' }}</span></span>
                </p>
                <p id="verifyDetail" aria-live="polite" class="mt-2 rounded-lg bg-bg-soft px-3 py-2 text-[10px] font-medium leading-relaxed text-ink">Not yet verified &mdash; no verification has been run on this page.</p>
                <p class="mt-1 text-[9px] font-medium text-gold-ink">Verification recomputes the SHA-256 hash chain from the first record to the latest.</p>
            </div>
        </div>

        <dl class="grid shrink-0 grid-cols-3 divide-x divide-[#ecd9d5] rounded-xl bg-bg-soft py-2.5 lg:w-[384px]">
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Last Checked</dt>
                <dd id="verifyCheckedAt" class="mt-1 text-[11px] font-bold leading-tight text-ink">&mdash;</dd>
            </div>
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Chain Protocol</dt>
                <dd class="mt-1 font-mono text-[11px] font-bold leading-tight text-ink">{{ $chainVersion }}</dd>
            </div>
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Verification Issues</dt>
                <dd id="verifyIssues" class="mt-1 text-[14px] font-bold leading-none text-ink">&mdash;</dd>
            </div>
        </dl>
    </section>

    {{-- ============ Search + filters (real GET form) ============ --}}
    <form id="auditFilterForm" method="GET" action="{{ route('admin.audit') }}" role="search"
          class="mt-3.5 flex flex-col gap-1.5 rounded-xl bg-white p-1.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:flex-wrap lg:items-center">
        <input type="hidden" name="range" value="{{ $filters['range'] }}">

        <label class="flex h-8 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-chip-2 px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 lg:min-w-[200px]">
            <x-admin.icon name="search" :size="14" class="text-muted" />
            <input id="auditSearch" name="q" value="{{ $filters['q'] }}" type="search" autocomplete="off" aria-label="Search audit logs"
                   placeholder="Search audit logs by administrator, activity, IP address, or record..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[11px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:flex lg:max-w-full lg:shrink-0 lg:flex-wrap lg:items-center">
            <div class="relative lg:w-[152px]">
                <select id="fSeverity" name="severity" aria-label="Severity" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Severity Levels</option>
                    @foreach ($severities as $k => $v)
                        <option value="{{ $k }}" @selected($filters['severity'] === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative lg:w-[172px]">
                <select id="fDomain" name="domain" aria-label="Activity Category" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Activity Categories</option>
                    @foreach ($domains as $k => $v)
                        <option value="{{ $k }}" @selected($filters['domain'] === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            {{-- Actor select fills the wider slot that the design already reserves before the date range --}}
            <div class="relative col-span-2 sm:col-span-1 lg:w-[268px]">
                <select id="fActor" name="actor_type" aria-label="Administrator or system service" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Administrators &amp; Automated Services</option>
                    @foreach ($actorTypes as $k => $v)
                        <option value="{{ $k }}" @selected($filters['actor_type'] === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative col-span-2 sm:col-span-2 lg:w-[206px]">
                <button type="button" id="rangeBtn" aria-haspopup="listbox" aria-expanded="false"
                        class="flex h-8 w-full items-center gap-1.5 rounded-lg bg-chip-2 px-3 text-left text-[11px] font-semibold text-ink transition hover:bg-[#efdfdc]">
                    <x-admin.icon name="calendar" :size="13" class="text-muted" />
                    <span class="shrink-0 font-medium text-muted">Date Range</span>
                    <span class="text-muted-2">&middot;</span>
                    <span id="rangeLabel" class="min-w-0 flex-1 truncate">{{ $rangeLabels[$filters['range']] ?? 'Past 30 Days' }}</span>
                    <x-admin.icon name="chevron-down" :size="11" class="text-muted" />
                </button>
                <ul id="rangeMenu" role="listbox" aria-label="Date range" hidden
                    class="absolute right-0 top-full z-30 mt-1.5 w-[230px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.18)] ring-1 ring-line/70">
                    @foreach ($rangeLabels as $key => $label)
                        @php $rangeActive = $filters['range'] === $key; @endphp
                        <li role="option" aria-selected="{{ $rangeActive ? 'true' : 'false' }}">
                            <a href="{{ route('admin.audit', array_merge($exportFilters, ['range' => $key])) }}"
                               class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-medium transition hover:bg-chip {{ $rangeActive ? 'bg-chip text-wine-dark' : 'text-ink' }}">
                                {{ $label }}
                                @if ($rangeActive)
                                    <x-admin.icon name="check" :size="12" class="text-wine" />
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            <a id="fReset" href="{{ route('admin.audit') }}" aria-label="Reset filters" title="Reset filters"
               class="inline-flex size-8 items-center justify-center justify-self-start rounded-lg bg-chip-2 text-[#4a3a3f] transition hover:bg-[#efdfdc] hover:text-wine active:rotate-180 sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="14" />
            </a>
        </div>
    </form>

    {{-- ============ Audit records table ============ --}}
    <section class="mt-4 overflow-hidden rounded-2xl bg-bg-soft shadow-[0_1px_3px_rgba(92,19,46,.05)]" aria-label="Audit log entries">
        <div class="overflow-x-auto">
            <div class="xl:min-w-[1080px]">

                {{-- column headings (desktop only) --}}
                <div class="hidden px-4 pb-3 pt-4 text-[9px] font-bold uppercase tracking-[.1em] text-[#6c5f63] xl:grid xl:grid-cols-[24px_minmax(0,1.5fr)_minmax(0,1.15fr)_minmax(0,1.36fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_124px] xl:items-center xl:gap-x-4">
                    <span class="text-center">#</span>
                    <span>Event ID &amp; Date</span>
                    <span>Performed By</span>
                    <span>Activity Category</span>
                    <span>Action Performed</span>
                    <span>Affected Record</span>
                    <span class="leading-snug">Record Verification Code</span>
                    <span class="text-right">Integrity Status</span>
                </div>

                <div id="auditRows" class="divide-y divide-line/70 bg-white">
                    @forelse ($logs as $log)
                        @php
                            $domainLabel = $domains[$log->domain] ?? \Illuminate\Support\Str::headline((string) $log->domain);
                            $domainStyle = $domainMeta[$log->domain] ?? ['icon' => 'hash', 'class' => 'bg-chip text-wine-dark'];
                            $severityLabel = $severities[$log->severity] ?? \Illuminate\Support\Str::headline((string) $log->severity);
                            $isCritical = $log->severity === 'critical';

                            $occurred = $log->occurred_at?->copy()->setTimezone('Asia/Colombo');
                            $occurredText = $occurred
                                ? $occurred->format('M j, Y').' '."\u{2022}".' '.$occurred->format('H:i:s').' UTC+05:30'
                                : 'Time not recorded';

                            $actorLine = trim(implode(' '."\u{2022}".' ', array_filter([
                                $log->actor_role,
                                $log->actor_ref ? 'ID: '.$log->actor_ref : null,
                            ]))) ?: ($actorTypes[$log->actor_type] ?? 'Unknown actor');

                            $subject = $log->subject_label ?: $log->subject_id ?: null;
                            $detail = $log->description ?: $log->summary;
                            $metaJson = $log->metadata === null
                                ? null
                                : json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

                            $hash = (string) $log->hash;
                            $hashShort = $hash !== ''
                                ? 'sha256:'.substr($hash, 0, 4).'...'.substr($hash, -4)
                                : 'not recorded';

                            $recordedAt = $log->created_at?->copy()->setTimezone('Asia/Colombo');
                        @endphp

                        <article data-row="{{ $log->id }}" class="grid grid-cols-[24px_minmax(0,1fr)] gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8] xl:grid-cols-[24px_minmax(0,1.5fr)_minmax(0,1.15fr)_minmax(0,1.36fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_124px] xl:items-center xl:gap-x-4 xl:gap-y-0">
                            {{-- chevron --}}
                            <button type="button" data-expand aria-expanded="false" aria-label="Show details for {{ $log->event_id }}"
                                    class="inline-flex size-6 items-center justify-center rounded-md text-muted transition hover:bg-chip hover:text-wine [&[aria-expanded=true]>svg]:rotate-180">
                                <x-admin.icon name="chevron-down" :size="13" class="transition-transform" />
                            </button>

                            {{-- event id + timestamp --}}
                            <div class="min-w-0">
                                <p class="truncate font-mono text-[9.5px] font-bold {{ $isCritical ? 'text-[#c43d4b]' : 'text-wine-dark' }}" title="{{ $log->event_id }}">{{ $log->event_id }}</p>
                                <p class="mt-0.5 text-[9.5px] font-medium leading-snug text-muted">{{ $occurredText }}</p>
                            </div>

                            {{-- inner cells --}}
                            <div class="col-span-2 grid gap-x-4 gap-y-3.5 border-t border-line/60 pt-3.5 sm:grid-cols-2 xl:contents">
                                <div class="min-w-0">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Performed By</p>
                                    <div class="flex items-center gap-2">
                                        @if ($log->actor_type === 'system')
                                            <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-[#dfeee6] text-[#2f7a4b]"><x-admin.icon name="server" :size="12" /></span>
                                        @else
                                            <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-chip text-[8.5px] font-extrabold text-wine-dark">{{ $initials($log->actor_name) }}</span>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="text-[10.5px] font-semibold leading-tight text-ink">{{ $log->actor_name ?: 'Unknown actor' }}</p>
                                            <p class="mt-0.5 text-[9px] leading-snug text-muted">{{ $actorLine }}</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="min-w-0">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Activity Category</p>
                                    <span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-1.5 py-[3px] text-[9px] font-bold tracking-tight {{ $domainStyle['class'] }}">
                                        <x-admin.icon :name="$domainStyle['icon']" :size="11" />
                                        <span class="truncate">{{ $domainLabel }}</span>
                                    </span>
                                </div>

                                <div class="min-w-0">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Action Performed</p>
                                    <p class="text-[10.5px] font-semibold leading-snug {{ $isCritical ? 'text-[#c43d4b]' : 'text-ink' }}">{{ $log->title }}</p>
                                    @if ($log->summary)
                                        <p class="mt-0.5 line-clamp-3 text-[9.5px] leading-snug text-muted">{{ $log->summary }}</p>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Affected Record</p>
                                    <p class="text-[10.5px] font-medium leading-snug text-ink">{{ $subject ?? 'Not linked to a record' }}</p>
                                    @if ($log->context)
                                        <p class="mt-0.5 text-[9px] font-semibold leading-snug text-muted">{{ $log->context }}</p>
                                    @endif
                                </div>

                                <div class="min-w-0">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Record Verification Code</p>
                                    <span class="inline-flex max-w-full items-center gap-2 rounded-md bg-chip-2 px-3 py-1.5 font-mono text-[9px] text-muted" title="{{ $hash !== '' ? $hash : 'Hash not recorded' }}">
                                        <x-admin.icon name="hash" :size="10" class="text-muted-2" />
                                        <span class="truncate">{{ $hashShort }}</span>
                                    </span>
                                </div>

                                <div class="min-w-0 xl:justify-self-end">
                                    <p class="mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden">Integrity Status</p>
                                    <span data-integrity="{{ $log->id }}"
                                          class="inline-flex items-center gap-1.5 rounded-full bg-chip-2 px-3 py-1 text-[9.5px] font-bold text-muted">
                                        <x-admin.icon name="circle-check" :size="12" />
                                        <span data-integrity-label>Recorded</span>
                                    </span>
                                </div>
                            </div>

                            {{-- expandable detail panel --}}
                            <div data-detail hidden class="col-span-full mt-3 rounded-xl bg-bg-soft p-3.5 xl:ml-10">
                                @if ($detail)
                                    <p class="text-[10.5px] leading-relaxed text-ink">{{ $detail }}</p>
                                @endif
                                <dl class="mt-3 grid gap-x-6 gap-y-2.5 text-[9.5px] sm:grid-cols-2 lg:grid-cols-5">
                                    <div>
                                        <dt class="font-semibold text-muted-2">Severity</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $severityLabel }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-muted-2">Action</dt>
                                        <dd class="mt-0.5 break-all font-mono text-[9px] text-ink">{{ $log->action }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-muted-2">Event ID</dt>
                                        <dd class="mt-0.5 break-all font-mono text-[9px] text-ink">{{ $log->event_id }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-muted-2">IP Address</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $log->ip_address ?: 'Not recorded' }}</dd>
                                    </div>
                                    <div>
                                        <dt class="font-semibold text-muted-2">Recorded At</dt>
                                        <dd class="mt-0.5 font-medium text-ink">{{ $recordedAt ? $recordedAt->format('M j, Y H:i:s').' UTC+05:30' : 'Not recorded' }}</dd>
                                    </div>
                                    <div class="sm:col-span-2">
                                        <dt class="font-semibold text-muted-2">Affected Record</dt>
                                        <dd class="mt-0.5 font-medium text-ink">
                                            {{ $subject ?? 'Not linked to a record' }}
                                            @if ($log->subject_type)
                                                <span class="text-muted-2">({{ $log->subject_type }})</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-5">
                                        <dt class="font-semibold text-muted-2">Record Hash (SHA-256)</dt>
                                        <dd class="mt-0.5 break-all font-mono text-[9px] text-ink">{{ $hash !== '' ? $hash : 'Not recorded' }}</dd>
                                    </div>
                                    <div class="sm:col-span-2 lg:col-span-5">
                                        <dt class="font-semibold text-muted-2">Previous Record Hash</dt>
                                        <dd class="mt-0.5 break-all font-mono text-[9px] text-muted">{{ $log->previous_hash ?: 'Genesis record - no previous hash' }}</dd>
                                    </div>
                                    @if ($metaJson)
                                        <div class="sm:col-span-2 lg:col-span-5">
                                            <dt class="font-semibold text-muted-2">Metadata</dt>
                                            <dd class="mt-0.5"><pre class="overflow-x-auto rounded-lg bg-white p-2 font-mono text-[9px] text-ink">{{ $metaJson }}</pre></dd>
                                        </div>
                                    @endif
                                </dl>
                            </div>
                        </article>
                    @empty
                        <div id="auditEmpty" class="bg-white px-4 py-14 text-center">
                            <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="search" :size="18" /></span>
                            <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">No audit records found</h3>
                            <p class="mt-1 text-[12px] text-muted">Try a different search, widen the date range or reset the filters.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        {{-- footer: counts + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-mono text-[9px] text-muted">
                @if ($logs->total() === 0)
                    <span id="showingText" class="font-semibold">Showing 0 of 0 audit records</span>
                @else
                    <span id="showingText" class="font-semibold">Showing {{ $number($logs->firstItem()) }} &ndash; {{ $number($logs->lastItem()) }} of {{ $number($logs->total()) }} audit records</span>
                @endif
            </p>

            @if ($logs->total() > 0)
                @php
                    $currentPage = $logs->currentPage();
                    $lastPage = $logs->lastPage();
                    $pageButton = 'inline-flex h-[22px] min-w-[22px] items-center justify-center rounded-md px-2 text-[9.5px] font-semibold transition ';
                    $plainButton = $pageButton.'bg-white text-ink shadow-sm hover:bg-chip';
                    $activeButton = $pageButton.'bg-wine-dark text-white shadow-md shadow-wine/25';
                    $disabledButton = $pageButton.'cursor-not-allowed bg-white/60 text-muted-2/60';

                    $sequence = [];

                    if ($lastPage <= 7) {
                        $sequence = range(1, $lastPage);
                    } elseif ($currentPage <= 3) {
                        $sequence = [1, 2, 3, '...', $lastPage];
                    } elseif ($currentPage >= $lastPage - 2) {
                        $sequence = [1, '...', $lastPage - 2, $lastPage - 1, $lastPage];
                    } else {
                        $sequence = [1, '...', $currentPage - 1, $currentPage, $currentPage + 1, '...', $lastPage];
                    }
                @endphp

                <nav id="auditPager" class="flex flex-wrap items-center gap-1.5" aria-label="Pagination">
                    @if ($logs->onFirstPage())
                        <span class="{{ $disabledButton }}" aria-disabled="true">Previous</span>
                    @else
                        <a href="{{ $logs->previousPageUrl() }}" rel="prev" class="{{ $plainButton }}">Previous</a>
                    @endif

                    @foreach ($sequence as $entry)
                        @if ($entry === '...')
                            <span class="px-1 text-[9.5px] text-muted-2">...</span>
                        @elseif ($entry === $currentPage)
                            <a href="{{ $logs->url($entry) }}" aria-current="page" class="{{ $activeButton }}">{{ $number($entry) }}</a>
                        @else
                            <a href="{{ $logs->url($entry) }}" class="{{ $plainButton }}">{{ $number($entry) }}</a>
                        @endif
                    @endforeach

                    @if ($logs->hasMorePages())
                        <a href="{{ $logs->nextPageUrl() }}" rel="next" class="{{ $plainButton }}">Next</a>
                    @else
                        <span class="{{ $disabledButton }}" aria-disabled="true">Next</span>
                    @endif
                </nav>
            @else
                <nav id="auditPager" class="flex flex-wrap items-center gap-1.5" aria-label="Pagination"></nav>
            @endif
        </div>
    </section>

    {{-- ============ Audit security + quick audit filters ============ --}}
    <div class="mt-3.5 grid gap-3.5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Audit security and data protection">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-[13px] font-semibold text-wine-dark">
                    <x-admin.icon name="shield-check" :size="15" class="text-gold-ink" /> Audit Security &amp; Data Protection
                </h2>
                <span class="rounded bg-chip-2 px-2 py-[3px] font-mono text-[8.5px] font-bold text-muted">Protocol: {{ $chainVersion }}</span>
            </div>
            <p class="mt-2.5 text-[10.5px] leading-[1.7] text-muted">Audit records are append-only and hash-chained, so any later change to a stored record can be detected during verification.</p>

            <div class="mt-3 grid gap-2.5 sm:grid-cols-3">
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="file-lock" :size="12" class="text-[#3b7a52]" /> Secure Audit Storage</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">Records are written once through the audit service; updates and deletions are rejected.</p>
                </div>
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="landmark" :size="12" class="text-gold-ink" /> Regulatory Compliance</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">Each event keeps the actor, IP address, timestamp and context needed for later review.</p>
                </div>
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="key" :size="12" class="text-wine-dark" /> Hash-Chain Integrity</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">Every record stores a SHA-256 hash of its contents plus the previous record's hash.</p>
                </div>
            </div>
        </section>

        <section class="flex flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Quick audit filters">
            <p class="text-[9px] font-bold uppercase tracking-[.1em] text-gold-ink">Incident Response Presets</p>
            <h2 class="mt-1.5 text-[14.5px] font-semibold leading-tight text-ink">Quick Audit Filters</h2>
            <p class="mt-1 text-[10.5px] text-muted">Quickly find important security and administrative activities.</p>

            <div class="mt-3 flex flex-wrap gap-2" id="presetList">
                @foreach ($presets as $preset)
                    @php
                        $presetActive = $filters['q'] === $preset['params']['q']
                            && $filters['domain'] === ($preset['params']['domain'] ?? null)
                            && $filters['severity'] === null
                            && $filters['actor_type'] === null
                            && $filters['range'] === ($preset['params']['range'] ?? '30d');
                    @endphp
                    <a href="{{ $presetActive ? route('admin.audit') : route('admin.audit', $preset['params']) }}"
                       data-preset="{{ $preset['key'] }}" aria-pressed="{{ $presetActive ? 'true' : 'false' }}"
                       title="{{ $presetActive ? 'Clear this preset filter' : 'Apply this preset filter' }}"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-chip-2 px-2.5 py-[7px] text-[10px] font-semibold text-ink transition hover:-translate-y-0.5 hover:bg-[#efdfdc] aria-pressed:bg-wine-dark aria-pressed:text-white aria-pressed:shadow-md aria-pressed:shadow-wine/20">
                        <x-admin.icon :name="$preset['icon']" :size="12" class="{{ $preset['tone'] }}" /> {{ $preset['label'] }}
                    </a>
                @endforeach
            </div>

            <div class="mt-auto flex items-center justify-between gap-3 border-t border-line/70 pt-3 text-[9px]">
                <span class="font-semibold text-muted">Ledger Storage:</span>
                <span class="font-mono font-bold text-[#3b7a52]">APPEND-ONLY</span>
            </div>
        </section>
    </div>
</div>

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var $ = function (s) { return document.querySelector(s); };

    /* ======================================================================
       Toast
       ====================================================================== */
    var toastEl = $('#toast');
    var toastTimer;

    function toast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.classList.add('opacity-0', 'translate-y-3');
        }, 2800);
    }

    /* ======================================================================
       Filters: the form is a real GET request to admin.audit
       ====================================================================== */
    var filterForm = $('#auditFilterForm');
    var searchInput = $('#auditSearch');
    var searchTimer;

    function submitFilters() {
        if (!filterForm) return;
        if (typeof filterForm.requestSubmit === 'function') {
            filterForm.requestSubmit();
        } else {
            filterForm.submit();
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(submitFilters, 300);
        });
    }

    ['fSeverity', 'fDomain', 'fActor'].forEach(function (id) {
        var select = document.getElementById(id);
        if (select) select.addEventListener('change', submitFilters);
    });

    /* ======================================================================
       Range and export menus
       ====================================================================== */
    var rangeBtn = $('#rangeBtn'), rangeMenu = $('#rangeMenu');
    var exportBtn = $('#exportBtn'), exportMenu = $('#exportMenu');

    function setMenu(button, menu, open) {
        if (!button || !menu) return;
        menu.hidden = !open;
        button.setAttribute('aria-expanded', String(open));
    }

    function closeMenus() {
        setMenu(rangeBtn, rangeMenu, false);
        setMenu(exportBtn, exportMenu, false);
    }

    if (rangeBtn && rangeMenu) {
        rangeBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            var open = rangeMenu.hidden;
            closeMenus();
            setMenu(rangeBtn, rangeMenu, open);
        });
    }

    if (exportBtn && exportMenu) {
        exportBtn.addEventListener('click', function (event) {
            event.stopPropagation();
            var open = exportMenu.hidden;
            closeMenus();
            setMenu(exportBtn, exportMenu, open);
        });
        // The CSV item is a normal link; close the menu after it is used.
        exportMenu.addEventListener('click', function () {
            setMenu(exportBtn, exportMenu, false);
        });
    }

    document.addEventListener('click', function (event) {
        if (rangeBtn && rangeMenu && !rangeBtn.contains(event.target) && !rangeMenu.contains(event.target)) {
            setMenu(rangeBtn, rangeMenu, false);
        }
        if (exportBtn && exportMenu && !exportBtn.contains(event.target) && !exportMenu.contains(event.target)) {
            setMenu(exportBtn, exportMenu, false);
        }
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') closeMenus();
    });

    /* ======================================================================
       Expand / collapse record details
       ====================================================================== */
    var rows = $('#auditRows');

    if (rows) {
        rows.addEventListener('click', function (event) {
            var button = event.target.closest('[data-expand]');
            if (!button) return;

            var open = button.getAttribute('aria-expanded') !== 'true';
            button.setAttribute('aria-expanded', String(open));

            var row = button.closest('[data-row]');
            var panel = row ? row.querySelector('[data-detail]') : null;
            if (panel) panel.hidden = !open;
        });
    }

    /* ======================================================================
       Hash-chain verification (real endpoint, no page-load work)
       ====================================================================== */
    var verifyUrl = @json(route('admin.audit.verify'));
    var verifyBtn = $('#verifyBtn');
    var verifyLabel = $('#verifyLabel');
    var stateBadge = $('#verifyStateBadge');
    var stateText = $('#verifyStateText');
    var stateDot = $('#verifyStateDot');
    var issuesEl = $('#verifyIssues');
    var checkedAtEl = $('#verifyCheckedAt');
    var detailEl = $('#verifyDetail');

    var badgeBase = 'inline-flex items-center gap-1 rounded-full px-2 py-[2px] text-[8.5px] font-bold ';
    var dotBase = 'inline-block size-[5px] rounded-full ';
    var rowBadgeBase = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[9.5px] font-bold ';

    function setVerifyState(tone, text, issues, detail) {
        if (stateText) stateText.textContent = text;

        var badgeTone = 'bg-chip-2 text-muted';
        var dotTone = 'bg-muted-2';

        if (tone === 'ok') {
            badgeTone = 'bg-[#e4efe6] text-[#3b7a52]';
            dotTone = 'bg-[#3b7a52]';
        } else if (tone === 'bad') {
            badgeTone = 'bg-[#fde3e3] text-[#b3262f]';
            dotTone = 'bg-[#b3262f]';
        } else if (tone === 'warn') {
            badgeTone = 'bg-[#fdebc9] text-[#7a5a14]';
            dotTone = 'bg-[#b0701a]';
        }

        if (stateBadge) stateBadge.className = badgeBase + badgeTone;
        if (stateDot) stateDot.className = dotBase + dotTone;
        if (issuesEl && issues !== undefined) issuesEl.textContent = issues;
        if (detailEl && detail !== undefined) detailEl.textContent = detail;
    }

    function formatVerifiedAt(value) {
        var date = value ? new Date(value) : null;
        if (!date || isNaN(date.getTime())) return '\u2014';

        return date.toLocaleString('en-GB', {
            timeZone: 'Asia/Colombo',
            day: '2-digit',
            month: 'short',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
        });
    }

    function markRows(valid, brokenId) {
        document.querySelectorAll('[data-integrity]').forEach(function (badge) {
            var rowId = parseInt(badge.getAttribute('data-integrity'), 10);
            var label = badge.querySelector('[data-integrity-label]');

            if (valid) {
                badge.className = rowBadgeBase + 'bg-[#e4efe6] text-[#3b7a52]';
                if (label) label.textContent = 'Verified';
            } else if (brokenId && rowId === brokenId) {
                badge.className = rowBadgeBase + 'bg-[#fde3e3] text-[#b3262f]';
                if (label) label.textContent = 'Chain issue';
            } else {
                badge.className = rowBadgeBase + 'bg-chip-2 text-muted';
                if (label) label.textContent = 'Recorded';
            }
        });
    }

    if (verifyBtn && verifyLabel) {
        verifyBtn.addEventListener('click', function () {
            if (verifyBtn.disabled) return;

            verifyBtn.disabled = true;
            verifyLabel.textContent = 'Verifying records\u2026';

            fetch(verifyUrl, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            })
                .then(function (response) {
                    if (!response.ok) throw new Error('verification_unavailable');
                    return response.json();
                })
                .then(function (data) {
                    if (!data || typeof data !== 'object' || typeof data.valid !== 'boolean') {
                        throw new Error('malformed_response');
                    }

                    var checked = data.checked;

                    if (typeof checked !== 'number' || !isFinite(checked) || checked < 0 || Math.floor(checked) !== checked) {
                        throw new Error('malformed_response');
                    }

                    if (data.valid === false) {
                        var brokenId = parseInt(data.first_broken_id, 10);
                        var reason = typeof data.reason === 'string' ? data.reason.trim() : '';

                        if (!data.first_broken_id || isNaN(brokenId) || brokenId <= 0 || reason === '') {
                            throw new Error('malformed_response');
                        }

                        setVerifyState(
                            'bad',
                            'Verification failed',
                            '\u2265 1',
                            'Verification failed at record #' + brokenId + ' (' + reason + '). ' +
                            'This is the first issue detected; ' + checked +
                            (checked === 1 ? ' record was' : ' records were') +
                            ' examined before verification stopped, so the total number of issues is unknown.'
                        );
                        markRows(false, brokenId);
                        toast(typeof data.message === 'string' && data.message !== ''
                            ? data.message
                            : 'Audit hash chain verification failed.');
                    } else if (checked === 0) {
                        setVerifyState(
                            'warn',
                            'No records to verify',
                            '0',
                            '0 records checked \u2014 no audit records are stored yet, so nothing was verified.'
                        );
                        markRows(false, null);
                        toast('No audit records are stored yet \u2014 there is nothing to verify.');
                    } else {
                        setVerifyState(
                            'ok',
                            'Hash chain verified',
                            '0',
                            'Hash chain verified \u2014 ' + checked + (checked === 1 ? ' record' : ' records') + ' checked, 0 issues.'
                        );
                        markRows(true, null);
                        toast(typeof data.message === 'string' && data.message !== ''
                            ? data.message
                            : 'Audit hash chain verified.');
                    }

                    if (checkedAtEl) checkedAtEl.textContent = formatVerifiedAt(data.verified_at);
                })
                .catch(function () {
                    // Never surface exception details or claim success; an
                    // unsuccessful attempt must not leave stale "Verified" rows.
                    setVerifyState(
                        'warn',
                        'Verification unavailable',
                        '\u2014',
                        'Verification unavailable \u2014 nothing was verified for this attempt.'
                    );
                    markRows(false, null);
                    if (checkedAtEl) checkedAtEl.textContent = '\u2014';
                    toast('Audit integrity could not be verified right now. Please try again.');
                })
                .finally(function () {
                    verifyBtn.disabled = false;
                    verifyLabel.textContent = 'Verify Audit Integrity';
                });
        });
    }

    /* ======================================================================
       Placeholder breadcrumb link
       ====================================================================== */
    document.querySelectorAll('[data-toast]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            toast(link.dataset.toast);
        });
    });
})();
</script>
@endpush
