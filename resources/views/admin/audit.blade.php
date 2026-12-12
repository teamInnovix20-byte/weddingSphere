@extends('layouts.admin')

@section('title', 'System Activity & Audit Logs - WeddingSphere Admin')

@section('content')

{{-- ============================================================
     FRONTEND-ONLY PAGE: every record on this page is hard-coded /
     generated in the browser from sample templates (see the script
     at the bottom). No controller, model, API or database is used.
     ============================================================ --}}
@php
    $domains = [
        'esc' => 'Payments & Finance',
        'int' => 'Compliance',
        'sec' => 'Security & Login',
        'ven' => 'Vendor Management',
        'usr' => 'User Management',
        'cfg' => 'Platform Settings',
    ];
    $severities = ['critical' => 'Critical', 'high' => 'High', 'medium' => 'Medium', 'info' => 'Informational'];
    $actorTypes = ['human' => 'Human Administrators', 'system' => 'Automated Services'];

    // icons that the JS row renderer clones (one real <svg> each, taken from the shared admin icon set)
    $bankIcons = ['circle-check', 'hash', 'banknote', 'gavel', 'shield', 'badge-check', 'users', 'settings', 'landmark', 'lock', 'chevron-down', 'shield-alert', 'check'];

    $presets = [
        ['mfa',      'Failed Login Attempts (24h)',      'shield-alert', 'text-[#c43d4b]'],
        ['escrow',   'Manual Payment Releases',          'dollar',       'text-[#b0701a]'],
        ['privilege','Administrator Permission Changes','shield-user', 'text-wine-dark'],
        ['deletion', 'Data Deletion Activities',     'file-x',       'text-muted'],
    ];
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
                    <button type="button" role="menuitem" data-export="csv" class="flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-chip">
                        <x-admin.icon name="download" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">CSV &mdash; current filtered view</strong><span class="block text-[9.5px] text-muted">Downloads up to 500 records (real file)</span></span>
                    </button>
                    <button type="button" role="menuitem" data-export="pdf" class="flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-chip">
                        <x-admin.icon name="file-lock" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">Certified PDF &mdash; signed</strong><span class="block text-[9.5px] text-muted">Digitally signed statutory report</span></span>
                    </button>
                    <button type="button" role="menuitem" data-export="json" class="flex w-full items-start gap-2.5 rounded-lg px-2.5 py-2 text-left transition hover:bg-chip">
                        <x-admin.icon name="hash" :size="13" class="mt-0.5 text-wine" />
                        <span><strong class="block text-[11px] font-semibold text-ink">JSON &mdash; with integrity proofs</strong><span class="block text-[9.5px] text-muted">For external auditors &amp; regulators</span></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- ============ Audit system status card ============ --}}
    <section class="mt-3.5 flex flex-col gap-4 rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:items-center lg:justify-between" aria-label="Audit system status">
        <div class="flex min-w-0 items-center gap-4">
            <span class="inline-flex size-[38px] shrink-0 items-center justify-center rounded-xl bg-[#eee5e5] text-wine-dark"><x-admin.icon name="shield-user" :size="18" /></span>
            <div class="min-w-0">
                <p class="text-[8px] font-bold uppercase tracking-[.1em] text-gold-ink">Audit System Status</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1">
                    <h2 class="text-[13.5px] font-semibold leading-tight text-wine-dark">Audit System Operational</h2>
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#e4efe6] px-2 py-[2px] text-[8.5px] font-bold text-[#3b7a52]"><i class="inline-block size-[5px] rounded-full bg-[#3b7a52]"></i> Record Integrity 100% Validated</span>
                </div>
                <p class="mt-1.5">
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#fedb9b] px-2 py-[2px] text-[8.5px] font-bold text-[#8a5a10]"><x-admin.icon name="at-sign" :size="9" /> CBSL External Auditor Access (Read-Only)</span>
                </p>
                <p class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[9px] text-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="font-mono text-[8.5px]">Audit Verification Reference:</span>
                        <button type="button" id="copyRoot" title="Click to copy" class="rounded bg-chip-2 px-2 py-[2px] font-mono text-[8.5px] font-bold text-wine-dark transition hover:bg-[#efdfdc]">0x8f2a40e189d2c09d33b47aa871df</button>
                    </span>
                    <span class="inline-flex items-center gap-2"><i class="inline-block size-[3px] rounded-full bg-muted-2"></i><span>Total Audit Records: 48,290</span></span>
                    <span class="inline-flex items-center gap-2"><i class="inline-block size-[3px] rounded-full bg-muted-2"></i><span>No Verification Issues</span></span>
                </p>
                <p class="mt-1 text-[9px] font-medium text-gold-ink">Backup Synchronization Location: Sri Lanka Telecom Cloud IDC (Welisara)</p>
            </div>
        </div>

        <dl class="grid shrink-0 grid-cols-3 divide-x divide-[#ecd9d5] rounded-xl bg-bg-soft py-2.5 lg:w-[384px]">
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Last Updated</dt>
                <dd id="sealAge" class="mt-1 text-[14px] font-bold leading-none text-ink">32s ago</dd>
            </div>
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Synchronization Status</dt>
                <dd class="mt-1 flex items-center gap-1 text-[14px] font-bold leading-none text-[#3b7a52]"><x-admin.icon name="cloud-check" :size="14" /> 99.998%</dd>
            </div>
            <div class="px-3">
                <dt class="text-[9px] font-semibold text-muted">Verification Issues</dt>
                <dd class="mt-1 text-[14px] font-bold leading-none text-ink">0</dd>
            </div>
        </dl>
    </section>

    {{-- ============ Search + filters ============ --}}
    <div class="mt-3.5 flex flex-col gap-1.5 rounded-xl bg-white p-1.5 shadow-[0_1px_3px_rgba(92,19,46,.06)] lg:flex-row lg:flex-wrap lg:items-center" role="search">
        <label class="flex h-8 min-w-0 flex-1 items-center gap-2.5 rounded-lg bg-chip-2 px-3 transition focus-within:bg-white focus-within:ring-[3px] focus-within:ring-wine/10 lg:min-w-[200px]">
            <x-admin.icon name="search" :size="14" class="text-muted" />
            <input id="auditSearch" type="search" autocomplete="off" placeholder="Search audit logs by administrator, activity, IP address, or record..."
                   class="min-w-0 flex-1 border-0 bg-transparent text-[11px] text-ink outline-none placeholder:text-muted-2">
        </label>

        <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:flex lg:max-w-full lg:shrink-0 lg:flex-wrap lg:items-center">
            <div class="relative lg:w-[152px]">
                <select id="fSeverity" aria-label="Severity" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Severity Levels</option>
                    @foreach ($severities as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            <div class="relative lg:w-[172px]">
                <select id="fDomain" aria-label="Activity Category" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Activity Categories</option>
                    @foreach ($domains as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>
            {{-- Actor select fills the wider slot that the design already reserves before the date range --}}
            <div class="relative col-span-2 sm:col-span-1 lg:w-[268px]">
                <select id="fActor" aria-label="Administrator or system service" class="h-8 w-full appearance-none rounded-lg bg-chip-2 pl-3 pr-8 text-[11px] font-medium text-ink outline-none transition hover:bg-[#efdfdc] focus:ring-[3px] focus:ring-wine/15">
                    <option value="">All Administrators &amp; Automated Services</option>
                    @foreach ($actorTypes as $k => $v) <option value="{{ $k }}">{{ $v }}</option> @endforeach
                </select>
                <x-admin.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <div class="relative col-span-2 sm:col-span-2 lg:w-[206px]">
                <button type="button" id="rangeBtn" aria-haspopup="listbox" aria-expanded="false"
                        class="flex h-8 w-full items-center gap-1.5 rounded-lg bg-chip-2 px-3 text-left text-[11px] font-semibold text-ink transition hover:bg-[#efdfdc]">
                    <x-admin.icon name="calendar" :size="13" class="text-muted" />
                    <span class="shrink-0 font-medium text-muted">Date Range</span>
                    <span class="text-muted-2">&middot;</span>
                    <span id="rangeLabel" class="min-w-0 flex-1 truncate">Past 7 Days</span>
                    <x-admin.icon name="chevron-down" :size="11" class="text-muted" />
                </button>
                <ul id="rangeMenu" role="listbox" hidden
                    class="absolute right-0 top-full z-30 mt-1.5 w-[230px] rounded-xl bg-white p-1.5 shadow-[0_14px_34px_rgba(92,19,46,.18)] ring-1 ring-line/70"></ul>
            </div>

            <button type="button" id="fReset" aria-label="Reset filters" title="Reset filters"
                    class="inline-flex size-8 items-center justify-center justify-self-start rounded-lg bg-chip-2 text-[#4a3a3f] transition hover:bg-[#efdfdc] hover:text-wine active:rotate-180 sm:justify-self-auto">
                <x-admin.icon name="rotate" :size="14" />
            </button>
        </div>
    </div>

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

                {{-- rows are rendered by the script below --}}
                <div id="auditRows" class="divide-y divide-line/70 bg-white"></div>

                <div id="auditEmpty" hidden class="bg-white px-4 py-14 text-center">
                    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="search" :size="18" /></span>
                    <h3 class="mt-3 font-serif text-[18px] font-semibold text-wine-dark">No audit records found</h3>
                    <p class="mt-1 text-[12px] text-muted">Try a different search, widen the date range or reset the filters.</p>
                </div>
            </div>
        </div>

        {{-- footer: counts + pagination --}}
        <div class="flex flex-col gap-3 px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <p class="flex flex-wrap items-center gap-x-2 gap-y-1 font-mono text-[9px] text-muted">
                <span id="showingText" class="font-semibold">Showing 1 &ndash; 5 of 48,290 audit records</span>
                <i class="inline-block size-[3px] rounded-full bg-muted-2"></i>
                <span>Audit Storage Details: 1,482 Blocks (256KB/block)</span>
            </p>
            <nav id="auditPager" class="flex flex-wrap items-center gap-1.5" aria-label="Pagination"></nav>
        </div>
    </section>

    {{-- ============ Audit security + quick audit filters ============ --}}
    <div class="mt-3.5 grid gap-3.5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">

        <section class="rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Audit security and data protection">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="flex items-center gap-2 text-[13px] font-semibold text-wine-dark">
                    <x-admin.icon name="shield-check" :size="15" class="text-gold-ink" /> Audit Security &amp; Data Protection
                </h2>
                <span class="rounded bg-chip-2 px-2 py-[3px] font-mono text-[8.5px] font-bold text-muted">Protocol: WS-LEDGER-V4</span>
            </div>
            <p class="mt-2.5 text-[10.5px] leading-[1.7] text-muted">Audit records are securely stored and protected against unauthorized changes. These safeguards help maintain the accuracy and reliability of platform activity records.</p>

            <div class="mt-3 grid gap-2.5 sm:grid-cols-3">
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="file-lock" :size="12" class="text-[#3b7a52]" /> Secure Audit Storage</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">A protected backup of audit records is maintained to help prevent unauthorized changes or deletion.</p>
                </div>
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="landmark" :size="12" class="text-gold-ink" /> Regulatory Compliance</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">Supports applicable financial and regulatory record-keeping requirements.</p>
                </div>
                <div class="rounded-lg bg-bg-soft p-3">
                    <h3 class="flex items-center gap-1.5 text-[10px] font-bold text-ink"><x-admin.icon name="key" :size="12" class="text-wine-dark" /> Secure Encryption</h3>
                    <p class="mt-1.5 text-[9.5px] leading-relaxed text-muted">Encryption keys are securely maintained to help protect sensitive audit information.</p>
                </div>
            </div>
        </section>

        <section class="flex flex-col rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]" aria-label="Quick audit filters">
            <p class="text-[9px] font-bold uppercase tracking-[.1em] text-gold-ink">Incident Response Presets</p>
            <h2 class="mt-1.5 text-[14.5px] font-semibold leading-tight text-ink">Quick Audit Filters</h2>
            <p class="mt-1 text-[10.5px] text-muted">Quickly find important security and administrative activities.</p>

            <div class="mt-3 flex flex-wrap gap-2" id="presetList">
                @foreach ($presets as [$key, $label, $icon, $tone])
                    <button type="button" data-preset="{{ $key }}" aria-pressed="false"
                            class="inline-flex items-center gap-1.5 rounded-lg bg-chip-2 px-2.5 py-[7px] text-[10px] font-semibold text-ink transition hover:-translate-y-0.5 hover:bg-[#efdfdc] aria-pressed:bg-wine-dark aria-pressed:text-white aria-pressed:shadow-md aria-pressed:shadow-wine/20">
                        <x-admin.icon :name="$icon" :size="12" class="{{ $tone }}" /> {{ $label }}
                    </button>
                @endforeach
            </div>

            <div class="mt-auto flex items-center justify-between gap-3 border-t border-line/70 pt-3 text-[9px]">
                <span class="font-semibold text-muted">External Auditor Access:</span>
                <span class="font-mono font-bold text-[#3b7a52]">ACTIVE (Read-Only)</span>
            </div>
        </section>
    </div>
</div>

{{-- icon bank: real <svg> elements the script clones when it draws table rows --}}
<div id="iconBank" hidden aria-hidden="true">
    @foreach ($bankIcons as $ic)
        <x-admin.icon :name="$ic" :size="12" data-ico="{{ $ic }}" />
    @endforeach
</div>

<div id="toast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[60] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>
@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    /* ======================================================================
       SAMPLE DATA (frontend only)
       The ledger "contains" 48,290 entries inside a 7-day window. The first
       five are the ones in the design; the rest are generated from sample
       templates with a fixed seed, so the page always shows the same data.
       ====================================================================== */
    var TOTAL = 48290, PAGE_SIZE = 5, DAY = 86400000;
    var NOW = Date.UTC(2025, 9, 18, 10, 42, 47);          // "now" = Oct 18, 2025 10:42:47 (UTC+05:30 wall clock)
    var MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];

    var DOMAINS = {
        esc: { label: 'Payments & Finance',     icon: 'banknote',    cls: 'bg-[#fedb9b] text-[#8a5a10]' },
        int: { label: 'Compliance',             icon: 'gavel',       cls: 'bg-[#f3e7e5] text-wine-dark' },
        sec: { label: 'Security & Login',       icon: 'shield',      cls: 'bg-[#fddcdc] text-[#b3303f]' },
        ven: { label: 'Vendor Management',      icon: 'badge-check', cls: 'bg-[#f1ebe6] text-ink' },
        usr: { label: 'User Management',        icon: 'users',       cls: 'bg-[#e4efe6] text-[#3b7a52]' },
        cfg: { label: 'Platform Settings',      icon: 'settings',    cls: 'bg-chip text-wine-dark' }
    };
    var SEVERITY = { critical: 'Critical', high: 'High', medium: 'Medium', info: 'Informational' };

    var ACTORS = {
        alwis:     { n: 'Dr. Lasantha Alwis',       s: 'Administrator \u2022 ID: ADM-001',       ip: '192.241.140.2',  ini: 'LA', av: 'bg-chip text-wine-dark',          type: 'human' },
        perera:    { n: 'S. Perera',                s: 'Compliance Officer \u2022 ID: ADM-004',  ip: '192.241.140.8',  ini: 'SP', av: 'bg-[#fdd98f] text-[#6b4a10]',     type: 'human' },
        nirmani:   { n: 'Nirmani Jayawardena',      s: 'Verification Lead \u2022 ID: ADM-006',   ip: '192.241.140.12', ini: 'NJ', av: 'bg-[#f3e7e5] text-wine-dark',     type: 'human' },
        fernando:  { n: 'M. Fernando',              s: 'Finance Controller \u2022 ID: ADM-003',  ip: '192.241.140.5',  ini: 'MF', av: 'bg-[#e4efe6] text-[#2f7a4b]',     type: 'human' },
        gunaratne: { n: 'R. Gunaratne',             s: 'Security Officer \u2022 ID: ADM-009',    ip: '192.241.140.21', ini: 'RG', av: 'bg-[#fddcdc] text-[#b3303f]',     type: 'human' },
        escrow:    { n: 'Automated Payment Service',        s: 'Automated service \u2022 ID: SRV-ESCROW', node: 'Colombo-CBSL-01', icon: 'landmark', av: 'bg-[#dfeee6] text-[#2f7a4b]', type: 'system' },
        waf:       { n: 'Security Monitoring System',       s: 'Automated service \u2022 ID: WAF-02',    node: 'WAF-02',          icon: 'shield',   av: 'bg-[#fde3e3] text-[#c43d4b]', type: 'system' },
        payout:    { n: 'Automated Vendor Payout Service',  s: 'Automated service \u2022 ID: SRV-PAYOUT', node: 'Colombo-CBSL-02', icon: 'banknote', av: 'bg-[#dfeee6] text-[#2f7a4b]', type: 'system' },
        sealer:    { n: 'Audit Record Storage Service',     s: 'Automated service \u2022 ID: SRV-AUDIT',  node: 'Welisara-BACKUP-01', icon: 'lock',  av: 'bg-[#efe9e4] text-muted',     type: 'system' }
    };

    var COUPLES = ['Claire & Julian', 'Nadeesha & Kasun', 'Priya & Arjun', 'Hiruni & Sandun', 'Amaya & Dilan', 'Sarah & Michael', 'Ishara & Tharindu', 'Anjali & Rohan'];
    var VENDORS = ['Golden Moments', 'OceanBreeze Luxury Marquees', 'SkyView Ceylon', 'Araliya Nuptial Mandaps', 'Heritage Poruwa Ensemble', 'Grand Cinnamon Ballroom', 'Seranadi Bridal Studio', 'Ruhunu Royal Catering', 'Nilwala Wedding Cakes', 'Negombo Lagoon Pavilion'];
    var CATS    = ['Cinematography \u2022 Kandy Region', 'Floral & Mandap \u2022 Galle Region', 'Catering \u2022 Matara Region', 'Venues \u2022 Colombo Region', 'Bridal Couture \u2022 Kandy Region', 'Poruwa Rites \u2022 Kandy Region'];
    var CITIES  = ['Kurunegala', 'Colombo', 'Kandy', 'Galle', 'Jaffna', 'Matara', 'Negombo', 'Anuradhapura'];
    var ENDPOINTS = ['/api/v1/bookings', '/api/v1/vendors/search', '/admin/escrow/release', '/api/v1/auth/session'];

    // ---- deterministic pseudo-random helpers ----
    function rnd(i, k) {
        var x = (Math.imul(i + 1, 374761393) + Math.imul(k + 7, 668265263)) | 0;
        x = Math.imul(x ^ (x >>> 13), 1274126177);
        return ((x ^ (x >>> 16)) >>> 0) / 4294967296;
    }
    function ri(i, k, min, max) { return min + Math.floor(rnd(i, k) * (max - min + 1)); }
    function pick(arr, i, k) { return arr[Math.floor(rnd(i, k) * arr.length)]; }
    function hex(i, k, len) { var s = ''; for (var n = 0; n < len; n++) s += Math.floor(rnd(i, k + n) * 16).toString(16); return s; }
    function money(n) { return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); }
    function pad(n) { return (n < 10 ? '0' : '') + n; }
    function ip(i, k) { return ri(i, k, 41, 223) + '.' + ri(i, k + 1, 1, 254) + '.' + ri(i, k + 2, 1, 254) + '.' + ri(i, k + 3, 2, 253); }
    function fmtTs(t) {
        var d = new Date(t);
        return MONTHS[d.getUTCMonth()] + ' ' + d.getUTCDate() + ', ' + d.getUTCFullYear() + ' \u2022 ' + pad(d.getUTCHours()) + ':' + pad(d.getUTCMinutes()) + ':' + pad(d.getUTCSeconds()) + ' UTC+05:30';
    }

    // ---- the 5 entries from the design (newest first) ----
    var FIXED = [
        { ts: Date.UTC(2025, 9, 18, 10, 42, 15), actor: 'alwis', dom: 'esc', sev: 'high', type: 'human',
          title: 'Booking Payment Released Manually', sub: 'Released a booking payment of LKR 100,000.',
          detail: 'Released LKR 100,000 from the secure payment account to Golden Moments after the Milestone 1 sign-off. Two administrators approved the release.',
          t1: 'Booking #WS-BK-8921', t2: 'Claire & Julian \u2192 Golden Moments', t2c: 'text-muted', h: ['7e1f', '9b42'] },
        { ts: Date.UTC(2025, 9, 18, 9, 15, 30), actor: 'perera', dom: 'int', sev: 'medium', type: 'human',
          title: 'Flagged Review Temporarily Restricted', sub: 'Temporarily restricted the review.',
          detail: 'Review #REV-482 is hidden from public view while an alleged conflict of interest is reviewed.',
          t1: 'Review #REV-482', t2: 'OceanBreeze Luxury Marquees', t2c: 'text-muted', h: ['4a8b', '12de'] },
        { ts: Date.UTC(2025, 9, 18, 8, 30, 0), actor: 'escrow', dom: 'esc', sev: 'info', type: 'system',
          title: 'Advance Booking Payment Recorded', sub: 'Recorded the 30% advance payment.',
          detail: 'Received the 30% advance payment and held it in the secure payment account until the Milestone 1 release conditions are met.',
          t1: 'Transaction #TX-LK-90280', t2: 'LKR 420,000.00', t2c: 'font-mono text-[#7a5a14]', h: ['3c9d', 'ff01'] },
        { ts: Date.UTC(2025, 9, 18, 7, 45, 12), actor: 'waf', dom: 'sec', sev: 'critical', type: 'system',
          title: 'Repeated Failed Login Attempts \u2013 Blocked', sub: 'Account locked after repeated failed login attempts.',
          detail: 'The account was locked after 5 consecutive failed two-step verification attempts from an unrecognised network. The security officer was notified.',
          t1: 'User #USR-2194', t2: 'IP: 124.43.18.92 (Kurunegala)', t2c: 'text-[#c43d4b]', h: ['1a2b', 'ee43'] },
        { ts: Date.UTC(2025, 9, 17, 18, 20, 44), actor: 'nirmani', dom: 'ven', sev: 'info', type: 'human',
          title: 'Vendor Status Updated', sub: "Vendor status changed to 'Approved Artisan'.",
          detail: "SkyView Ceylon was approved as an 'Approved Artisan' after its identity documents and drone licence were verified.",
          t1: 'SkyView Ceylon (#VND-5012)', t2: 'Cinematography \u2022 Kandy Region', t2c: 'text-muted', h: ['9f8e', '77ab'] }
    ];
    FIXED.forEach(function (f, i) { f.id = 98241 - i; });

    // ---- generated templates (entries 6 .. 48,290) ----
    var ARCH = [
        { dom: 'esc', sev: 'high',     type: 'human',  w: 2, a: ['alwis', 'fernando'], build: function (i) {
            var amt = ri(i, 3, 5, 90) * 10000;
            return { title: 'Booking Payment Released Manually', sub: 'Released a booking payment of LKR ' + money(amt) + '.',
                     detail: 'Released LKR ' + money(amt) + ' from the secure payment account ahead of schedule after the customer confirmed the request in writing.',
                     t1: 'Booking #WS-BK-' + ri(i, 5, 8000, 9999), t2: pick(COUPLES, i, 6) + ' \u2192 ' + pick(VENDORS, i, 7), t2c: 'text-muted' }; } },
        { dom: 'int', sev: 'medium',   type: 'human',  w: 2, a: ['perera'], build: function (i) {
            return { title: 'Flagged Review Temporarily Restricted', sub: 'Temporarily restricted the review.',
                     detail: 'The review is hidden from public view while a reported policy breach is reviewed.',
                     t1: 'Review #REV-' + ri(i, 3, 300, 699), t2: pick(VENDORS, i, 4), t2c: 'text-muted' }; } },
        { dom: 'esc', sev: 'info',     type: 'system', w: 5, a: ['escrow'], build: function (i) {
            var amt = ri(i, 3, 8, 95) * 10000, pct = pick([20, 30, 40, 50], i, 4);
            return { title: 'Advance Booking Payment Recorded', sub: 'Recorded the ' + pct + '% advance payment.',
                     detail: 'Received the ' + pct + '% advance payment and held it in the secure payment account until the release conditions are met.',
                     t1: 'Transaction #TX-LK-' + ri(i, 5, 80000, 99999), t2: 'LKR ' + money(amt) + '.00', t2c: 'font-mono text-[#7a5a14]' }; } },
        { dom: 'sec', sev: 'critical', type: 'system', w: 1, a: ['waf'], build: function (i) {
            return { title: 'Repeated Failed Login Attempts \u2013 Blocked', sub: 'Account locked after repeated failed login attempts.',
                     detail: 'The account was locked after 5 consecutive failed two-step verification attempts. The security officer was notified automatically.',
                     t1: 'User #USR-' + ri(i, 3, 1000, 4999), t2: 'IP: ' + ip(i, 4) + ' (' + pick(CITIES, i, 9) + ')', t2c: 'text-[#c43d4b]' }; } },
        { dom: 'ven', sev: 'info',     type: 'human',  w: 2, a: ['nirmani'], build: function (i) {
            return { title: 'Vendor Status Updated', sub: "Vendor status changed to 'Approved Artisan'.",
                     detail: "The vendor was approved as an 'Approved Artisan' after its identity documents passed review.",
                     t1: pick(VENDORS, i, 3) + ' (#VND-' + ri(i, 4, 4000, 5999) + ')', t2: pick(CATS, i, 5), t2c: 'text-muted' }; } },
        { dom: 'esc', sev: 'info',     type: 'system', w: 4, a: ['payout'], build: function (i) {
            var amt = ri(i, 3, 20, 480) * 10000;
            return { title: 'Scheduled Vendor Payouts Sent', sub: 'Sent LKR ' + money(amt) + ' to vendors.',
                     detail: 'Sent LKR ' + money(amt) + ' to ' + ri(i, 4, 3, 18) + ' vendors by bank transfer after the milestone was confirmed.',
                     t1: 'Payout Batch #PO-' + ri(i, 5, 2000, 2999), t2: 'CEFT \u2022 Commercial Bank', t2c: 'text-muted' }; } },
        { dom: 'sec', sev: 'high',     type: 'human',  w: 1, a: ['gunaratne', 'alwis'], build: function (i) {
            return { title: 'Administrator Permission Granted', sub: 'Added as a Tier-4 approval signer.',
                     detail: 'The account was added as a Tier-4 approval signer after a two-person key approval. Compliance reviewed the change.',
                     t1: 'Admin #ADM-00' + ri(i, 3, 2, 9), t2: 'Two-person approval \u2022 2 of 3 sign-offs', t2c: 'text-muted' }; } },
        { dom: 'int', sev: 'medium',   type: 'human',  w: 1, a: ['perera'], build: function (i) {
            return { title: 'Data Deletion Request Fulfilled', sub: 'Personal data deletion completed.',
                     detail: 'The deletion request under the PDPA was verified and completed in 3 data stores. Audit records keep only the confirmation receipt.',
                     t1: 'Subject #USR-' + ri(i, 3, 5000, 8999), t2: 'Personal data deleted \u2022 3 stores', t2c: 'text-muted' }; } },
        { dom: 'sec', sev: 'critical', type: 'system', w: 2, a: ['waf'], build: function (i) {
            return { title: 'Automated Security Rule Triggered', sub: 'Blocked a malicious request pattern.',
                     detail: 'Blocked a database-injection style request to the endpoint and added the source address to the blocked list.',
                     t1: 'Endpoint ' + pick(ENDPOINTS, i, 3), t2: 'IP: ' + ip(i, 4) + ' (' + pick(CITIES, i, 9) + ')', t2c: 'text-[#c43d4b]' }; } },
        { dom: 'ven', sev: 'medium',   type: 'human',  w: 2, a: ['nirmani'], build: function (i) {
            return { title: 'Vendor Verification Documents Approved', sub: 'Vendor moved to awaiting activation.',
                     detail: 'The verification documents were approved. The vendor now awaits the merchant agreement and bank transfer verification.',
                     t1: pick(VENDORS, i, 3) + ' (#VND-' + ri(i, 4, 4000, 5999) + ')', t2: pick(CATS, i, 5), t2c: 'text-muted' }; } },
        { dom: 'cfg', sev: 'high',     type: 'human',  w: 1, a: ['alwis'], build: function (i) {
            return { title: 'Platform Fee Rule Updated', sub: 'Commission changed from 8.0% to 7.5%.',
                     detail: 'The commission rate was adjusted for the category after the quarterly pricing review. It applies to new bookings only.',
                     t1: 'Fee Rule #FR-' + ri(i, 3, 10, 99), t2: 'Category: ' + pick(['Decor & Floral', 'Venues', 'Catering', 'Photography'], i, 4), t2c: 'text-muted' }; } },
        { dom: 'usr', sev: 'medium',   type: 'human',  w: 1, a: ['gunaratne'], build: function (i) {
            return { title: 'User Account Suspended', sub: 'Repeated payment disputes detected.',
                     detail: 'The account was suspended after repeated payment disputes. The balance in the payment account is frozen pending review.',
                     t1: 'User #USR-' + ri(i, 3, 1000, 4999), t2: 'IP: ' + ip(i, 4) + ' (' + pick(CITIES, i, 9) + ')', t2c: 'text-muted' }; } },
        { dom: 'esc', sev: 'info',     type: 'system', w: 6, a: ['sealer'], build: function (i) {
            return { title: 'Audit Record Stored & Backed Up', sub: 'Audit checkpoint saved and copied.',
                     detail: 'An audit checkpoint was saved and copied to the secure backup location at Welisara.',
                     t1: 'Audit Block #' + money(1482 - Math.floor(i / 32)), t2: '256KB \u2022 Backup copy confirmed', t2c: 'text-muted' }; } },
        { dom: 'sec', sev: 'info',     type: 'system', w: 3, a: ['waf'], build: function (i) {
            return { title: 'Administrator Session Refreshed', sub: 'Session key renewed after a security check.',
                     detail: 'The session key was renewed after the security key check passed.',
                     t1: 'Session #WSL-' + ri(i, 3, 80000, 89999), t2: 'Tier-4 security \u2022 PCI-DSS \u2022 AES-256', t2c: 'text-muted' }; } }
    ];
    var ARCH_BAG = [];
    ARCH.forEach(function (a, idx) { for (var n = 0; n < a.w; n++) ARCH_BAG.push(idx); });

    // ---- timestamps: newest first; entries 6.. are spread evenly back to the start of the 7-day window ----
    var TS = new Array(TOTAL);
    (function () {
        for (var i = 0; i < FIXED.length; i++) TS[i] = FIXED[i].ts;
        var start = NOW - 7 * DAY, span = TS[FIXED.length - 1] - start, w = [], sum = 0, i2;
        for (i2 = FIXED.length; i2 < TOTAL; i2++) { var x = 0.5 + rnd(i2, 99); w.push(x); sum += x; }
        var t = TS[FIXED.length - 1];
        for (i2 = FIXED.length; i2 < TOTAL; i2++) { t -= span * w[i2 - FIXED.length] / sum; TS[i2] = Math.floor(t / 1000) * 1000; }
    })();

    function archOf(i) { return i < FIXED.length ? FIXED[i] : ARCH[ARCH_BAG[Math.floor(rnd(i, 1) * ARCH_BAG.length)]]; }

    function entry(i) {
        var f = FIXED[i], a, e;
        if (f) { e = f; }
        else {
            a = archOf(i);
            e = a.build(i);
            e.actor = a.a[Math.floor(rnd(i, 2) * a.a.length)];
            e.dom = a.dom; e.sev = a.sev; e.type = a.type;
            e.h = [hex(i, 200, 4), hex(i, 210, 4)];
        }
        var out = {
            i: i, id: 'AUD-' + (98241 - i), ts: TS[i], tsText: fmtTs(TS[i]), actor: ACTORS[e.actor], dom: e.dom, sev: e.sev,
            title: e.title, sub: e.sub, detail: e.detail, t1: e.t1, t2: e.t2, t2c: e.t2c,
            hashShort: 'sha256:' + e.h[0] + '...' + e.h[1]
        };
        out.hay = (out.id + ' ' + out.actor.n + ' ' + out.actor.s + ' ' + (out.actor.ip || '') + ' ' + (out.actor.node || '') + ' ' + DOMAINS[out.dom].label + ' ' + SEVERITY[out.sev] + ' ' + out.title + ' ' + out.detail + ' ' + out.t1 + ' ' + out.t2 + ' ' + out.hashShort).toLowerCase();
        out.full = e.h[0] + hex(i, 300, 28) + hex(i, 330, 28) + e.h[1];
        return out;
    }

    /* ======================================================================
       DOM + helpers
       ====================================================================== */
    var $ = function (s) { return document.querySelector(s); };
    var els = {
        rows: $('#auditRows'), empty: $('#auditEmpty'), pager: $('#auditPager'), showing: $('#showingText'),
        search: $('#auditSearch'), sev: $('#fSeverity'), dom: $('#fDomain'), actor: $('#fActor'), reset: $('#fReset'),
        rangeBtn: $('#rangeBtn'), rangeMenu: $('#rangeMenu'), rangeLabel: $('#rangeLabel'),
        exportBtn: $('#exportBtn'), exportMenu: $('#exportMenu'), toast: $('#toast')
    };

    var toastTimer;
    function toast(msg) {
        els.toast.textContent = msg;
        els.toast.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { els.toast.classList.add('opacity-0', 'translate-y-3'); }, 2800);
    }

    var bank = {};
    document.querySelectorAll('#iconBank [data-ico]').forEach(function (s) { bank[s.dataset.ico] = s; });
    function ico(name, size, cls) {
        var s = bank[name]; if (!s) return '';
        var c = s.cloneNode(true);
        c.setAttribute('width', size); c.setAttribute('height', size);
        c.setAttribute('class', 'shrink-0' + (cls ? ' ' + cls : ''));
        return c.outerHTML;
    }
    function fmt(n) { return n.toLocaleString('en-US'); }

    /* ======================================================================
       Filters
       ====================================================================== */
    var RANGES = [
        { key: '24h', label: 'Past 24 Hours (Oct 17 \u2013 Oct 18)', short: 'Past 24 Hours', ms: DAY },
        { key: '3d',  label: 'Past 3 Days (Oct 15 \u2013 Oct 18)',   short: 'Past 3 Days',   ms: 3 * DAY },
        { key: '7d',  label: 'Past 7 Days (Oct 11 \u2013 Oct 18)',   short: 'Past 7 Days',   ms: 7 * DAY }
    ];
    var PRESETS = {
        mfa:       { q: 'login',      sev: '', dom: 'sec', actor: '', range: '24h' },
        escrow:    { q: 'released',   sev: '', dom: 'esc', actor: '', range: '7d' },
        privilege: { q: 'permission', sev: '', dom: 'sec', actor: '', range: '7d' },
        deletion:  { q: 'deletion',   sev: '', dom: 'int', actor: '', range: '7d' }
    };
    var state = { page: 1, range: '7d', preset: null, list: [] };

    function rangeMs() { return RANGES.filter(function (r) { return r.key === state.range; })[0].ms; }

    function compute() {
        var q = els.search.value.trim().toLowerCase(), sev = els.sev.value, dom = els.dom.value, act = els.actor.value;
        var cutoff = NOW - rangeMs(), out = [];
        for (var i = 0; i < TOTAL; i++) {
            if (TS[i] < cutoff) break;                       // timestamps are newest -> oldest
            var m = archOf(i);
            if (sev && m.sev !== sev) continue;
            if (dom && m.dom !== dom) continue;
            if (act && m.type !== act) continue;
            if (q && entry(i).hay.indexOf(q) < 0) continue;
            out.push(i);
        }
        state.list = out;
    }

    /* ======================================================================
       Rendering
       ====================================================================== */
    var GRID = 'xl:grid-cols-[24px_minmax(0,1.5fr)_minmax(0,1.15fr)_minmax(0,1.36fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_minmax(0,1.35fr)_124px]';
    var LBL = 'mb-1 text-[9px] font-bold uppercase tracking-[.1em] text-muted-2 xl:hidden';

    function avatar(a) {
        if (a.icon) return '<span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full ' + a.av + '">' + ico(a.icon, 12) + '</span>';
        return '<span class="inline-flex size-6 shrink-0 items-center justify-center rounded-md text-[8.5px] font-extrabold ' + a.av + '">' + a.ini + '</span>';
    }

    function rowHtml(i) {
        var e = entry(i), d = DOMAINS[e.dom], crit = e.sev === 'critical';
        var detail =
            '<div data-detail hidden class="col-span-full mt-3 rounded-xl bg-bg-soft p-3.5 xl:ml-10">' +
              '<p class="text-[10.5px] leading-relaxed text-ink">' + e.detail + '</p>' +
              '<dl class="mt-3 grid gap-x-6 gap-y-2.5 text-[9.5px] sm:grid-cols-2 lg:grid-cols-5">' +
                kv('Severity', SEVERITY[e.sev]) + kv('Audit Block', '#' + fmt(1482 - Math.floor(i / 32)) + ' \u2022 index ' + fmt(i)) +
                kv('Request ID', 'req_' + hex(i, 400, 12)) + kv('Signing Key', 'Ed25519 \u2022 key-' + hex(i, 420, 6)) +
                (e.actor.type === 'human' ? kv('IP Address', e.actor.ip) : kv('Service Node', e.actor.node)) +
                '<div class="sm:col-span-2 lg:col-span-5"><dt class="font-semibold text-muted-2">Full Record Verification Code</dt><dd class="mt-0.5 break-all font-mono text-[9px] text-ink">' + e.full + '</dd></div>' +
                '<div class="sm:col-span-2 lg:col-span-5"><dt class="font-semibold text-muted-2">Previous Block Hash</dt><dd class="mt-0.5 break-all font-mono text-[9px] text-muted">' + hex(i, 500, 64) + '</dd></div>' +
              '</dl>' +
            '</div>';

        return '<article data-row="' + i + '" class="grid grid-cols-[24px_minmax(0,1fr)] gap-x-3 gap-y-3.5 px-4 py-3.5 transition-colors hover:bg-[#fffaf8] ' + GRID + ' xl:items-center xl:gap-x-4 xl:gap-y-0">' +
            // chevron
            '<button type="button" data-expand aria-expanded="false" aria-label="Show details for ' + e.id + '" class="inline-flex size-6 items-center justify-center rounded-md text-muted transition hover:bg-chip hover:text-wine [&[aria-expanded=true]>svg]:rotate-180"><span class="sr-only">Toggle</span>' + ico('chevron-down', 13, 'transition-transform') + '</button>' +
            // event id + timestamp
            '<div class="min-w-0"><p class="font-mono text-[9.5px] font-bold ' + (crit ? 'text-[#c43d4b]' : 'text-wine-dark') + '">' + e.id + '</p>' +
              '<p class="mt-0.5 text-[9.5px] font-medium leading-snug text-muted">' + e.tsText + '</p></div>' +
            // inner cells
            '<div class="col-span-2 grid gap-x-4 gap-y-3.5 border-t border-line/60 pt-3.5 sm:grid-cols-2 xl:contents">' +
              '<div class="min-w-0"><p class="' + LBL + '">Performed By</p><div class="flex items-center gap-2">' + avatar(e.actor) +
                '<div class="min-w-0"><p class="text-[10.5px] font-semibold leading-tight text-ink">' + e.actor.n + '</p><p class="mt-0.5 text-[9px] leading-snug text-muted">' + e.actor.s + '</p></div></div></div>' +
              '<div class="min-w-0"><p class="' + LBL + '">Activity Category</p><span class="inline-flex max-w-full items-center gap-1.5 rounded-full px-1.5 py-[3px] text-[9px] font-bold tracking-tight ' + d.cls + '">' + ico(d.icon, 11) + '<span class="truncate">' + d.label + '</span></span></div>' +
              '<div class="min-w-0"><p class="' + LBL + '">Action Performed</p><p class="text-[10.5px] font-semibold leading-snug ' + (crit ? 'text-[#c43d4b]' : 'text-ink') + '">' + e.title + '</p>' +
                '<p class="mt-0.5 line-clamp-3 text-[9.5px] leading-snug text-muted">' + e.sub + '</p></div>' +
              '<div class="min-w-0"><p class="' + LBL + '">Affected Record</p><p class="text-[10.5px] font-medium leading-snug text-ink">' + e.t1 + '</p>' +
                '<p class="mt-0.5 text-[9px] font-semibold leading-snug ' + e.t2c + '">' + e.t2 + '</p></div>' +
              '<div class="min-w-0"><p class="' + LBL + '">Record Verification Code</p><span class="inline-flex max-w-full items-center gap-2 rounded-md bg-chip-2 px-3 py-1.5 font-mono text-[9px] text-muted">' + ico('hash', 10, 'text-muted-2') + '<span class="truncate">' + e.hashShort + '</span></span></div>' +
              '<div class="min-w-0 xl:justify-self-end"><p class="' + LBL + '">Integrity Status</p><span class="inline-flex items-center gap-1.5 rounded-full bg-[#e4efe6] px-3 py-1 text-[9.5px] font-bold text-[#3b7a52]">' + ico('circle-check', 12) + 'Verified</span></div>' +
            '</div>' + detail +
        '</article>';
    }
    function kv(k, v) { return '<div><dt class="font-semibold text-muted-2">' + k + '</dt><dd class="mt-0.5 font-medium text-ink">' + v + '</dd></div>'; }

    // pagination: 1 2 3 ... last  |  1 ... 41 42 43 ... last  |  1 ... n-2 n-1 n
    var PB = 'inline-flex h-[22px] min-w-[22px] items-center justify-center rounded-md px-2 text-[9.5px] font-semibold transition ';
    function pbtn(label, page, o) {
        o = o || {};
        var cls = PB + (o.active ? 'bg-wine-dark text-white shadow-md shadow-wine/25'
                : o.disabled ? 'cursor-not-allowed bg-white/60 text-muted-2/60'
                : 'bg-white text-ink shadow-sm hover:bg-chip');
        return '<button type="button" ' + (o.disabled ? 'disabled ' : '') + 'data-page="' + page + '" class="' + cls + '"' + (o.active ? ' aria-current="page"' : '') + '>' + label + '</button>';
    }
    function pagerHtml(cur, pages) {
        var nums = [], seq = [], p;
        if (pages <= 7) { for (p = 1; p <= pages; p++) seq.push(p); }
        else if (cur <= 3) seq = [1, 2, 3, '...', pages];
        else if (cur >= pages - 2) seq = [1, '...', pages - 2, pages - 1, pages];
        else seq = [1, '...', cur - 1, cur, cur + 1, '...', pages];
        var h = pbtn('Previous', cur - 1, { disabled: cur === 1 });
        seq.forEach(function (n) {
            h += n === '...' ? '<span class="px-1 text-[9.5px] text-muted-2">...</span>' : pbtn(fmt(n), n, { active: n === cur });
        });
        return h + pbtn('Next', cur + 1, { disabled: cur === pages });
    }

    function render() {
        var n = state.list.length, pages = Math.max(1, Math.ceil(n / PAGE_SIZE));
        if (state.page > pages) state.page = pages;
        var start = (state.page - 1) * PAGE_SIZE, slice = state.list.slice(start, start + PAGE_SIZE);

        els.rows.innerHTML = slice.map(rowHtml).join('');
        els.rows.hidden = n === 0;
        els.empty.hidden = n !== 0;

        els.showing.textContent = n === 0 ? 'Showing 0 of 0 audit records'
            : 'Showing ' + fmt(start + 1) + ' \u2013 ' + fmt(start + slice.length) + ' of ' + fmt(n) + ' audit records';
        els.pager.innerHTML = n === 0 ? '' : pagerHtml(state.page, pages);
    }

    function refresh() { state.page = 1; compute(); render(); }

    /* ======================================================================
       Events
       ====================================================================== */
    // pagination
    els.pager.addEventListener('click', function (e) {
        var b = e.target.closest('[data-page]'); if (!b || b.disabled) return;
        state.page = parseInt(b.dataset.page, 10); render();
    });

    // expand / collapse row details
    els.rows.addEventListener('click', function (e) {
        var b = e.target.closest('[data-expand]'); if (!b) return;
        var open = b.getAttribute('aria-expanded') !== 'true';
        b.setAttribute('aria-expanded', String(open));
        b.closest('[data-row]').querySelector('[data-detail]').hidden = !open;
    });

    // search (debounced) + dropdown filters
    var searchTimer;
    els.search.addEventListener('input', function () { state.preset = null; syncPresets(); clearTimeout(searchTimer); searchTimer = setTimeout(refresh, 180); });
    [els.sev, els.dom, els.actor].forEach(function (s) { s.addEventListener('change', function () { state.preset = null; syncPresets(); refresh(); }); });

    // date range dropdown
    function buildRangeMenu() {
        els.rangeMenu.innerHTML = RANGES.map(function (r) {
            var on = r.key === state.range;
            return '<li role="option" aria-selected="' + on + '"><button type="button" data-range="' + r.key + '" class="flex w-full items-center justify-between gap-2 rounded-lg px-2.5 py-2 text-left text-[11px] font-medium transition hover:bg-chip ' + (on ? 'bg-chip text-wine-dark' : 'text-ink') + '">' + r.label + (on ? ico('check', 12, 'text-wine') : '') + '</button></li>';
        }).join('');
    }
    function setRange(key) {
        state.range = key;
        els.rangeLabel.textContent = RANGES.filter(function (r) { return r.key === key; })[0].short;
        buildRangeMenu();
    }
    function toggleMenu(btn, menu, open) {
        menu.hidden = !open; btn.setAttribute('aria-expanded', String(open));
    }
    els.rangeBtn.addEventListener('click', function (e) { e.stopPropagation(); toggleMenu(els.exportBtn, els.exportMenu, false); toggleMenu(els.rangeBtn, els.rangeMenu, els.rangeMenu.hidden); });
    els.rangeMenu.addEventListener('click', function (e) {
        var b = e.target.closest('[data-range]'); if (!b) return;
        state.preset = null; syncPresets(); setRange(b.dataset.range); toggleMenu(els.rangeBtn, els.rangeMenu, false); refresh();
    });

    // export menu
    els.exportBtn.addEventListener('click', function (e) { e.stopPropagation(); toggleMenu(els.rangeBtn, els.rangeMenu, false); toggleMenu(els.exportBtn, els.exportMenu, els.exportMenu.hidden); });
    els.exportMenu.addEventListener('click', function (e) {
        var b = e.target.closest('[data-export]'); if (!b) return;
        toggleMenu(els.exportBtn, els.exportMenu, false);
        if (b.dataset.export === 'csv') return exportCsv();
        toast((b.dataset.export === 'pdf' ? 'Certified PDF' : 'JSON with integrity proofs') + ' - demo only, nothing was generated.');
    });
    document.addEventListener('click', function (e) {
        if (!els.exportMenu.contains(e.target)) toggleMenu(els.exportBtn, els.exportMenu, false);
        if (!els.rangeMenu.contains(e.target)) toggleMenu(els.rangeBtn, els.rangeMenu, false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') { toggleMenu(els.exportBtn, els.exportMenu, false); toggleMenu(els.rangeBtn, els.rangeMenu, false); }
    });

    function exportCsv() {
        var n = Math.min(state.list.length, 500);
        if (!n) { toast('Nothing to export - no records match the current filters.'); return; }
        var q = function (v) { return '"' + String(v).replace(/"/g, '""') + '"'; };
        var lines = ['Event ID,Timestamp,Actor,Role,Category,Severity,Action,Target,Detail,SHA-256'];
        for (var k = 0; k < n; k++) {
            var e = entry(state.list[k]);
            lines.push([e.id, e.tsText, e.actor.n, e.actor.s, DOMAINS[e.dom].label, SEVERITY[e.sev], e.title, e.t1 + ' / ' + e.t2, e.detail, e.full].map(q).join(','));
        }
        var a = document.createElement('a');
        a.href = URL.createObjectURL(new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8' }));
        a.download = 'weddingsphere-audit-logs-sample.csv';
        document.body.appendChild(a); a.click(); a.remove();
        toast('Exported ' + n + ' sample audit records (CSV).');
    }

    // reset
    els.reset.addEventListener('click', function () {
        els.search.value = ''; els.sev.value = ''; els.dom.value = ''; els.actor.value = '';
        state.preset = null; syncPresets(); setRange('7d'); refresh();
    });

    // quick audit filters (click again to clear)
    function syncPresets() {
        document.querySelectorAll('[data-preset]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.preset === state.preset)); });
    }
    document.querySelectorAll('[data-preset]').forEach(function (b) {
        b.addEventListener('click', function () {
            if (state.preset === b.dataset.preset) { els.reset.click(); return; }
            var p = PRESETS[b.dataset.preset];
            els.search.value = p.q; els.sev.value = p.sev; els.dom.value = p.dom; els.actor.value = p.actor;
            state.preset = b.dataset.preset; syncPresets(); setRange(p.range); refresh();
            document.getElementById('auditRows').scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    });

    // verify audit integrity (demo)
    var vBtn = $('#verifyBtn'), vLbl = $('#verifyLabel');
    vBtn.addEventListener('click', function () {
        vBtn.disabled = true; vLbl.textContent = 'Verifying records\u2026';
        setTimeout(function () {
            vBtn.disabled = false; vLbl.textContent = 'Verify Audit Integrity';
            toast('Audit integrity verified: 48,290 records, 0 verification issues (demo only).');
        }, 1400);
    });

    // copy audit verification reference
    $('#copyRoot').addEventListener('click', function (e) {
        var t = e.currentTarget.textContent.trim();
        (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(
            function () { toast('Audit verification reference copied to clipboard.'); },
            function () { toast('Audit verification reference: ' + t); });
    });

    // placeholder breadcrumb link
    document.querySelectorAll('[data-toast]').forEach(function (a) {
        a.addEventListener('click', function (e) { e.preventDefault(); toast(a.dataset.toast); });
    });

    // "Last Updated" ticker (cosmetic)
    var sealed = 32, ageEl = $('#sealAge');
    setInterval(function () { sealed = sealed >= 59 ? 2 : sealed + 1; ageEl.textContent = sealed + 's ago'; }, 1000);

    /* ---- go ---- */
    setRange('7d');
    compute();
    render();
})();
</script>
@endpush
