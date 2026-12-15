@extends('layouts.dashboard')

@section('title', 'Guest List & RSVP Command Center — WeddingSphere')
@section('nav', 'Guest Management')

@section('content')
<div class="mx-auto max-w-[1400px] space-y-6" id="command-center-app">

    {{-- Flash / validation feedback --}}
    @if (session('status'))
        <div class="rounded-xl border border-[#c7e2cc] bg-[#f2f9f3] px-4 py-3 text-[12px] font-medium text-[#236336] shadow-2xs">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl border border-[#f3c9cf] bg-[#fdf2f3] px-4 py-3 text-[12px] text-[#a53648] shadow-2xs">
            <p class="font-semibold">Please review the form:</p>
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Breadcrumb & Destination Pill --}}
    <div class="space-y-1.5">
        <div class="flex items-center gap-2 text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
            <span>Bride &amp; Groom Workspace</span>
            <span>/</span>
            <span class="text-wine">Guest Management</span>
        </div>

        <div class="inline-flex items-center gap-1.5 rounded-full border border-[#f0deda] bg-[#fbf3f1] px-2.5 py-0.5 text-[11px] font-medium text-wine">
            <span class="size-1.5 animate-pulse rounded-full bg-wine"></span>
            {{ $wedding->venue_name ?: 'Destination Nuptials' }}
            @if ($wedding->location) &bull; {{ \Illuminate\Support\Str::headline($wedding->location) }} @endif
            @if ($wedding->wedding_date) &bull; {{ $wedding->wedding_date->format('M j, Y') }} @endif
        </div>
    </div>

    {{-- Page Header & Actions --}}
    <div class="flex flex-col justify-between gap-4 pb-1 lg:flex-row lg:items-center">
        <div>
            <h1 class="font-serif text-3xl font-bold tracking-tight text-ink">Guest List &amp; RSVP Command Center</h1>
            <p class="mt-1 text-xs text-muted">
                Track attendance, dietary preferences, digital invitation dispatch and table allocations for
                {{ $wedding->bride_name ?: 'the bride' }} &amp; {{ $wedding->groom_name ?: 'the groom' }}.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ \Illuminate\Support\Facades\Route::has('workspace.guests.studio') ? route('workspace.guests.studio') : '#' }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-medium text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft hover:text-wine">
                <x-ws.icon name="mail" :size="14" class="text-muted" />
                Invitation Studio
            </a>

            <button type="button" onclick="openModal('import-modal')"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-medium text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft">
                <x-ws.icon name="download" :size="14" class="text-muted" />
                Import CSV
            </button>

            <a href="{{ route('workspace.guests.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-3.5 py-2 text-[12px] font-medium text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft">
                <x-ws.icon name="download" :size="14" class="text-muted" />
                Export
            </a>

            <button type="button" onclick="openGuestModal()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover hover:shadow-md hover:shadow-wine/20">
                <x-ws.icon name="user-plus" :size="14" />
                Add Guest / Party
            </button>
        </div>
    </div>

    {{-- KPI Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="group flex cursor-pointer flex-col justify-between rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-wine/30 hover:shadow-md"
             data-kpi-filter="all" title="Show all guests">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-muted-2 transition group-hover:text-wine">Total Invited</span>
                    <span class="rounded-full bg-[#f6ece9] px-2 py-0.5 text-[10px] font-semibold text-wine">Target: {{ $stats['target'] }} Max</span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-serif text-3xl font-bold text-ink transition group-hover:text-wine">{{ $stats['guests_total'] }}</span>
                    <span class="text-[11px] text-muted">Guests Registered</span>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-line/50 pt-3 text-[11px] text-muted">
                <span>{{ $stats['parties_total'] }} Invitations / Households</span>
                <span class="text-[10px] font-medium text-wine opacity-0 transition group-hover:opacity-100">View all &rarr;</span>
            </div>
        </div>

        <div class="group flex cursor-pointer flex-col justify-between rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-[#2f7544]/40 hover:shadow-md"
             data-kpi-filter="attending" title="Filter attending guests">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-muted-2 transition group-hover:text-[#2f7544]">Attending (Accepted)</span>
                    <span class="inline-flex items-center gap-1 rounded-full bg-[#eaf4ec] px-2 py-0.5 text-[10px] font-semibold text-[#2f7544]">
                        <span class="size-1 animate-pulse rounded-full bg-[#2f7544]"></span> Confirmed
                    </span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-serif text-3xl font-bold text-[#1f6634]">{{ $stats['attending'] }}</span>
                    <span class="text-[11px] font-semibold text-[#2f7544]">{{ $stats['attending_pct'] }}%</span>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-line/50 pt-3 text-[11px] text-muted">
                <span>Adults <b class="text-ink">{{ $stats['adults_attending'] }}</b></span>
                <span>Children <b class="text-ink">{{ $stats['children_attending'] }}</b></span>
            </div>
        </div>

        <div class="group flex cursor-pointer flex-col justify-between rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-[#a53648]/40 hover:shadow-md"
             data-kpi-filter="declined" title="Filter declined guests">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-muted-2 transition group-hover:text-[#a53648]">Regretfully Declined</span>
                    <span class="rounded-full bg-[#fcedef] px-2 py-0.5 text-[10px] font-semibold text-[#a53648]">Apologies</span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-serif text-3xl font-bold text-[#a53648]">{{ $stats['declined'] }}</span>
                    <span class="text-[11px] font-semibold text-[#a53648]">{{ $stats['declined_pct'] }}%</span>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-line/50 pt-3 text-[11px] text-muted">
                <span>Blessings from afar recorded</span>
                <span class="text-muted-2 transition group-hover:text-wine">✎</span>
            </div>
        </div>

        <div class="group flex cursor-pointer flex-col justify-between rounded-xl border border-line/80 bg-white p-4 shadow-2xs transition-all duration-200 hover:-translate-y-1 hover:border-[#b57a1e]/40 hover:shadow-md"
             data-kpi-filter="awaiting" title="Filter guests awaiting RSVP">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-muted-2 transition group-hover:text-[#ab731a]">Awaiting Response</span>
                    <span class="rounded-full bg-[#fef4e5] px-2 py-0.5 text-[10px] font-semibold text-[#ab731a]">Action Needed</span>
                </div>
                <div class="mt-2 flex items-baseline gap-2">
                    <span class="font-serif text-3xl font-bold text-[#b57a1e]">{{ $stats['pending'] }}</span>
                    <span class="text-[11px] font-semibold text-[#ab731a]">{{ $stats['pending_pct'] }}%</span>
                </div>
            </div>
            <div class="mt-4 flex items-center justify-between border-t border-line/50 pt-3 text-[11px]">
                <span class="flex items-center gap-1 text-muted">
                    <x-ws.icon name="clock" :size="13" class="text-[#ab731a]" />
                    {{ $stats['overdue_pending'] }} overdue (&gt;7 days)
                </span>
                <span class="flex items-center gap-0.5 font-semibold text-wine group-hover:underline">Nudge &gt;</span>
            </div>
        </div>
    </div>

    {{-- Invitation Dispatch Health --}}
    <div class="flex flex-col justify-between gap-3 rounded-xl border border-[#eedfd9] bg-[#fffcfb] p-3.5 shadow-2xs transition-all duration-200 hover:border-wine/40 hover:shadow-sm lg:flex-row lg:items-center">
        <div class="flex items-center gap-3">
            <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-[#fcedea] text-wine">
                <x-ws.icon name="mail" :size="16" />
            </span>
            <div>
                <div class="flex items-center gap-2">
                    <span class="text-[12.5px] font-semibold text-ink">Invitation Dispatch Health</span>
                    <span class="rounded-full bg-[#eaf4ec] px-2 py-0.5 text-[10px] font-semibold text-[#2f7544]">
                        {{ $stats['deliverability'] }}% Deliverability
                    </span>
                </div>
                <p class="text-[11px] text-muted">Digital seals rendered with animated envelope &amp; bilingual Poruwa agenda</p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-4 pl-12 text-[11.5px] text-muted lg:pl-0">
            <span>&bull; Total Dispatched: <strong class="text-ink">{{ $stats['dispatched'] }}</strong></span>
            <span>&bull; Confirmed Delivered: <strong class="text-ink">{{ $stats['delivered'] }}</strong></span>
            <span>&bull; Opened &amp; Read: <strong class="text-ink">{{ $stats['opened'] }}</strong></span>
            <a href="{{ route('workspace.guests.dispatch') }}"
               class="rounded-full bg-[#fcedef] px-2.5 py-0.5 text-[11px] font-semibold text-[#a53648] transition hover:bg-[#fad8dd]"
               title="View Invitation Dispatch & Delivery Monitor">
                {{ $stats['bounced'] }} Bounced / Attention Needed
            </a>
        </div>
    </div>

    {{-- Filters, Search & View Tabs --}}
    <div class="flex flex-col justify-between gap-3 pt-1 lg:flex-row lg:items-center">
        <form method="GET" action="{{ route('workspace.guests') }}" id="guest-filter-form"
              class="flex flex-1 flex-wrap items-center gap-2.5">
            <div class="relative min-w-[260px] flex-1">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-muted">
                    <x-ws.icon name="search" :size="14" />
                </span>
                <input type="text" name="q" value="{{ $filters['q'] }}" id="guest-search-input"
                       placeholder="Search guest name, household, email, phone, or table..."
                       class="h-9 w-full rounded-lg border border-line bg-white pl-9 pr-8 text-[12px] text-ink placeholder:text-muted transition focus:border-wine focus:outline-hidden focus:ring-1 focus:ring-wine/20">
            </div>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">Affiliation:</span>
                <select name="side" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="all" @selected($filters['side'] === 'all')>All</option>
                    @foreach ($sides as $value => $label)
                        <option value="{{ $value }}" @selected($filters['side'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <input type="checkbox" name="vip" value="1" @checked($filters['vip'] === '1') onchange="this.form.submit()" class="size-3.5 rounded border-line text-wine">
                VIP only
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">Ceremony:</span>
                <select name="ceremonies" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="all" @selected($filters['ceremonies'] === 'all')>All</option>
                    @foreach ($ceremonies as $value => $label)
                        <option value="{{ $value }}" @selected($filters['ceremonies'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">RSVP:</span>
                <select name="rsvp" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="all" @selected($filters['rsvp'] === 'all')>All</option>
                    <option value="attending" @selected($filters['rsvp'] === 'attending')>Attending</option>
                    <option value="awaiting" @selected($filters['rsvp'] === 'awaiting')>Awaiting</option>
                    <option value="declined" @selected($filters['rsvp'] === 'declined')>Declined</option>
                </select>
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">Dietary:</span>
                <select name="dietary" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="all" @selected($filters['dietary'] === 'all')>All</option>
                    @foreach ($dietaryOptions as $value => $label)
                        <option value="{{ $value }}" @selected($filters['dietary'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">Dispatch:</span>
                <select name="dispatch" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="all" @selected($filters['dispatch'] === 'all')>All</option>
                    @foreach ($dispatchStatuses as $value => $label)
                        <option value="{{ $value }}" @selected($filters['dispatch'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-medium text-ink">
                <span class="text-muted">Sort:</span>
                <select name="sort" onchange="this.form.submit()" class="bg-transparent font-semibold text-wine outline-none">
                    <option value="name" @selected(request('sort', 'name') === 'name')>Name A–Z</option>
                    <option value="party_size" @selected(request('sort') === 'party_size')>Largest party</option>
                    <option value="pending" @selected(request('sort') === 'pending')>Most awaiting</option>
                    <option value="recent" @selected(request('sort') === 'recent')>Newest</option>
                </select>
            </label>

            @if ($filters['q'] || $filters['side'] !== 'all' || $filters['vip'] === '1' || $filters['ceremonies'] !== 'all' || $filters['rsvp'] !== 'all' || $filters['dietary'] !== 'all' || $filters['dispatch'] !== 'all')
                <a href="{{ route('workspace.guests') }}" class="px-2 py-1 text-[11.5px] font-medium text-wine hover:underline">✕ Reset Filters</a>
            @endif
        </form>

        <div class="inline-flex gap-0.5 self-start rounded-lg border border-line bg-white p-1 shadow-2xs lg:self-auto" id="view-tabs">
            <button type="button" data-tab-target="list" class="tab-btn flex items-center gap-1.5 rounded-md bg-wine px-3 py-1.5 text-[11px] font-semibold text-white shadow-xs transition">
                <x-ws.icon name="list" :size="14" /> List
            </button>
            <button type="button" data-tab-target="household" class="tab-btn flex items-center gap-1.5 rounded-md px-3 py-1.5 text-[11px] font-medium text-muted transition hover:bg-chip/50 hover:text-ink">
                <x-ws.icon name="home" :size="14" /> Household
            </button>
            <button type="button" data-tab-target="seating" class="tab-btn flex items-center gap-1.5 rounded-md px-3 py-1.5 text-[11px] font-medium text-muted transition hover:bg-chip/50 hover:text-ink">
                <x-ws.icon name="layout-grid" :size="14" /> Seating Matrix
            </button>
        </div>
    </div>

    {{-- Bulk Action Banner --}}
    <div id="bulk-action-banner" class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-[#551d2f] px-4 py-2.5 text-white opacity-60 shadow-xs transition-all duration-200">
        <div class="flex items-center gap-2 text-[12px] font-medium">
            <span class="flex size-4 items-center justify-center rounded-full bg-white text-[10px] font-bold text-wine">✓</span>
            <span id="bulk-selection-count">0 Guests Selected</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="submitBulk('resend')" class="rounded-md border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-medium transition hover:bg-white/20">
                Resend Digital Pass
            </button>
            <button type="button" onclick="openAssignModal(selectedPartyIds())" class="rounded-md border border-white/20 bg-white/10 px-2.5 py-1 text-[11px] font-medium transition hover:bg-white/20">
                Assign Table
            </button>
            <button type="button" onclick="submitBulk('attending')" class="rounded-md bg-[#2d7744] px-2.5 py-1 text-[11px] font-semibold shadow-xs transition hover:bg-[#256639]">
                ✓ Mark Attending
            </button>
            <button type="button" onclick="clearSelection()" class="px-2 text-[11px] text-white/70 hover:text-white">Dismiss</button>
        </div>
    </div>

    {{-- LIST VIEW --}}
    <div id="view-content-list" class="tab-content space-y-4">
        <div class="overflow-hidden rounded-xl border border-line bg-white shadow-2xs">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-[11.5px]" id="guests-table">
                    <thead>
                        <tr class="border-b border-line bg-[#fdfaf9] text-[10px] font-bold uppercase tracking-wider text-muted-2">
                            <th class="w-10 px-3.5 py-3 text-center">
                                <input type="checkbox" id="select-all-checkbox" class="size-3.5 cursor-pointer rounded border-line text-wine focus:ring-wine/20">
                            </th>
                            <th class="px-3 py-3">Guest &amp; Household Party</th>
                            <th class="px-3 py-3">Affiliation</th>
                            <th class="px-3 py-3">Event Ceremonies</th>
                            <th class="px-3 py-3">Invitation &amp; Deliverability</th>
                            <th class="px-3 py-3">RSVP Decision</th>
                            <th class="px-3 py-3">Dietary &amp; Requirements</th>
                            <th class="px-3 py-3">Table Allocation</th>
                            <th class="px-3 py-3 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60" id="guests-table-body">
                        @forelse ($parties as $party)
                            @include('workspace.guests.partials.list-row', ['party' => $party])
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-12 text-center">
                                    <p class="font-serif text-lg font-bold text-ink">No matching guests found</p>
                                    <p class="mt-1 text-xs text-muted">Adjust your search or filters, or add a new household invitation.</p>
                                    <a href="{{ route('workspace.guests') }}" class="mt-3 inline-flex rounded-lg bg-wine px-4 py-2 text-xs font-semibold text-white hover:bg-wine-hover">Clear filters</a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col items-center justify-between gap-3 border-t border-line/80 bg-[#fdfaf9] px-4 py-3 text-[11px] text-muted sm:flex-row">
                <div>
                    @if ($parties->count() > 0)
                        Showing <strong class="text-ink">{{ $parties->firstItem() }}–{{ $parties->lastItem() }}</strong>
                        of <strong class="text-ink">{{ $parties->total() }}</strong> matching households
                    @else
                        No households matched
                    @endif
                    &bull; {{ $stats['guests_total'] }} invited guests in total
                </div>
                {{ $parties->links('vendor.pagination.ws') }}
            </div>
        </div>
    </div>

    {{-- HOUSEHOLD VIEW --}}
    <div id="view-content-household" class="tab-content hidden space-y-4">
        <div class="flex flex-col items-start justify-between gap-3 rounded-xl border border-line bg-[#fffcfb] p-4 shadow-2xs sm:flex-row sm:items-center">
            <div>
                <h3 class="font-serif text-base font-bold text-ink">Household Parties &amp; Family Manifest</h3>
                <p class="text-xs text-muted">Grouped by invitation envelope and unified dispatch contact.</p>
            </div>
            <div class="flex items-center gap-2 text-xs font-semibold text-muted">
                <span class="rounded-full bg-[#fae8e6] px-2.5 py-1 text-wine">{{ $households->count() }} Households Shown</span>
                <span class="rounded-full bg-[#f8edea] px-2.5 py-1 text-ink">{{ $stats['parties_total'] }} Total Envelopes</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3" id="household-grid">
            @forelse ($households as $party)
                @include('workspace.guests.partials.household-card', ['party' => $party])
            @empty
                <div class="col-span-full rounded-xl border border-line bg-white p-10 text-center text-sm text-muted">
                    No households match the current filters.
                </div>
            @endforelse
        </div>
    </div>

    {{-- SEATING VIEW --}}
    <div id="view-content-seating" class="tab-content hidden space-y-6">
        <div class="rounded-xl border border-line bg-white p-5 shadow-2xs">
            <div class="flex flex-col items-start justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-2">Venue Floor Plan</span>
                    <h2 class="mt-0.5 font-serif text-xl font-bold text-ink">Interactive Seating Matrix &amp; Capacity Planner</h2>
                    <p class="mt-1 text-xs text-muted">{{ $stats['seated'] }} seated &bull; {{ $unseatedCount }} awaiting placement &bull; {{ $stats['tables_total'] }} tables configured.</p>
                </div>
                <button type="button" onclick="openTableModal()"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-wine px-3.5 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-wine-hover">
                    + Add Table
                </button>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @forelse ($tables as $table)
                    @include('workspace.guests.partials.seating-card', ['table' => $table])
                @empty
                    <div class="col-span-full rounded-xl border border-dashed border-line p-8 text-center text-sm text-muted">
                        No tables configured yet. Add your first table to start seating guests.
                    </div>
                @endforelse

                <div class="flex flex-col justify-between rounded-xl border border-amber-200 bg-[#fefdfb] p-4 shadow-2xs">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="flex size-8 items-center justify-center rounded-lg bg-amber-100 text-xs font-bold text-amber-800">⏳</span>
                                <div>
                                    <h4 class="font-serif text-sm font-bold leading-tight text-ink">Unseated Guests</h4>
                                    <span class="text-[10.5px] font-medium text-amber-700">{{ $unseatedCount }} awaiting table placement</span>
                                </div>
                            </div>
                        </div>

                        <div class="mt-3 space-y-1.5 border-t border-amber-200/60 pt-2 text-[11px] text-ink">
                            @forelse ($unseatedGuests as $guest)
                                <div class="flex items-center justify-between gap-2 py-1">
                                    <span class="truncate">{{ $guest->name }} <span class="text-muted">({{ $guest->guestParty?->display_name }})</span></span>
                                    <button type="button" onclick="openAssignModal([{{ $guest->guest_party_id }}])" class="shrink-0 text-[10.5px] font-semibold text-wine hover:underline">Seat &rarr;</button>
                                </div>
                            @empty
                                <p class="py-2 text-center text-[10.5px] italic text-muted">Every invited guest has a seat.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bottom manifest + theme --}}
    <div class="grid grid-cols-1 gap-6 pt-2 lg:grid-cols-3">
        @php
            $clusterA = $tables->whereBetween('number', [1, 4]);
            $clusterB = $tables->whereBetween('number', [5, 14]);
            $clusterC = $tables->whereBetween('number', [15, 28]);
            $clusters = [
                ['label' => 'Table 01 - 04', 'sub' => 'Presidential & Elders', 'tables' => $clusterA, 'icon' => '✓'],
                ['label' => 'Table 05 - 14', 'sub' => 'Extended Family & Kin', 'tables' => $clusterB, 'icon' => '👥'],
                ['label' => 'Table 15 - 28', 'sub' => 'Friends & Overseas Guests', 'tables' => $clusterC, 'icon' => '🍹'],
            ];
        @endphp

        <div class="rounded-xl border border-line bg-white p-5 shadow-2xs transition-all duration-200 hover:shadow-md lg:col-span-2">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-2">Seating Manifest</span>
                    <h2 class="mt-0.5 font-serif text-lg font-bold text-ink">Auspicious Seating Clusters</h2>
                </div>
                <button type="button" onclick="switchTab('seating')" class="inline-flex items-center gap-1 text-[11.5px] font-medium text-wine hover:underline">
                    Edit Floor Plan
                </button>
            </div>
            <p class="mt-1 text-[11px] text-muted">High-table arrangements honoring traditional Poruwa sightlines and acoustic zones.</p>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3">
                @foreach ($clusters as $cluster)
                    @php
                        $capacity = $cluster['tables']->sum('capacity');
                        $seated = $cluster['tables']->sum(fn ($table) => $table->seatedCount());
                    @endphp
                    <div onclick="switchTab('seating')" class="group flex cursor-pointer flex-col justify-between rounded-lg border border-line/70 bg-[#fff9f8] p-3 transition-all duration-150 hover:-translate-y-0.5 hover:border-wine/50 hover:bg-[#fff5f2]">
                        <div class="flex items-center justify-between text-[11px] font-bold text-ink">
                            <span class="transition group-hover:text-wine">{{ $cluster['label'] }}</span>
                            <span class="text-[#2f7544]">{{ $cluster['icon'] }}</span>
                        </div>
                        <p class="mt-1 text-[10px] font-semibold uppercase text-muted-2">{{ $cluster['sub'] }}</p>
                        <p class="mt-2 text-[12px] font-bold text-ink">{{ $seated }} <span class="text-[11px] font-normal text-muted">/ {{ $capacity }} Seats Allocated</span></p>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col justify-between rounded-xl border border-line bg-white p-5 shadow-2xs transition-all duration-200 hover:shadow-md">
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-muted-2">Active Dispatch Theme</span>
                    <span class="rounded-full bg-[#fcedd7] px-2 py-0.5 text-[10px] font-bold text-[#96671a]">Gold Foil V3</span>
                </div>
                <h2 class="mt-1 font-serif text-lg font-bold text-ink">Highland Rose &amp; Tea Motif</h2>
                <p class="mt-1 text-[11px] leading-relaxed text-muted">
                    Bilingual Sinhala &amp; English calligraphy with personalized QR RSVP check-in.
                </p>

                <div class="mt-4 rounded-lg bg-wine p-3 text-white shadow-xs">
                    <div class="flex items-start gap-2.5">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-white/20 text-xs">✉</span>
                        <div>
                            <p class="text-[11.5px] font-semibold">Pending Follow-ups</p>
                            <p class="mt-0.5 text-[10.5px] leading-tight text-white/80">{{ $stats['pending'] }} guests still awaiting an RSVP.</p>
                        </div>
                    </div>
                </div>
            </div>

            <a href="{{ route('workspace.guests.dispatch') }}"
               class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-line bg-white py-2 text-[11.5px] font-semibold text-ink shadow-2xs transition hover:border-wine/30 hover:bg-bg-soft">
                <x-ws.icon name="eye" :size="14" class="text-muted" />
                Open Dispatch Monitor
            </a>
        </div>
    </div>

    @include('workspace.guests.partials.guest-modal')
    @include('workspace.guests.partials.table-modal')
    @include('workspace.guests.partials.assign-table-modal')
    @include('workspace.guests.partials.import-modal')
</div>

@push('scripts')
<script>
    const partiesById = Object.fromEntries(@json($partiesJson).map(p => [String(p.id), p]));
    const tablesData = @json($tablesJson);
    const dietaryOptions = @json($dietaryOptions);
    const guestRoles = @json($guestRoles);
    const ageGroups = @json($ageGroups);
    const rsvpStatuses = @json($rsvpStatuses);
    const transportOptions = @json($transportOptions);
    const csrfToken = '{{ csrf_token() }}';
    const storeUrl = '{{ route('workspace.guests.store') }}';
    const updateUrlTemplate = '{{ route('workspace.guests.update', ['party' => '__ID__']) }}';
    const bulkTableUrl = '{{ route('workspace.guests.bulk.table') }}';
    const tableStoreUrl = '{{ route('workspace.guest-tables.store') }}';
    const tableUpdateUrlTemplate = '{{ route('workspace.guest-tables.update', ['table' => '__ID__']) }}';

    document.addEventListener('DOMContentLoaded', () => {
        initTabs();
        initSelection();
        initSearchDebounce();
        initKpiFilters();
    });

    // ---- Modals -----------------------------------------------------------
    window.openModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    window.closeModal = (id) => {
        const modal = document.getElementById(id);
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    };

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') return;
        document.querySelectorAll('[data-modal]').forEach((modal) => modal.classList.add('hidden'));
        document.body.classList.remove('overflow-hidden');
    });

    // ---- Guest add/edit modal --------------------------------------------
    let memberSeq = 0;

    const escapeHtml = (value) => String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');

    const optionHtml = (map, selected) => Object.entries(map).map(([value, label]) =>
        `<option value="${escapeHtml(value)}" ${String(selected) === String(value) ? 'selected' : ''}>${escapeHtml(label)}</option>`
    ).join('');

    const tableOptionHtml = (selected) => tablesData.map((table) =>
        `<option value="${table.id}" ${String(selected ?? '') === String(table.id) ? 'selected' : ''}>${escapeHtml('Table ' + String(table.number).padStart(2, '0') + ' - ' + table.name)}</option>`
    ).join('');

    window.openGuestModal = (partyId = null) => {
        const form = document.getElementById('guest-form');
        const method = document.getElementById('guest-method');
        const title = document.getElementById('guest-modal-title');

        form.reset();
        method.value = 'POST';
        form.action = storeUrl;
        title.textContent = partyId ? 'Edit Household Party' : 'Add Guest / Party';
        document.getElementById('member-rows').innerHTML = '';
        memberSeq = 0;

        const party = partyId ? partiesById[String(partyId)] : null;

        if (party) {
            method.value = 'PUT';
            form.action = updateUrlTemplate.replace('__ID__', party.id);

            const set = (name, value) => {
                const field = form.querySelector(`[name="${name}"]`);
                if (field) field.value = value ?? '';
            };

            set('display_name', party.display_name);
            set('side', party.side);
            set('ceremonies', party.ceremonies);
            set('primary_email', party.primary_email);
            set('primary_phone', party.primary_phone);
            set('mailing_address', party.mailing_address);
            set('invitation_channel', party.invitation_channel);
            set('rsvp_deadline', party.rsvp_deadline);
            set('notes', party.notes);

            form.querySelector('[name="is_vip"]').checked = !!party.is_vip;
            form.querySelector('[name="plus_one_allowed"]').checked = !!party.plus_one_allowed;

            (party.guests || []).forEach((guest) => addMemberRow(guest));
        }

        if (document.getElementById('member-rows').children.length === 0) {
            addMemberRow();
        }

        openModal('guest-modal');
    };

    window.addMemberRow = (guest = {}) => {
        const index = memberSeq++;
        const dietary = guest.dietary_requirements || [];
        const container = document.getElementById('member-rows');

        const dietBoxes = Object.entries(dietaryOptions).map(([key, label]) =>
            `<label class="inline-flex items-center gap-1 rounded-full bg-[#fbf1ef] px-2 py-1 text-[10px] font-medium text-ink">
                <input type="checkbox" name="guests[${index}][dietary_requirements][]" value="${escapeHtml(key)}" ${dietary.includes(key) ? 'checked' : ''} class="size-3 rounded border-line text-wine">
                ${escapeHtml(label)}
            </label>`
        ).join('');

        const wrapper = document.createElement('div');
        wrapper.className = 'member-row rounded-xl border border-line bg-[#fffcfb] p-3';
        wrapper.innerHTML = `
            <div class="flex items-center justify-between">
                <p class="text-[11px] font-bold uppercase tracking-wider text-muted-2">Guest ${index + 1}</p>
                <button type="button" onclick="this.closest('.member-row').remove()" class="text-[10.5px] font-medium text-[#a53648] hover:underline">Remove</button>
            </div>
            <input type="hidden" name="guests[${index}][id]" value="${guest.id ? escapeHtml(guest.id) : ''}">
            <div class="mt-2 grid gap-2 sm:grid-cols-2">
                <label class="sm:col-span-2"><span class="mb-1 block text-[10.5px] text-muted">Full name</span>
                    <input required name="guests[${index}][name]" value="${escapeHtml(guest.name || '')}" class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink" placeholder="e.g. Hon. Justice Mohan Ratnayake">
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Role</span>
                    <select name="guests[${index}][role]" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">${optionHtml(guestRoles, guest.role || 'primary')}</select>
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Age group</span>
                    <select name="guests[${index}][age_group]" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">${optionHtml(ageGroups, guest.age_group || 'adult')}</select>
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">RSVP</span>
                    <select name="guests[${index}][rsvp_status]" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">${optionHtml(rsvpStatuses, guest.rsvp_status || 'pending')}</select>
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Seating table</span>
                    <select name="guests[${index}][guest_table_id]" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                        <option value="">Unassigned</option>${tableOptionHtml(guest.guest_table_id)}
                    </select>
                </label>
                <label class="sm:col-span-2"><span class="mb-1 block text-[10.5px] text-muted">Dietary requirements</span>
                    <span class="flex flex-wrap gap-1.5">${dietBoxes}</span>
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Dietary notes</span>
                    <input name="guests[${index}][dietary_notes]" value="${escapeHtml(guest.dietary_notes || '')}" class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink" placeholder="Allergies, spice level...">
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Accessibility needs</span>
                    <input name="guests[${index}][accessibility_needs]" value="${escapeHtml(guest.accessibility_needs || '')}" class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink" placeholder="Wheelchair access, step-free...">
                </label>
                <label><span class="mb-1 block text-[10.5px] text-muted">Transport</span>
                    <select name="guests[${index}][transport_preference]" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                        <option value="">Not specified</option>${optionHtml(transportOptions, guest.transport_preference || '')}
                    </select>
                </label>
            </div>`;

        container.appendChild(wrapper);
    };

    // ---- Table modal ------------------------------------------------------
    window.openTableModal = (tableId = null) => {
        const form = document.getElementById('table-form');
        const method = document.getElementById('table-method');
        const title = document.getElementById('table-modal-title');

        form.reset();
        method.value = 'POST';
        form.action = tableStoreUrl;
        title.textContent = tableId ? 'Edit Seating Table' : 'Add Seating Table';

        if (tableId) {
            const table = tablesData.find((row) => String(row.id) === String(tableId));

            if (table) {
                method.value = 'PUT';
                form.action = tableUpdateUrlTemplate.replace('__ID__', table.id);
                form.querySelector('[name="number"]').value = table.number;
                form.querySelector('[name="name"]').value = table.name;
                form.querySelector('[name="capacity"]').value = table.capacity;
                form.querySelector('[name="zone"]').value = table.zone || '';
                form.querySelector('[name="sightline_note"]').value = table.sightline_note || '';
                form.querySelector('[name="sort_order"]').value = table.sort_order ?? 0;
            }
        } else {
            form.querySelector('[name="number"]').value = (Math.max(0, ...tablesData.map((row) => Number(row.number))) + 1);
            form.querySelector('[name="sort_order"]').value = (Math.max(0, ...tablesData.map((row) => Number(row.sort_order))) + 1);
        }

        openModal('table-modal');
    };

    // ---- Assign table modal ----------------------------------------------
    window.openAssignModal = (ids) => {
        if (!ids || ids.length === 0) {
            showToast('Select at least one household first', 'warning');
            return;
        }

        const holder = document.getElementById('assign-party-ids');
        holder.innerHTML = ids.map((id) => `<input type="hidden" name="party_ids[]" value="${escapeHtml(id)}">`).join('');
        document.getElementById('assign-count').textContent = ids.length;

        openModal('assign-modal');
    };

    // ---- Selection & bulk actions ----------------------------------------
    function selectedPartyIds() {
        return [...document.querySelectorAll('.js-party-select:checked')].map((box) => box.value);
    }

    window.clearSelection = () => {
        document.querySelectorAll('.js-party-select').forEach((box) => { box.checked = false; });
        const all = document.getElementById('select-all-checkbox');
        if (all) { all.checked = false; all.indeterminate = false; }
        updateBulkBanner();
    };

    function initSelection() {
        const selectAll = document.getElementById('select-all-checkbox');

        selectAll?.addEventListener('change', (event) => {
            document.querySelectorAll('.js-party-select').forEach((box) => { box.checked = event.target.checked; });
            updateBulkBanner();
        });

        document.querySelectorAll('.js-party-select').forEach((box) => {
            box.addEventListener('change', () => {
                const boxes = [...document.querySelectorAll('.js-party-select')];
                const checked = boxes.filter((row) => row.checked).length;

                if (selectAll) {
                    selectAll.checked = checked === boxes.length && boxes.length > 0;
                    selectAll.indeterminate = checked > 0 && checked < boxes.length;
                }

                updateBulkBanner();
            });
        });

        updateBulkBanner();
    }

    function updateBulkBanner() {
        const banner = document.getElementById('bulk-action-banner');
        const label = document.getElementById('bulk-selection-count');
        if (!banner || !label) return;

        const ids = selectedPartyIds();

        label.textContent = ids.length === 0
            ? '0 Guests Selected (tick a household to perform bulk actions)'
            : `${ids.length} Household${ids.length > 1 ? 's' : ''} Selected`;

        banner.classList.toggle('opacity-60', ids.length === 0);
    }

    window.submitBulk = (kind) => {
        const ids = selectedPartyIds();

        if (ids.length === 0) {
            showToast('Select at least one household first', 'warning');
            return;
        }

        const action = kind === 'attending'
            ? '{{ route('workspace.guests.bulk.attending') }}'
            : '{{ route('workspace.guests.bulk.resend') }}';

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = action;
        form.style.display = 'none';

        form.appendChild(hiddenInput('_token', csrfToken));
        form.appendChild(hiddenInput('_method', 'PATCH'));
        ids.forEach((id) => form.appendChild(hiddenInput('party_ids[]', id)));

        document.body.appendChild(form);
        form.submit();
    };

    function hiddenInput(name, value) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = name;
        input.value = value;

        return input;
    }

    // ---- Tabs -------------------------------------------------------------
    function initTabs() {
        document.querySelectorAll('.tab-btn').forEach((button) => {
            button.addEventListener('click', () => switchTab(button.dataset.tabTarget));
        });
    }

    window.switchTab = (target) => {
        document.querySelectorAll('.tab-btn').forEach((button) => {
            const active = button.dataset.tabTarget === target;
            button.className = active
                ? 'tab-btn flex items-center gap-1.5 rounded-md bg-wine px-3 py-1.5 text-[11px] font-semibold text-white shadow-xs transition'
                : 'tab-btn flex items-center gap-1.5 rounded-md px-3 py-1.5 text-[11px] font-medium text-muted transition hover:bg-chip/50 hover:text-ink';
        });

        ['list', 'household', 'seating'].forEach((key) => {
            const view = document.getElementById(`view-content-${key}`);
            if (view) view.classList.toggle('hidden', key !== target);
        });
    };

    // ---- Filters ----------------------------------------------------------
    function initSearchDebounce() {
        const input = document.getElementById('guest-search-input');
        const form = document.getElementById('guest-filter-form');
        if (!input || !form) return;

        let timer = null;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => form.submit(), 600);
        });
    }

    function initKpiFilters() {
        document.querySelectorAll('[data-kpi-filter]').forEach((card) => {
            card.addEventListener('click', () => {
                const rsvp = card.dataset.kpiFilter;
                const url = new URL(window.location.href);
                if (rsvp === 'all') url.searchParams.delete('rsvp');
                else url.searchParams.set('rsvp', rsvp);
                window.location.href = url.toString();
            });
        });
    }
</script>
@endpush
@endsection
