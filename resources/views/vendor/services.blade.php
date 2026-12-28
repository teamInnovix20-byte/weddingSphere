@extends('layouts.vendor-dashboard')

@section('title', 'Performance Packages & Ensemble Roster — '.($vendor->business_name ?? 'WeddingSphere').' | WeddingSphere')
@section('nav', 'Services & Roster')

@php
    $buildSvcUrl = fn (array $overrides = []) => route('vendor.services', array_merge([
        'pkg_category' => $pkgFilters['category'] !== 'all' ? $pkgFilters['category'] : null,
        'pkg_status' => $pkgFilters['status'] !== 'all' ? $pkgFilters['status'] : null,
        'pkg_q' => $pkgFilters['q'] !== '' ? $pkgFilters['q'] : null,
        'show_archived_packages' => ! empty($pkgFilters['show_archived']) ? '1' : null,
        'roster_q' => $rosterFilters['q'] !== '' ? $rosterFilters['q'] : null,
        'roster_status' => $rosterFilters['status'] !== 'all' ? $rosterFilters['status'] : null,
        'roster_type' => $rosterFilters['type'] !== 'all' ? $rosterFilters['type'] : null,
        'show_archived_roster' => ! empty($rosterFilters['show_archived']) ? '1' : null,
        'tech_scope' => $techScope !== 'default' ? $techScope : null,
    ], $overrides));
@endphp

@section('content')
<div class="mx-auto max-w-[1380px] space-y-6" id="service-roster-module">

    {{-- Flash Status & Validation Error Banners --}}
    @if (session('status'))
        <div role="status" data-auto-dismiss="6000" class="flex items-center justify-between gap-2 rounded-xl border border-[#2f7544]/25 bg-[#e8efe9] px-4 py-3 text-[12.5px] font-semibold text-[#2f7544]">
            <span class="inline-flex items-center gap-2">
                <x-ws.icon name="check" :size="16" />
                <span>{{ session('status') }}</span>
            </span>
            <button type="button" data-dismiss-banner class="rounded p-1 hover:bg-black/5 cursor-pointer" aria-label="Dismiss message">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[12.5px] text-[#7a1f28]">
            <p class="font-semibold">Please review the following before saving:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-[12px]">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================================================================
         PAGE HEADER & PRIMARY ACTIONS
         ================================================================ --}}
    <header class="flex flex-col justify-between gap-4 lg:flex-row lg:items-end">
        <div>
            <p class="text-[10.5px] font-bold uppercase tracking-[.12em] text-wine">
                Artisan Roster &amp; Performance Operations &bull; {{ $vendor->business_name }}
            </p>
            <h1 class="mt-1 font-serif text-[28px] font-semibold leading-tight tracking-tight text-ink sm:text-[34px]">
                Performance Packages &amp; Ensemble Roster
            </h1>
            <p class="mt-1 max-w-[680px] text-[13px] text-muted">
                Manage ceremonial Kandyan ensembles, live wedding bands, artistes, standby backups, and technical riders.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <x-ws.btn variant="outline" size="md" icon="download" href="{{ route('vendor.services.export-rider', ['format' => 'html', 'tech_scope' => $techScope]) }}" title="Downloads a print-ready HTML technical rider (open in browser to Print / Save as PDF)">
                Export Technical Rider
            </x-ws.btn>
            <x-ws.btn variant="soft" size="md" icon="users" data-open-modal="rosterMemberModal">
                Add Artiste to Roster
            </x-ws.btn>
            <x-ws.btn variant="primary" size="md" icon="plus" data-open-modal="servicePackageModal">
                Create New Service Package
            </x-ws.btn>
        </div>
    </header>

    {{-- ================================================================
         4 COMPACT INTERACTIVE KPI CARDS (100% Real Database Metrics)
         ================================================================ --}}
    <section aria-label="Service and roster summary statistics" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        @php
            $kpiCards = [
                [
                    'key' => 'active_ensembles',
                    'label' => 'Active Ensembles',
                    'value' => str_pad((string) $kpis['active_ensembles'], 2, '0', STR_PAD_LEFT),
                    'unit' => $kpis['active_ensembles'] === 1 ? 'Active Act' : 'Active Acts',
                    'sub' => $kpis['total_packages'].' total configured'.($kpis['waitlist_packages'] > 0 ? ' • '.$kpis['waitlist_packages'].' waitlist' : ''),
                    'icon' => 'music',
                    'icon_bg' => 'bg-[#f6e3e0] text-wine',
                    'url' => $buildSvcUrl(['pkg_status' => $pkgFilters['status'] === 'active' ? null : 'active', 'show_archived_packages' => null]).'#packages-section',
                    'active' => $pkgFilters['status'] === 'active' && empty($pkgFilters['show_archived']),
                ],
                [
                    'key' => 'roster',
                    'label' => 'Artistes & Crew',
                    'value' => str_pad((string) $kpis['total_roster'], 2, '0', STR_PAD_LEFT),
                    'unit' => 'Roster Members',
                    'sub' => $kpis['artistes_count'].' artistes • '.$kpis['crew_count'].' crew'.($kpis['standby_count'] > 0 ? ' • '.$kpis['standby_count'].' standby' : ''),
                    'icon' => 'users',
                    'icon_bg' => 'bg-[#fdebc9] text-[#8a6410]',
                    'url' => $buildSvcUrl(['roster_status' => null, 'roster_type' => null, 'show_archived_roster' => null]).'#roster-section',
                    'active' => $rosterFilters['status'] !== 'all' || $rosterFilters['type'] !== 'all',
                ],
                [
                    'key' => 'duration',
                    'label' => 'Average Performance Duration',
                    'value' => $kpis['avg_duration_hours'] !== null ? number_format($kpis['avg_duration_hours'], 1) : '—',
                    'unit' => $kpis['avg_duration_hours'] !== null ? 'Hours / Act' : 'Not set',
                    'sub' => $kpis['upcoming_events_count'].' scheduled '.($kpis['upcoming_events_count'] === 1 ? 'event' : 'events'),
                    'icon' => 'clock',
                    'icon_bg' => 'bg-[#e8efe9] text-[#2f7544]',
                    'url' => $buildSvcUrl(['pkg_status' => null, 'pkg_category' => null]).'#packages-section',
                    'active' => false,
                ],
                [
                    'key' => 'technical',
                    'label' => 'Technical Assets',
                    'value' => str_pad((string) $kpis['technical_assets_count'], 2, '0', STR_PAD_LEFT),
                    'unit' => 'Logged Items',
                    'sub' => $kpis['audio_channels_count'].' audio ch • '.$kpis['schedule_cues_count'].' schedule cues',
                    'icon' => 'wrench',
                    'icon_bg' => 'bg-chip text-wine-dark',
                    'url' => '#technical-section',
                    'active' => $techScope !== 'default',
                ],
            ];
        @endphp

        @foreach ($kpiCards as $kpi)
            <a
                href="{{ $kpi['url'] }}"
                data-service-kpi="{{ $kpi['key'] }}"
                class="group flex items-start justify-between gap-3 rounded-xl border p-4 cursor-pointer transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine {{ $kpi['active']
                    ? 'border-wine bg-bg-soft shadow-xs ring-1 ring-wine/20'
                    : 'border-line/80 bg-white shadow-2xs hover:-translate-y-0.5 hover:border-wine/40 hover:bg-[#fffbfa] hover:shadow-sm' }}"
            >
                <div class="min-w-0">
                    <p class="text-[10.5px] font-bold uppercase tracking-[.08em] {{ $kpi['active'] ? 'text-wine-dark' : 'text-muted' }}">{{ $kpi['label'] }}</p>
                    <div class="mt-1.5 flex items-baseline gap-2">
                        <span class="font-serif text-[26px] font-semibold leading-none text-ink">{{ $kpi['value'] }}</span>
                        <span class="text-[11.5px] font-medium text-muted">{{ $kpi['unit'] }}</span>
                    </div>
                    <p class="mt-2 truncate text-[11px] text-muted-2">{{ $kpi['sub'] }}</p>
                </div>
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl transition-transform duration-150 group-hover:scale-105 {{ $kpi['icon_bg'] }}">
                    <x-ws.icon :name="$kpi['icon']" :size="18" />
                </span>
            </a>
        @endforeach
    </section>

    {{-- ================================================================
         SECTION 1: WEDDING PERFORMANCE PACKAGES (2-Column Responsive Cards)
         ================================================================ --}}
    <section id="packages-section" aria-labelledby="packages-heading" class="space-y-4">
        <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-end">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[.12em] text-wine">Catalog &amp; Repertoire</p>
                <div class="mt-0.5 flex flex-wrap items-center gap-2.5">
                    <h2 id="packages-heading" class="font-serif text-[23px] font-semibold text-ink">
                        {{ ! empty($pkgFilters['show_archived']) ? 'Archived Performance Packages' : 'Wedding Performance Packages' }}
                    </h2>
                    @if ($archivedPackagesCount > 0 || ! empty($pkgFilters['show_archived']))
                        <a href="{{ $buildSvcUrl(['show_archived_packages' => ! empty($pkgFilters['show_archived']) ? null : '1']) }}#packages-section"
                           class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition {{ ! empty($pkgFilters['show_archived']) ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-white text-muted hover:border-wine/40 hover:text-wine-dark' }}">
                            {{ ! empty($pkgFilters['show_archived']) ? 'Back to active' : 'Archived ('.$archivedPackagesCount.')' }}
                        </a>
                    @endif
                </div>
            </div>

            {{-- Category Filter Pills --}}
            <div class="flex flex-wrap items-center gap-1.5">
                <a href="{{ $buildSvcUrl(['pkg_category' => null, 'show_archived_packages' => null]) }}#packages-section"
                   class="rounded-full border px-3 py-1 text-[11.5px] font-semibold transition {{ $pkgFilters['category'] === 'all' && empty($pkgFilters['show_archived']) ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-white text-muted hover:border-wine/35 hover:text-wine-dark' }}">
                    All Ensembles ({{ $kpis['total_packages'] }})
                </a>
                @foreach ($serviceCategories as $catSlug => $catMeta)
                    <a href="{{ $buildSvcUrl(['pkg_category' => $catSlug, 'show_archived_packages' => null]) }}#packages-section"
                       class="rounded-full border px-3 py-1 text-[11.5px] font-semibold transition {{ $pkgFilters['category'] === $catSlug ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-white text-muted hover:border-wine/35 hover:text-wine-dark' }}">
                        {{ $catMeta['label'] }} ({{ $categoryCounts[$catSlug] ?? 0 }})
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Search & Status Filter Bar --}}
        <form method="GET" action="{{ route('vendor.services') }}#packages-section" class="flex flex-col gap-2.5 rounded-xl border border-line/80 bg-white p-3 sm:flex-row sm:items-center">
            @if ($pkgFilters['category'] !== 'all') <input type="hidden" name="pkg_category" value="{{ $pkgFilters['category'] }}"> @endif
            @if (! empty($pkgFilters['show_archived'])) <input type="hidden" name="show_archived_packages" value="1"> @endif
            @if ($techScope !== 'default') <input type="hidden" name="tech_scope" value="{{ $techScope }}"> @endif

            <div class="relative flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-2">
                    <x-ws.icon name="search" :size="14" />
                </span>
                <label for="pkg-search" class="sr-only">Search performance packages</label>
                <input id="pkg-search" type="search" name="pkg_q" value="{{ $pkgFilters['q'] }}" placeholder="Search packages by name, repertoire, or included equipment..."
                       class="h-9 w-full rounded-lg border border-line bg-field pl-8 pr-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div class="flex items-center gap-2">
                <label for="pkg-status-filter" class="sr-only">Filter package status</label>
                <select id="pkg-status-filter" name="pkg_status" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-line bg-white px-3 text-[12px] font-medium text-ink outline-none focus:border-wine">
                    <option value="all" @selected($pkgFilters['status'] === 'all')>All statuses</option>
                    @foreach ($packageStatuses as $stKey => $stLabel)
                        <option value="{{ $stKey }}" @selected($pkgFilters['status'] === $stKey)>{{ $stLabel }}</option>
                    @endforeach
                </select>
                <button type="submit" class="inline-flex h-9 items-center rounded-lg border border-line bg-bg-soft px-3.5 text-[12px] font-semibold text-wine-dark hover:bg-chip cursor-pointer">
                    Filter
                </button>
                @if ($pkgFilters['q'] !== '' || $pkgFilters['category'] !== 'all' || $pkgFilters['status'] !== 'all')
                    <a href="{{ route('vendor.services') }}#packages-section" class="text-[11.5px] font-semibold text-muted hover:text-wine-dark">Reset</a>
                @endif
            </div>
        </form>

        {{-- 2-Column Performance Package Cards --}}
        @if ($packages->isEmpty())
            <x-ws.card class="px-6 py-12 text-center">
                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                    <x-ws.icon name="music" :size="20" />
                </span>
                <h3 class="mt-3 font-serif text-[19px] font-semibold text-ink">
                    {{ $allActivePackages->isEmpty() ? 'No performance packages configured yet' : 'No performance packages match your filters' }}
                </h3>
                <p class="mx-auto mt-1 max-w-[440px] text-[12.5px] text-muted">
                    {{ $allActivePackages->isEmpty()
                        ? 'Create your first Kandyan troupe, Jayamangala Gatha choir, acoustic quintet, gala dance band, or MC package to sync with WeddingSphere bookings.'
                        : 'Try clearing your search or selecting another performance category.' }}
                </p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    @if ($allActivePackages->isNotEmpty())
                        <x-ws.btn variant="outline" size="sm" href="{{ route('vendor.services') }}#packages-section">Show all packages</x-ws.btn>
                    @endif
                    <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="servicePackageModal">Create New Service Package</x-ws.btn>
                </div>
            </x-ws.card>
        @else
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ($packages as $pkg)
                    @php
                        $effStatus = $pkg->effectiveStatus();
                        $statusBadgeClass = match ($effStatus) {
                            'active' => 'bg-[#2f7544]/95 text-white',
                            'waitlist' => 'bg-[#8a6410]/95 text-white',
                            default => 'bg-[#6c5f63]/95 text-white',
                        };
                        $gearItems = (array) ($pkg->included_equipment ?? []);
                        $setlistItems = (array) ($pkg->setlist ?? []);
                        $pkgPayload = [
                            'id' => $pkg->id,
                            'name' => $pkg->name,
                            'service_category' => $pkg->service_category ?: 'live_band_acoustic',
                            'service_category_label' => $pkg->serviceCategoryLabel(),
                            'package_status' => $effStatus,
                            'short_summary' => $pkg->short_summary,
                            'artistes_count' => (int) ($pkg->artistes_count ?? 1),
                            'crew_count' => (int) ($pkg->crew_count ?? 0),
                            'duration_hours' => $pkg->duration_hours !== null ? (float) $pkg->duration_hours : '',
                            'duration_label' => $pkg->duration_label ?? '',
                            'repertoire_type' => $pkg->repertoire_type ?? '',
                            'price' => (float) $pkg->price,
                            'overtime_rate' => $pkg->overtime_rate !== null ? (float) $pkg->overtime_rate : '',
                            'advance_amount' => (float) ($pkg->advance_amount ?? 0),
                            'included_equipment' => $gearItems,
                            'included_equipment_text' => implode("\n", $gearItems),
                            'setlist' => $setlistItems,
                            'roster_member_ids' => $pkg->rosterMembers->pluck('id')->all(),
                            'image_url' => $pkg->image_url,
                            'update_url' => route('vendor.services.packages.update', $pkg),
                            'setlist_url' => route('vendor.services.packages.setlist', $pkg),
                            'destroy_url' => route('vendor.services.packages.destroy', $pkg),
                        ];
                    @endphp
                    <article data-service-package-card class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-line/80 bg-white shadow-2xs transition hover:border-wine/35 hover:shadow-md">
                        <div>
                            {{-- Top Performance Photograph Banner --}}
                            <div class="relative aspect-[16/9] w-full overflow-hidden bg-[#2a1a1f]">
                                <img
                                    src="{{ $pkg->image_url }}"
                                    alt="{{ $pkg->name }}"
                                    onerror="this.onerror=null;this.src='{{ asset(\App\Models\VendorPackage::FALLBACK_SERVICE_IMAGE) }}';"
                                    class="size-full object-cover transition duration-500 group-hover:scale-[1.03]"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="absolute inset-0 bg-gradient-to-t from-[#240b15]/90 via-[#240b15]/30 to-transparent"></div>

                                <div class="absolute left-3.5 right-3.5 top-3 flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-white/95 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-wine-dark shadow-2xs">
                                        {{ $pkg->serviceCategoryBadge() }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[10.5px] font-semibold shadow-2xs {{ $statusBadgeClass }}">
                                        <span class="size-1.5 rounded-full bg-white"></span>
                                        {{ $pkg->statusLabel() }}
                                    </span>
                                </div>

                                <div class="absolute bottom-3 left-4 right-4">
                                    <p class="text-[10px] font-semibold uppercase tracking-[.12em] text-[#f5d8c8]">
                                        {{ $pkg->serviceCategoryLabel() }}
                                    </p>
                                    <h3 class="mt-0.5 font-serif text-[21px] font-semibold leading-snug text-white">
                                        {{ $pkg->name }}
                                    </h3>
                                </div>
                            </div>

                            {{-- Card Body --}}
                            <div class="space-y-3.5 p-5">
                                <div class="grid grid-cols-3 gap-2.5 border-b border-line/70 pb-3 text-[12px]">
                                    <div>
                                        <span class="block text-[10px] font-medium uppercase tracking-wide text-muted">Cast &amp; Crew Size</span>
                                        <strong class="mt-0.5 block font-semibold text-ink">
                                            {{ $pkg->artistes_count }} {{ $pkg->artistes_count === 1 ? 'Artiste' : 'Artistes' }}
                                            @if ($pkg->crew_count > 0)
                                                + {{ $pkg->crew_count }} Crew
                                            @endif
                                        </strong>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] font-medium uppercase tracking-wide text-muted">Set Duration</span>
                                        <strong class="mt-0.5 block font-semibold text-ink">
                                            {{ $pkg->duration_label ?: ($pkg->duration_hours ? number_format((float) $pkg->duration_hours, 1).' Hours' : 'Flexible') }}
                                        </strong>
                                    </div>
                                    <div>
                                        <span class="block text-[10px] font-medium uppercase tracking-wide text-muted">Repertoire / Format</span>
                                        <strong class="mt-0.5 block truncate font-semibold text-wine-dark">
                                            {{ $pkg->repertoire_type ?: $pkg->serviceCategoryLabel() }}
                                        </strong>
                                    </div>
                                </div>

                                <p class="text-[12.5px] leading-relaxed text-muted">{{ $pkg->short_summary }}</p>

                                @if ($gearItems !== [])
                                    <div>
                                        <p class="text-[10px] font-bold uppercase tracking-[.08em] text-muted">Included Gear &amp; Regalia</p>
                                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                                            @foreach (array_slice($gearItems, 0, 6) as $gear)
                                                <span class="rounded-md border border-line/80 bg-bg-soft/75 px-2.5 py-1 text-[11px] font-medium text-ink">{{ $gear }}</span>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif

                                @if ($pkg->rosterMembers->isNotEmpty())
                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-muted">
                                        <span class="font-semibold text-ink">Assigned roster:</span>
                                        @foreach ($pkg->rosterMembers->take(4) as $rm)
                                            <span class="rounded-full bg-chip px-2 py-0.5 text-[10.5px] font-medium text-wine-dark">{{ $rm->name }}</span>
                                        @endforeach
                                        @if ($pkg->rosterMembers->count() > 4)
                                            <span class="text-[10.5px] text-muted">+{{ $pkg->rosterMembers->count() - 4 }} more</span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Card Footer: Pricing & Actions --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/70 bg-[#fcf7f5] px-5 py-3.5">
                            <div>
                                <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-muted">Package Rate</span>
                                <div class="flex items-baseline gap-1.5">
                                    <strong class="font-serif text-[21px] font-semibold text-wine-dark">LKR {{ number_format((float) $pkg->price) }}</strong>
                                    <span class="text-[11px] text-muted">/ Event</span>
                                </div>
                                @if ($pkg->overtime_rate !== null)
                                    <span class="block text-[10.5px] text-muted">+ LKR {{ number_format((float) $pkg->overtime_rate) }}/hr OT Rate</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                @if ($pkg->is_archived)
                                    <form method="POST" action="{{ route('vendor.services.packages.restore', $pkg) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-ws.btn type="submit" variant="soft" size="sm" icon="rotate">Restore</x-ws.btn>
                                    </form>
                                @else
                                    <button type="button" data-view-service-package="{{ json_encode($pkgPayload) }}"
                                            class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5 text-[11.5px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark cursor-pointer" title="View details">
                                        <x-ws.icon name="eye" :size="14" />
                                    </button>
                                    <button type="button" data-configure-setlist="{{ json_encode($pkgPayload) }}"
                                            class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark cursor-pointer">
                                        {{ $pkg->service_category === 'mc_toastmaster' ? 'Run of Show' : 'Configure Setlist' }}
                                        @if (count($setlistItems) > 0)
                                            <span class="ml-1.5 rounded-full bg-chip px-1.5 text-[10px] text-wine-dark">{{ count($setlistItems) }}</span>
                                        @endif
                                    </button>
                                    <button type="button" data-edit-service-package="{{ json_encode($pkgPayload) }}"
                                            class="inline-flex h-8 items-center rounded-lg bg-wine px-3 text-[11.5px] font-semibold text-white transition hover:bg-wine-hover cursor-pointer">
                                        Edit Package
                                    </button>
                                    <form method="POST" action="{{ route('vendor.services.packages.status', $pkg) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="package_status" value="{{ $effStatus === 'active' ? 'inactive' : 'active' }}">
                                        <button type="submit" title="{{ $effStatus === 'active' ? 'Pause package' : 'Activate package' }}"
                                                class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2 text-[11px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark cursor-pointer">
                                            {{ $effStatus === 'active' ? 'Pause' : 'Activate' }}
                                        </button>
                                    </form>
                                    <button type="button" data-delete-service-package="{{ json_encode(['name' => $pkg->name, 'url' => route('vendor.services.packages.destroy', $pkg)]) }}"
                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3262f]/40 hover:bg-[#fde3e3]/60 hover:text-[#b3262f] cursor-pointer" title="Archive or delete" aria-label="Archive or delete {{ $pkg->name }}">
                                        <x-ws.icon name="trash" :size="13" />
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    {{-- ================================================================
         SECTION 2: CONTRACTED LEAD PERFORMERS & BACKUP ROSTER
         ================================================================ --}}
    <section id="roster-section" aria-labelledby="roster-heading" class="space-y-4">
        <x-ws.card class="overflow-hidden">
            <div class="flex flex-col justify-between gap-3 border-b border-line/70 p-5 lg:flex-row lg:items-center">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[.12em] text-wine">Personnel &amp; Standby Matrix</p>
                    <div class="mt-0.5 flex flex-wrap items-center gap-2.5">
                        <h2 id="roster-heading" class="font-serif text-[22px] font-semibold text-ink">
                            {{ ! empty($rosterFilters['show_archived']) ? 'Archived Roster Members' : 'Contracted Lead Performers & Backup Roster' }}
                        </h2>
                        @if ($archivedRosterCount > 0 || ! empty($rosterFilters['show_archived']))
                            <a href="{{ $buildSvcUrl(['show_archived_roster' => ! empty($rosterFilters['show_archived']) ? null : '1']) }}#roster-section"
                               class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition {{ ! empty($rosterFilters['show_archived']) ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-bg-soft text-muted hover:text-wine-dark' }}">
                                {{ ! empty($rosterFilters['show_archived']) ? 'Back to active' : 'Archived ('.$archivedRosterCount.')' }}
                            </a>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.btn variant="outline" size="sm" icon="calendar-check" data-open-modal="eventAssignmentModal">
                        Assign to Event
                    </x-ws.btn>
                    <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="rosterMemberModal">
                        Add Artiste
                    </x-ws.btn>
                </div>
            </div>

            {{-- Roster Filter Toolbar --}}
            <form method="GET" action="{{ route('vendor.services') }}#roster-section" class="border-b border-line/60 bg-bg-soft/45 px-5 py-3">
                @if (! empty($rosterFilters['show_archived'])) <input type="hidden" name="show_archived_roster" value="1"> @endif
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-[minmax(0,1.5fr)_minmax(0,.7fr)_minmax(0,.8fr)_auto]">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-2">
                            <x-ws.icon name="search" :size="14" />
                        </span>
                        <label for="roster-search" class="sr-only">Search artistes and crew</label>
                        <input id="roster-search" type="search" name="roster_q" value="{{ $rosterFilters['q'] }}" placeholder="Search by name, discipline, credentials, or event..."
                               class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[12px] text-ink outline-none focus:border-wine">
                    </div>

                    <select name="roster_type" onchange="this.form.submit()" aria-label="Filter roster role type"
                            class="h-9 rounded-lg border border-line bg-white px-3 text-[12px] font-medium text-ink outline-none focus:border-wine">
                        <option value="all" @selected($rosterFilters['type'] === 'all')>All roles</option>
                        @foreach ($memberTypes as $tKey => $tLabel)
                            <option value="{{ $tKey }}" @selected($rosterFilters['type'] === $tKey)>{{ $tLabel }}</option>
                        @endforeach
                    </select>

                    <select name="roster_status" onchange="this.form.submit()" aria-label="Filter roster availability"
                            class="h-9 rounded-lg border border-line bg-white px-3 text-[12px] font-medium text-ink outline-none focus:border-wine">
                        <option value="all" @selected($rosterFilters['status'] === 'all')>All availability</option>
                        @foreach ($availabilityStatuses as $aKey => $aLabel)
                            <option value="{{ $aKey }}" @selected($rosterFilters['status'] === $aKey)>{{ $aLabel }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-wine-dark hover:bg-chip cursor-pointer">
                        Apply
                    </button>
                </div>
            </form>

            @if ($rosterMembers->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="font-serif text-[18px] font-semibold text-ink">
                        {{ $allActiveRoster->isEmpty() ? 'No artistes or crew members added yet' : 'No roster members match your filters' }}
                    </p>
                    <p class="mt-1 text-[12px] text-muted">Add lead performers, vocalists, drummers, MCs, and audio engineers to track event availability and backups.</p>
                    <div class="mt-4">
                        <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="rosterMemberModal">Add Artiste to Roster</x-ws.btn>
                    </div>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[920px] border-collapse text-left">
                        <thead>
                            <tr class="border-b border-line/80 bg-[#fcf7f5] text-[10.5px] font-bold uppercase tracking-wider text-muted">
                                <th class="py-3 pl-5 pr-3">Artiste &amp; Primary Discipline</th>
                                <th class="px-3 py-3">Experience &amp; Credentials</th>
                                <th class="px-3 py-3">Assigned Event &amp; Schedule</th>
                                <th class="px-3 py-3">Availability</th>
                                <th class="px-3 py-3">Designated Backup</th>
                                <th class="py-3 pl-3 pr-5 text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line/60 text-[12.5px]">
                            @foreach ($rosterMembers as $member)
                                @php
                                    $activeAssignments = $member->eventPerformances
                                        ->filter(fn ($ep) => $ep->status !== 'replaced' && $ep->eventAssignment && $ep->eventAssignment->status !== 'cancelled')
                                        ->sortBy(fn ($ep) => $ep->eventAssignment?->event_date?->timestamp ?? PHP_INT_MAX)
                                        ->values();
                                    $nextPerf = $activeAssignments->first();
                                    $nextEv = $nextPerf?->eventAssignment;
                                    $backupObj = $nextPerf?->backupMember ?? $member->defaultBackup;

                                    $availTone = match ($member->availability_status) {
                                        'available', 'confirmed' => 'green',
                                        'assigned', 'on_standby' => 'gold',
                                        default => 'red',
                                    };

                                    $memberPayload = [
                                        'id' => $member->id,
                                        'name' => $member->name,
                                        'primary_discipline' => $member->primary_discipline,
                                        'member_type' => $member->member_type,
                                        'experience_years' => (int) $member->experience_years,
                                        'credentials' => $member->credentials ?? '',
                                        'email' => $member->email ?? '',
                                        'phone' => $member->phone ?? '',
                                        'availability_status' => $member->availability_status,
                                        'default_backup_member_id' => $member->default_backup_member_id ?? '',
                                        'package_ids' => $member->packages->pluck('id')->all(),
                                        'update_url' => route('vendor.services.roster.update', $member),
                                    ];

                                    $schedulePayload = [
                                        'name' => $member->name,
                                        'discipline' => $member->primary_discipline,
                                        'availability' => $member->availabilityLabel(),
                                        'backup' => $member->defaultBackup?->name ?? 'None assigned',
                                        'events' => $member->eventPerformances->map(fn ($ep) => [
                                            'event_name' => $ep->eventAssignment?->event_name ?? 'Event',
                                            'reference' => $ep->eventAssignment?->booking_reference ?? '',
                                            'venue' => $ep->eventAssignment?->venue ?? '',
                                            'date' => $ep->eventAssignment?->event_date?->format('d M Y') ?? '',
                                            'time' => ($ep->eventAssignment?->start_time ?? '').' – '.($ep->eventAssignment?->end_time ?? ''),
                                            'status' => $ep->statusLabel(),
                                            'backup' => $ep->backupMember?->name,
                                            'replacement_reason' => $ep->replacement_reason,
                                        ])->values()->all(),
                                    ];
                                @endphp
                                <tr class="transition hover:bg-bg-soft/45">
                                    <td class="py-3.5 pl-5 pr-3">
                                        <div class="flex items-center gap-3">
                                            <img
                                                src="{{ $member->photo_url }}"
                                                alt="{{ $member->name }}"
                                                onerror="this.onerror=null;this.src='{{ asset('images/services/artiste-kandyan-master.webp') }}';"
                                                class="size-10 shrink-0 rounded-full border border-line object-cover"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                            <div class="min-w-0">
                                                <p class="font-semibold text-ink">{{ $member->name }}</p>
                                                <p class="truncate text-[11px] text-muted">{{ $member->primary_discipline }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        <p class="font-semibold text-ink">{{ $member->experience_years }}+ Years Experience</p>
                                        <p class="max-w-[230px] truncate text-[11px] text-muted">{{ $member->credentials ?: $member->memberTypeLabel() }}</p>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($nextEv)
                                            <p class="font-semibold text-ink">{{ $nextEv->venue ?: $nextEv->event_name }}</p>
                                            <p class="text-[11px] text-muted">
                                                {{ $nextEv->event_date?->format('d M Y') }} &bull; {{ $nextEv->start_time }}&ndash;{{ $nextEv->end_time }}
                                            </p>
                                        @else
                                            <p class="font-medium text-muted">Unassigned</p>
                                            <p class="text-[11px] text-muted-2">Open for booking</p>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <x-ws.badge :tone="$availTone" dot class="normal-case text-[10.5px] px-2.5 py-1">
                                            {{ $member->availabilityLabel() }}
                                        </x-ws.badge>
                                    </td>
                                    <td class="px-3 py-3.5">
                                        @if ($backupObj)
                                            <p class="font-medium text-ink">{{ $backupObj->name }}</p>
                                            <p class="text-[11px] text-muted">{{ $backupObj->availabilityLabel() }}</p>
                                        @else
                                            <span class="text-[11.5px] text-muted-2">Not assigned</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                        @if ($member->is_archived)
                                            <form method="POST" action="{{ route('vendor.services.roster.restore', $member) }}" class="inline-block">
                                                @csrf
                                                @method('PATCH')
                                                <x-ws.btn type="submit" variant="soft" size="sm" icon="rotate">Restore</x-ws.btn>
                                            </form>
                                        @else
                                            <div class="inline-flex items-center gap-1">
                                                <button type="button" data-view-roster-schedule="{{ json_encode($schedulePayload) }}" title="View schedule"
                                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted hover:border-wine/40 hover:text-wine-dark cursor-pointer">
                                                    <x-ws.icon name="calendar" :size="14" />
                                                </button>
                                                <button type="button" data-edit-roster="{{ json_encode($memberPayload) }}" title="Edit performer"
                                                        class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted hover:border-wine/40 hover:text-wine-dark cursor-pointer">
                                                    <x-ws.icon name="edit" :size="14" />
                                                </button>
                                                @if ($nextPerf)
                                                    <button type="button"
                                                            data-replace-performer="{{ json_encode(['member_name' => $member->name, 'event_name' => $nextEv->event_name, 'date' => $nextEv->event_date?->format('d M Y'), 'backup_id' => $backupObj?->id, 'url' => route('vendor.services.performers.replace', $nextPerf)]) }}"
                                                            title="Replace performer with standby backup"
                                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted hover:border-wine/40 hover:text-wine-dark cursor-pointer">
                                                        <x-ws.icon name="rotate" :size="14" />
                                                    </button>
                                                @endif
                                                <form method="POST" action="{{ route('vendor.services.roster.destroy', $member) }}" onsubmit="return confirm('Archive or remove {{ $member->name }} from active roster?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" title="Archive roster member"
                                                            class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted hover:border-[#b3262f]/40 hover:text-[#b3262f] cursor-pointer">
                                                        <x-ws.icon name="trash" :size="13" />
                                                    </button>
                                                </form>
                                            </div>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ws.card>

        {{-- Scheduled Event Assignments, Pricing/Overtime & Backup Replacement History --}}
        @if ($eventAssignments->isNotEmpty())
            <x-ws.card class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-serif text-[18px] font-semibold text-ink">Scheduled Event Assignments &amp; Backup Coverage</h3>
                        <p class="text-[11.5px] text-muted">Booked package prices, overtime fees, calendar synchronization, and verified performer replacements.</p>
                    </div>
                    <x-ws.btn variant="outline" size="sm" icon="plus" data-open-modal="eventAssignmentModal">New Event Assignment</x-ws.btn>
                </div>

                <div class="mt-4 divide-y divide-line/70">
                    @foreach ($eventAssignments as $ev)
                        @php
                            $evTone = match ($ev->status) {
                                'confirmed', 'completed' => 'green',
                                'cancelled' => 'red',
                                default => 'gold',
                            };
                        @endphp
                        <div class="flex flex-col justify-between gap-3 py-3.5 lg:flex-row lg:items-center">
                            <div class="min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded bg-bg-soft px-2 py-0.5 font-mono text-[10.5px] font-semibold text-wine-dark">{{ $ev->booking_reference }}</span>
                                    <strong class="text-[13.5px] font-semibold text-ink">{{ $ev->event_name }}</strong>
                                    <x-ws.badge :tone="$evTone" class="normal-case text-[10px]">{{ $ev->statusLabel() }}</x-ws.badge>
                                </div>
                                <p class="text-[11.5px] text-muted">
                                    {{ $ev->event_date?->format('d M Y') }} ({{ $ev->start_time }}&ndash;{{ $ev->end_time }})
                                    @if ($ev->venue) &bull; {{ $ev->venue }} @endif
                                    @if ($ev->booked_package_name) &bull; Package: <strong class="text-ink">{{ $ev->booked_package_name }}</strong> @endif
                                </p>
                                <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                                    @foreach ($ev->performers as $ep)
                                        @if ($ep->status === 'replaced')
                                            <span class="rounded-full border border-line bg-bg-soft px-2 py-0.5 text-[10.5px] text-muted line-through">
                                                {{ $ep->member?->name }} (Replaced)
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-full border border-line bg-white px-2.5 py-0.5 text-[10.5px] font-medium text-ink">
                                                {{ $ep->member?->name }}
                                                @if ($ep->replacedMember)
                                                    <span class="text-[#2f7544]">(sub for {{ $ep->replacedMember->name }})</span>
                                                @endif
                                                @if ($ep->backupMember)
                                                    <span class="text-muted">&bull; Backup: {{ $ep->backupMember->name }}</span>
                                                @endif
                                                @if ($ev->status !== 'cancelled')
                                                    <button type="button"
                                                            data-replace-performer="{{ json_encode(['member_name' => $ep->member?->name, 'event_name' => $ev->event_name, 'date' => $ev->event_date?->format('d M Y'), 'backup_id' => $ep->backup_member_id, 'url' => route('vendor.services.performers.replace', $ep)]) }}"
                                                            class="ml-1 font-semibold text-wine-dark hover:underline cursor-pointer">
                                                        Replace
                                                    </button>
                                                @endif
                                            </span>
                                        @endif
                                    @endforeach
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 lg:text-right">
                                <div>
                                    <p class="font-serif text-[16px] font-semibold text-wine-dark">LKR {{ number_format((float) $ev->total_price) }}</p>
                                    <p class="text-[10.5px] text-muted">
                                        Base LKR {{ number_format((float) $ev->booked_package_price) }}
                                        @if ((float) $ev->overtime_total > 0)
                                            + OT LKR {{ number_format((float) $ev->overtime_total) }} ({{ (float) $ev->overtime_hours }}h)
                                        @endif
                                    </p>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    @if ($ev->status !== 'confirmed' && $ev->status !== 'cancelled')
                                        <form method="POST" action="{{ route('vendor.services.assignments.status', $ev) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="confirmed">
                                            <x-ws.btn type="submit" variant="primary" size="sm">Confirm</x-ws.btn>
                                        </form>
                                    @endif
                                    @if ($ev->status !== 'cancelled')
                                        <form method="POST" action="{{ route('vendor.services.assignments.status', $ev) }}" onsubmit="return confirm('Cancel event assignment {{ $ev->booking_reference }}?');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelled">
                                            <x-ws.btn type="submit" variant="outline" size="sm">Cancel</x-ws.btn>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ws.card>
        @endif
    </section>

    {{-- ================================================================
         SECTION 3: TECHNICAL REQUIREMENTS MANAGEMENT (3-Column Grid)
         Stage & Green Room | Audio Patch & RF List | Poruwa & Nekath Schedule
         ================================================================ --}}
    <section id="technical-section" aria-labelledby="technical-heading" class="space-y-4">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
            <div>
                <h2 id="technical-heading" class="font-serif text-[22px] font-semibold text-ink">Technical Requirements &amp; Ceremony Protocol</h2>
                <p class="text-[12px] text-muted">Configure stage specs, audio patch channels, and Poruwa / Nekath cues for your default rider, individual packages, or booked events.</p>
            </div>

            <form method="GET" action="{{ route('vendor.services') }}#technical-section" class="flex items-center gap-2">
                <label for="tech-scope-select" class="text-[11.5px] font-semibold text-muted">Scope:</label>
                <select id="tech-scope-select" name="tech_scope" onchange="this.form.submit()"
                        class="h-9 rounded-lg border border-line bg-white px-3 text-[12px] font-semibold text-ink outline-none focus:border-wine">
                    <option value="default" @selected($techScope === 'default')>Vendor Standard Rider (Default)</option>
                    @foreach ($allActivePackages as $pkgOpt)
                        <option value="package:{{ $pkgOpt->id }}" @selected($techScope === 'package:'.$pkgOpt->id)>Package: {{ $pkgOpt->name }}</option>
                    @endforeach
                    @foreach ($eventAssignments as $evOpt)
                        <option value="event:{{ $evOpt->id }}" @selected($techScope === 'event:'.$evOpt->id)>Event: {{ $evOpt->booking_reference }} — {{ $evOpt->event_name }}</option>
                    @endforeach
                </select>
                <a href="{{ route('vendor.services.export-rider', ['format' => 'csv', 'tech_scope' => $techScope]) }}"
                   class="inline-flex h-9 items-center rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-wine-dark hover:bg-bg-soft">
                    CSV
                </a>
            </form>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">
            {{-- CARD 1: Stage & Green Room Requirements --}}
            <x-ws.card class="flex flex-col justify-between p-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="inline-flex items-center gap-2 font-serif text-[17px] font-semibold text-ink">
                            <x-ws.icon name="building" :size="16" class="text-wine" />
                            Stage &amp; Green Room Specs
                        </h3>
                        <button type="button" data-open-modal="techReqModal" class="text-[11.5px] font-semibold text-wine-dark hover:underline cursor-pointer">
                            Edit
                        </button>
                    </div>

                    @if ($technicalRequirement)
                        <dl class="mt-4 space-y-2.5 text-[12px]">
                            <div class="flex items-start gap-2">
                                <x-ws.icon name="check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                <div><dt class="inline font-semibold text-ink">Stage Dimensions:</dt> <dd class="inline text-muted">{{ $technicalRequirement->stage_dimensions ?: 'Not specified' }}</dd></div>
                            </div>
                            <div class="flex items-start gap-2">
                                <x-ws.icon name="check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                <div><dt class="inline font-semibold text-ink">Electrical Power:</dt> <dd class="inline text-muted">{{ $technicalRequirement->power_requirements ?: 'Not specified' }}</dd></div>
                            </div>
                            <div class="flex items-start gap-2">
                                <x-ws.icon name="check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                <div><dt class="inline font-semibold text-ink">Dressing Room:</dt> <dd class="inline text-muted">{{ $technicalRequirement->dressing_room_requirements ?: 'Not specified' }}</dd></div>
                            </div>
                            <div class="flex items-start gap-2">
                                <x-ws.icon name="check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                <div><dt class="inline font-semibold text-ink">Green Room:</dt> <dd class="inline text-muted">{{ $technicalRequirement->green_room_facilities ?: 'Not specified' }}</dd></div>
                            </div>
                            <div class="flex items-start gap-2">
                                <x-ws.icon name="check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                <div><dt class="inline font-semibold text-ink">Hospitality:</dt> <dd class="inline text-muted">{{ $technicalRequirement->hospitality_requirements ?: 'Not specified' }}</dd></div>
                            </div>
                        </dl>
                    @else
                        <p class="mt-4 rounded-xl border border-dashed border-line bg-bg-soft/45 p-4 text-[12px] text-muted">
                            No stage or green room requirements saved for <strong>{{ $techScopeLabel }}</strong> yet.
                        </p>
                    @endif
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-line/70 pt-3 text-[11.5px]">
                    <span class="text-muted">Venue Approval</span>
                    <span class="font-semibold text-wine-dark">{{ $technicalRequirement?->approvalLabel() ?? 'Pending Venue Review' }}</span>
                </div>
            </x-ws.card>

            {{-- CARD 2: Audio Patch & RF Channel List --}}
            <x-ws.card class="flex flex-col justify-between p-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="inline-flex items-center gap-2 font-serif text-[17px] font-semibold text-ink">
                            <x-ws.icon name="music" :size="16" class="text-wine" />
                            Audio Patch &amp; RF Channel List
                        </h3>
                        <button type="button" data-open-modal="audioChannelModal" class="text-[11.5px] font-semibold text-wine-dark hover:underline cursor-pointer">
                            + Add
                        </button>
                    </div>

                    @if ($audioChannels->isEmpty())
                        <p class="mt-4 rounded-xl border border-dashed border-line bg-bg-soft/45 p-4 text-[12px] text-muted">
                            No audio patch or RF channels recorded for this scope yet.
                        </p>
                    @else
                        <div class="mt-3.5 space-y-2 text-[12px]">
                            @foreach ($audioChannels as $ch)
                                @php
                                    $chPayload = [
                                        'channel_number' => $ch->channel_number,
                                        'instrument_source' => $ch->instrument_source,
                                        'microphone_requirement' => $ch->microphone_requirement,
                                        'wireless_rf_details' => $ch->wireless_rf_details ?? '',
                                        'monitor_mix' => $ch->monitor_mix ?? '',
                                        'technical_notes' => $ch->technical_notes ?? '',
                                        'update_url' => route('vendor.services.audio.update', $ch),
                                    ];
                                @endphp
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-line/70 bg-bg-soft/50 px-3 py-2">
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-md bg-wine-dark font-mono text-[10.5px] font-bold text-white">
                                            {{ str_pad((string) $ch->channel_number, 2, '0', STR_PAD_LEFT) }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold text-ink">{{ $ch->instrument_source }}</p>
                                            <p class="truncate text-[10.5px] text-muted">
                                                {{ $ch->microphone_requirement }}
                                                @if ($ch->wireless_rf_details) &bull; {{ $ch->wireless_rf_details }} @endif
                                            </p>
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <button type="button" data-edit-audio="{{ json_encode($chPayload) }}" class="p-1 text-muted hover:text-wine-dark cursor-pointer" title="Edit channel">
                                            <x-ws.icon name="edit" :size="12" />
                                        </button>
                                        <form method="POST" action="{{ route('vendor.services.audio.destroy', $ch) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tech_scope" value="{{ $techScope }}">
                                            <button type="submit" class="p-1 text-muted hover:text-[#b3262f] cursor-pointer" title="Delete channel">
                                                <x-ws.icon name="trash" :size="12" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-line/70 pt-3 text-[11.5px]">
                    <span class="text-muted">Configured Channels</span>
                    <span class="font-semibold text-ink">{{ $audioChannels->count() }} {{ $audioChannels->count() === 1 ? 'Channel' : 'Channels' }}</span>
                </div>
            </x-ws.card>

            {{-- CARD 3: Poruwa & Nekath Performance Schedule --}}
            <x-ws.card class="flex flex-col justify-between p-5">
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="inline-flex items-center gap-2 font-serif text-[17px] font-semibold text-ink">
                            <x-ws.icon name="clock" :size="16" class="text-wine" />
                            Poruwa &amp; Nekath Schedule
                        </h3>
                        <button type="button" data-open-modal="scheduleCueModal" class="text-[11.5px] font-semibold text-wine-dark hover:underline cursor-pointer">
                            + Add Cue
                        </button>
                    </div>

                    @if ($scheduleCues->isEmpty())
                        <p class="mt-4 rounded-xl border border-dashed border-line bg-bg-soft/45 p-4 text-[12px] text-muted">
                            No ceremony cues recorded for this scope yet. Add Poruwa, Magul Bera, or Jayamangala Gatha timings.
                        </p>
                    @else
                        <div class="mt-3.5 space-y-2.5 text-[12px]">
                            @foreach ($scheduleCues as $cue)
                                @php
                                    $cuePayload = [
                                        'sequence_order' => $cue->sequence_order,
                                        'timing_label' => $cue->timing_label,
                                        'cue_title' => $cue->cue_title,
                                        'cue_category' => $cue->cue_category,
                                        'instructions' => $cue->instructions ?? '',
                                        'update_url' => route('vendor.services.schedules.update', $cue),
                                    ];
                                @endphp
                                <div class="flex items-start justify-between gap-2 rounded-lg border border-line/70 bg-bg-soft/50 px-3 py-2.5">
                                    <div class="flex items-start gap-2.5 min-w-0">
                                        <span class="mt-0.5 shrink-0 rounded-full bg-wine px-2 py-0.5 font-mono text-[10px] font-bold text-white">
                                            {{ $cue->timing_label }}
                                        </span>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink">{{ $cue->cue_title }}</p>
                                            @if ($cue->instructions)
                                                <p class="mt-0.5 text-[11px] text-muted">{{ $cue->instructions }}</p>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="flex shrink-0 items-center gap-1">
                                        <button type="button" data-edit-cue="{{ json_encode($cuePayload) }}" class="p-1 text-muted hover:text-wine-dark cursor-pointer" title="Edit cue">
                                            <x-ws.icon name="edit" :size="12" />
                                        </button>
                                        <form method="POST" action="{{ route('vendor.services.schedules.destroy', $cue) }}">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="tech_scope" value="{{ $techScope }}">
                                            <button type="submit" class="p-1 text-muted hover:text-[#b3262f] cursor-pointer" title="Delete cue">
                                                <x-ws.icon name="trash" :size="12" />
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="mt-4 flex items-center justify-between border-t border-line/70 pt-3 text-[11.5px]">
                    <span class="text-muted">Scheduled Cues</span>
                    <span class="font-semibold text-ink">{{ $scheduleCues->count() }} {{ $scheduleCues->count() === 1 ? 'Cue' : 'Cues' }}</span>
                </div>
            </x-ws.card>
        </div>
    </section>
</div>

@include('vendor.services.partials.modals')
@endsection

@push('scripts')
<script>
    (function () {
        var modals = Array.prototype.slice.call(document.querySelectorAll('[role="dialog"]'));

        function openModal(id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.classList.remove('hidden');
            el.classList.add('flex');
            document.body.classList.add('overflow-hidden');
        }

        function closeAllModals() {
            modals.forEach(function (el) {
                el.classList.add('hidden');
                el.classList.remove('flex');
            });
            document.body.classList.remove('overflow-hidden');
        }

        document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = btn.getAttribute('data-open-modal');
                if (target === 'servicePackageModal') resetPackageForm();
                if (target === 'rosterMemberModal') resetRosterForm();
                if (target === 'audioChannelModal') resetAudioForm();
                if (target === 'scheduleCueModal') resetCueForm();
                openModal(target);
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeAllModals);
        });
        modals.forEach(function (modal) {
            modal.addEventListener('click', function (e) { if (e.target === modal) closeAllModals(); });
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAllModals(); });

        // ---------- Service Package Create / Edit ----------
        var pkgForm = document.getElementById('servicePackageForm');
        var pkgMethod = document.getElementById('svcPkgFormMethod');
        var pkgTitle = document.getElementById('svcPkgModalTitle');
        var pkgSubmit = document.getElementById('svcPkgFormSubmit');
        var storePkgUrl = pkgForm ? pkgForm.getAttribute('action') : '';

        function resetPackageForm() {
            if (!pkgForm) return;
            pkgForm.reset();
            pkgForm.setAttribute('action', storePkgUrl);
            if (pkgMethod) pkgMethod.value = 'POST';
            if (pkgTitle) pkgTitle.textContent = 'Create New Service Package';
            if (pkgSubmit) pkgSubmit.textContent = 'Save Package';
            document.querySelectorAll('[data-spkg-roster-cb]').forEach(function (cb) { cb.checked = false; });
        }

        document.querySelectorAll('[data-edit-service-package]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-edit-service-package') || '{}'); } catch (e) { return; }
                if (!pkgForm || !d.update_url) return;

                pkgForm.setAttribute('action', d.update_url);
                if (pkgMethod) pkgMethod.value = 'PUT';
                if (pkgTitle) pkgTitle.textContent = 'Edit Performance Package';
                if (pkgSubmit) pkgSubmit.textContent = 'Update Package';

                var map = {
                    'spkg-name': d.name,
                    'spkg-category': d.service_category,
                    'spkg-status': d.package_status,
                    'spkg-summary': d.short_summary,
                    'spkg-artistes': d.artistes_count,
                    'spkg-crew': d.crew_count,
                    'spkg-duration-hours': d.duration_hours,
                    'spkg-duration-label': d.duration_label,
                    'spkg-repertoire': d.repertoire_type,
                    'spkg-price': d.price,
                    'spkg-overtime': d.overtime_rate,
                    'spkg-equipment': d.included_equipment_text
                };
                Object.keys(map).forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.value = map[id] != null ? map[id] : '';
                });

                var assigned = Array.isArray(d.roster_member_ids) ? d.roster_member_ids.map(String) : [];
                document.querySelectorAll('[data-spkg-roster-cb]').forEach(function (cb) {
                    cb.checked = assigned.indexOf(String(cb.value)) !== -1;
                });

                openModal('servicePackageModal');
            });
        });

        // ---------- View Package Details ----------
        document.querySelectorAll('[data-view-service-package]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-view-service-package') || '{}'); } catch (e) { return; }
                var setText = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = v; };
                var img = document.getElementById('viewSpkgImage');
                if (img) { img.src = d.image_url || ''; img.alt = d.name || ''; }
                setText('viewSpkgCategory', d.service_category_label || '');
                setText('viewSpkgTitle', d.name || 'Package Details');
                setText('viewSpkgCast', (d.artistes_count || 1) + ' Artistes + ' + (d.crew_count || 0) + ' Crew');
                setText('viewSpkgDuration', d.duration_label || (d.duration_hours ? d.duration_hours + ' hrs' : 'Flexible'));
                setText('viewSpkgPrice', 'LKR ' + Number(d.price || 0).toLocaleString('en-US'));
                setText('viewSpkgSummary', d.short_summary || '');

                var gearEl = document.getElementById('viewSpkgGear');
                if (gearEl) {
                    gearEl.innerHTML = '';
                    (d.included_equipment || []).forEach(function (g) {
                        var s = document.createElement('span');
                        s.className = 'rounded-md border border-line bg-bg-soft px-2.5 py-1 text-[11px] font-medium text-ink';
                        s.textContent = g;
                        gearEl.appendChild(s);
                    });
                    if ((d.included_equipment || []).length === 0) {
                        gearEl.textContent = 'No specific gear listed.';
                    }
                }

                var setlistEl = document.getElementById('viewSpkgSetlist');
                if (setlistEl) {
                    setlistEl.innerHTML = '';
                    (d.setlist || []).forEach(function (c) {
                        var li = document.createElement('li');
                        li.className = 'rounded-lg border border-line/70 bg-bg-soft/45 px-3 py-2';
                        var b = document.createElement('strong');
                        b.className = 'text-ink';
                        b.textContent = (c.cue_time ? '[' + c.cue_time + '] ' : '') + (c.title || '');
                        li.appendChild(b);
                        if (c.duration || c.notes) {
                            var sub = document.createElement('span');
                            sub.className = 'ml-1.5 text-[11px] text-muted';
                            sub.textContent = [c.duration, c.notes].filter(Boolean).join(' • ');
                            li.appendChild(sub);
                        }
                        setlistEl.appendChild(li);
                    });
                    if ((d.setlist || []).length === 0) {
                        var emptyLi = document.createElement('li');
                        emptyLi.className = 'text-muted';
                        emptyLi.textContent = 'No setlist cues configured yet.';
                        setlistEl.appendChild(emptyLi);
                    }
                }
                openModal('viewServicePackageModal');
            });
        });

        // ---------- Configure Setlist / Run of Show ----------
        var setlistForm = document.getElementById('setlistForm');
        var setlistTitle = document.getElementById('setlistModalTitle');
        var setlistRows = document.getElementById('setlistRows');
        var addSetlistBtn = document.getElementById('addSetlistRowBtn');

        function createSetlistRow(idx, data) {
            var row = document.createElement('div');
            row.className = 'grid grid-cols-1 gap-2 rounded-lg border border-line/80 bg-bg-soft/45 p-2.5 sm:grid-cols-[90px_minmax(0,1fr)_90px_auto]';
            row.setAttribute('data-setlist-row', '1');

            var cueInp = document.createElement('input');
            cueInp.type = 'text'; cueInp.name = 'items[' + idx + '][cue_time]'; cueInp.placeholder = '08:30';
            cueInp.value = (data && data.cue_time) ? data.cue_time : '';
            cueInp.className = 'h-9 rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine';

            var titleInp = document.createElement('input');
            titleInp.type = 'text'; titleInp.name = 'items[' + idx + '][title]'; titleInp.placeholder = 'Cue / song / ritual title';
            titleInp.required = true; titleInp.value = (data && data.title) ? data.title : '';
            titleInp.className = 'h-9 rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine';

            var durInp = document.createElement('input');
            durInp.type = 'text'; durInp.name = 'items[' + idx + '][duration]'; durInp.placeholder = '15 min';
            durInp.value = (data && data.duration) ? data.duration : '';
            durInp.className = 'h-9 rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine';

            var rmBtn = document.createElement('button');
            rmBtn.type = 'button'; rmBtn.textContent = '×';
            rmBtn.className = 'inline-flex size-9 items-center justify-center rounded-lg border border-line bg-white text-muted hover:text-[#b3262f] cursor-pointer';
            rmBtn.addEventListener('click', function () { row.remove(); reindexSetlist(); });

            row.appendChild(cueInp); row.appendChild(titleInp); row.appendChild(durInp); row.appendChild(rmBtn);
            return row;
        }

        function reindexSetlist() {
            if (!setlistRows) return;
            setlistRows.querySelectorAll('[data-setlist-row]').forEach(function (r, i) {
                var inputs = r.querySelectorAll('input');
                if (inputs[0]) inputs[0].name = 'items[' + i + '][cue_time]';
                if (inputs[1]) inputs[1].name = 'items[' + i + '][title]';
                if (inputs[2]) inputs[2].name = 'items[' + i + '][duration]';
            });
        }

        if (addSetlistBtn && setlistRows) {
            addSetlistBtn.addEventListener('click', function () {
                var count = setlistRows.querySelectorAll('[data-setlist-row]').length;
                setlistRows.appendChild(createSetlistRow(count, {}));
            });
        }

        document.querySelectorAll('[data-configure-setlist]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-configure-setlist') || '{}'); } catch (e) { return; }
                if (!setlistForm || !d.setlist_url) return;
                setlistForm.setAttribute('action', d.setlist_url);
                if (setlistTitle) setlistTitle.textContent = d.name || 'Configure Setlist';
                if (setlistRows) {
                    setlistRows.innerHTML = '';
                    var list = Array.isArray(d.setlist) && d.setlist.length > 0 ? d.setlist : [{ cue_time: '', title: '', duration: '' }];
                    list.forEach(function (item, idx) { setlistRows.appendChild(createSetlistRow(idx, item)); });
                }
                openModal('setlistModal');
            });
        });

        // ---------- Delete / Archive Package ----------
        var delPkgForm = document.getElementById('deleteServicePackageForm');
        var delPkgName = document.getElementById('delSpkgName');
        document.querySelectorAll('[data-delete-service-package]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-delete-service-package') || '{}'); } catch (e) { return; }
                if (delPkgForm && d.url) delPkgForm.setAttribute('action', d.url);
                if (delPkgName) delPkgName.textContent = d.name || 'this package';
                openModal('deleteServicePackageModal');
            });
        });

        // ---------- Roster Create / Edit ----------
        var rmForm = document.getElementById('rosterMemberForm');
        var rmMethod = document.getElementById('rosterFormMethod');
        var rmTitle = document.getElementById('rosterModalTitle');
        var rmSubmit = document.getElementById('rosterFormSubmit');
        var storeRmUrl = rmForm ? rmForm.getAttribute('action') : '';

        function resetRosterForm() {
            if (!rmForm) return;
            rmForm.reset();
            rmForm.setAttribute('action', storeRmUrl);
            if (rmMethod) rmMethod.value = 'POST';
            if (rmTitle) rmTitle.textContent = 'Add Artiste to Roster';
            if (rmSubmit) rmSubmit.textContent = 'Save Artiste';
            document.querySelectorAll('[data-rm-pkg-cb]').forEach(function (cb) { cb.checked = false; });
        }

        document.querySelectorAll('[data-edit-roster]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-edit-roster') || '{}'); } catch (e) { return; }
                if (!rmForm || !d.update_url) return;
                rmForm.setAttribute('action', d.update_url);
                if (rmMethod) rmMethod.value = 'PUT';
                if (rmTitle) rmTitle.textContent = 'Edit Roster Member';
                if (rmSubmit) rmSubmit.textContent = 'Update Profile';

                var map = {
                    'rm-name': d.name,
                    'rm-discipline': d.primary_discipline,
                    'rm-type': d.member_type,
                    'rm-exp': d.experience_years,
                    'rm-credentials': d.credentials,
                    'rm-status': d.availability_status,
                    'rm-backup': d.default_backup_member_id || '',
                    'rm-phone': d.phone,
                    'rm-email': d.email
                };
                Object.keys(map).forEach(function (id) {
                    var el = document.getElementById(id);
                    if (el) el.value = map[id] != null ? map[id] : '';
                });

                var assignedPkgs = Array.isArray(d.package_ids) ? d.package_ids.map(String) : [];
                document.querySelectorAll('[data-rm-pkg-cb]').forEach(function (cb) {
                    cb.checked = assignedPkgs.indexOf(String(cb.value)) !== -1;
                });

                openModal('rosterMemberModal');
            });
        });

        // ---------- View Roster Schedule ----------
        document.querySelectorAll('[data-view-roster-schedule]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-view-roster-schedule') || '{}'); } catch (e) { return; }
                var t = document.getElementById('rsModalTitle');
                var disc = document.getElementById('rsModalDiscipline');
                var meta = document.getElementById('rsModalMeta');
                var list = document.getElementById('rsModalList');
                if (t) t.textContent = d.name || 'Performer Schedule';
                if (disc) disc.textContent = d.discipline || '';
                if (meta) meta.textContent = 'Status: ' + (d.availability || '') + ' • Default Backup: ' + (d.backup || 'None');
                if (list) {
                    list.innerHTML = '';
                    var evs = Array.isArray(d.events) ? d.events : [];
                    if (evs.length === 0) {
                        var p = document.createElement('p');
                        p.className = 'rounded-lg border border-dashed border-line bg-bg-soft/45 p-4 text-center text-muted';
                        p.textContent = 'No events assigned to this performer yet.';
                        list.appendChild(p);
                    } else {
                        evs.forEach(function (ev) {
                            var card = document.createElement('div');
                            card.className = 'rounded-lg border border-line/80 bg-bg-soft/45 p-3';
                            var h = document.createElement('p');
                            h.className = 'font-semibold text-ink';
                            h.textContent = (ev.reference ? ev.reference + ' • ' : '') + (ev.event_name || '') + ' (' + (ev.status || '') + ')';
                            var sub = document.createElement('p');
                            sub.className = 'mt-0.5 text-[11.5px] text-muted';
                            sub.textContent = [ev.date, ev.time, ev.venue].filter(Boolean).join(' • ');
                            card.appendChild(h); card.appendChild(sub);
                            if (ev.replacement_reason) {
                                var r = document.createElement('p');
                                r.className = 'mt-1 text-[11px] text-wine-dark';
                                r.textContent = 'Note: ' + ev.replacement_reason;
                                card.appendChild(r);
                            }
                            list.appendChild(card);
                        });
                    }
                }
                openModal('rosterScheduleModal');
            });
        });

        // ---------- Event Performer Repeater ----------
        var evPerfWrap = document.getElementById('eventPerformerRows');
        var addEvPerfBtn = document.getElementById('addEventPerformerRowBtn');
        if (evPerfWrap && addEvPerfBtn) {
            function reindexEvPerf() {
                evPerfWrap.querySelectorAll('[data-ev-perf-row]').forEach(function (row, idx) {
                    var selects = row.querySelectorAll('select');
                    if (selects[0]) selects[0].name = 'performers[' + idx + '][member_id]';
                    if (selects[1]) selects[1].name = 'performers[' + idx + '][backup_member_id]';
                });
            }
            addEvPerfBtn.addEventListener('click', function () {
                var first = evPerfWrap.querySelector('[data-ev-perf-row]');
                if (!first) return;
                var clone = first.cloneNode(true);
                clone.querySelectorAll('select').forEach(function (s) { s.value = ''; });
                evPerfWrap.appendChild(clone);
                reindexEvPerf();
            });
            evPerfWrap.addEventListener('click', function (e) {
                var rm = e.target.closest('[data-remove-ev-row]');
                if (!rm) return;
                if (evPerfWrap.querySelectorAll('[data-ev-perf-row]').length <= 1) return;
                rm.closest('[data-ev-perf-row]').remove();
                reindexEvPerf();
            });
        }

        // ---------- Replace Performer ----------
        var repForm = document.getElementById('replacePerformerForm');
        var repMeta = document.getElementById('replacePerfMeta');
        var repSelect = document.getElementById('replace-member-select');
        document.querySelectorAll('[data-replace-performer]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-replace-performer') || '{}'); } catch (e) { return; }
                if (repForm && d.url) repForm.setAttribute('action', d.url);
                if (repMeta) repMeta.textContent = 'Replacing ' + (d.member_name || 'Performer') + ' for ' + (d.event_name || 'Event') + (d.date ? ' (' + d.date + ')' : '');
                if (repSelect) repSelect.value = d.backup_id ? String(d.backup_id) : '';
                openModal('replacePerformerModal');
            });
        });

        // ---------- Audio Channel & Schedule Cue Edit ----------
        var acForm = document.getElementById('audioChannelForm');
        var acMethod = document.getElementById('audioChMethod');
        var acTitle = document.getElementById('audioChModalTitle');
        var acStoreUrl = acForm ? acForm.getAttribute('action') : '';
        function resetAudioForm() {
            if (!acForm) return;
            acForm.reset(); acForm.setAttribute('action', acStoreUrl);
            if (acMethod) acMethod.value = 'POST';
            if (acTitle) acTitle.textContent = 'Add Audio Patch / RF Channel';
        }
        document.querySelectorAll('[data-edit-audio]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-edit-audio') || '{}'); } catch (e) { return; }
                if (!acForm || !d.update_url) return;
                acForm.setAttribute('action', d.update_url);
                if (acMethod) acMethod.value = 'PUT';
                if (acTitle) acTitle.textContent = 'Edit Audio Patch Channel';
                var m = { 'ac-num': d.channel_number, 'ac-source': d.instrument_source, 'ac-mic': d.microphone_requirement, 'ac-rf': d.wireless_rf_details, 'ac-mon': d.monitor_mix, 'ac-notes': d.technical_notes };
                Object.keys(m).forEach(function (id) { var el = document.getElementById(id); if (el) el.value = m[id] != null ? m[id] : ''; });
                openModal('audioChannelModal');
            });
        });

        var scForm = document.getElementById('scheduleCueForm');
        var scMethod = document.getElementById('schedCueMethod');
        var scTitle = document.getElementById('schedCueModalTitle');
        var scStoreUrl = scForm ? scForm.getAttribute('action') : '';
        function resetCueForm() {
            if (!scForm) return;
            scForm.reset(); scForm.setAttribute('action', scStoreUrl);
            if (scMethod) scMethod.value = 'POST';
            if (scTitle) scTitle.textContent = 'Add Poruwa & Nekath Cue';
        }
        document.querySelectorAll('[data-edit-cue]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = {};
                try { d = JSON.parse(btn.getAttribute('data-edit-cue') || '{}'); } catch (e) { return; }
                if (!scForm || !d.update_url) return;
                scForm.setAttribute('action', d.update_url);
                if (scMethod) scMethod.value = 'PUT';
                if (scTitle) scTitle.textContent = 'Edit Schedule Cue';
                var m = { 'sc-timing': d.timing_label, 'sc-cat': d.cue_category, 'sc-title': d.cue_title, 'sc-instr': d.instructions };
                Object.keys(m).forEach(function (id) { var el = document.getElementById(id); if (el) el.value = m[id] != null ? m[id] : ''; });
                openModal('scheduleCueModal');
            });
        });
    })();
</script>
@endpush
