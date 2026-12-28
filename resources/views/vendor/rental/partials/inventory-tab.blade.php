{{-- ================================================================
     TAB 1: INVENTORY — Compact KPIs, Date-Range Stock Table/Grid,
     Low-Stock Alert Banner, Pagination & Quick Actions
     ================================================================ --}}
@php
    $buildInvUrl = fn (array $overrides = []) => route('vendor.rental', array_merge([
        'tab' => 'inventory',
        'start_date' => $startDate,
        'end_date' => $endDate,
        'q' => $invFilters['q'] !== '' ? $invFilters['q'] : null,
        'category' => $invFilters['category'] !== 'all' ? $invFilters['category'] : null,
        'status' => $invFilters['status'] !== 'all' ? $invFilters['status'] : null,
        'sort' => $invFilters['sort'] !== 'name_asc' ? $invFilters['sort'] : null,
        'view' => $invFilters['view'] !== 'list' ? $invFilters['view'] : null,
        'show_archived' => ! empty($invFilters['show_archived']) ? '1' : null,
    ], $overrides));

    $nextSort = fn (string $asc, string $desc) => $invFilters['sort'] === $asc ? $desc : $asc;

    $isArchivedView = ! empty($invFilters['show_archived']);
    $activeKpi = $isArchivedView ? null : $invFilters['status'];
    $dateRangeFormatted = \Carbon\Carbon::parse($startDate)->format('d M').'–'.\Carbon\Carbon::parse($endDate)->format('d M Y');

    $kpiCards = [
        [
            'key' => 'all',
            'label' => 'Total units',
            'count' => $inventoryKpis['total_units'],
            'sublabel' => $inventoryKpis['total_types'].' '.($inventoryKpis['total_types'] === 1 ? 'type' : 'types'),
            'icon' => 'package',
            'icon_bg' => 'bg-[#f6e3e0] text-wine',
            'count_class' => 'text-ink',
            'url' => $buildInvUrl(['status' => null, 'show_archived' => null, 'page' => null]),
            'aria' => 'Show all active equipment ('.$inventoryKpis['total_units'].' total units)',
        ],
        [
            'key' => 'on_rent',
            'label' => 'On rent',
            'count' => $inventoryKpis['on_rent_units'],
            'sublabel' => 'in range',
            'icon' => 'calendar-check',
            'icon_bg' => 'bg-[#fdebc9] text-[#8a6410]',
            'count_class' => 'text-ink',
            'url' => $buildInvUrl(['status' => 'on_rent', 'show_archived' => null, 'page' => null]),
            'aria' => 'Filter equipment currently on rent ('.$inventoryKpis['on_rent_units'].' units in range)',
        ],
        [
            'key' => 'maintenance',
            'label' => 'Maintenance',
            'count' => $inventoryKpis['maintenance_units'],
            'sublabel' => 'unavailable',
            'icon' => 'wrench',
            'icon_bg' => 'bg-[#fde3e3] text-[#b3262f]',
            'count_class' => 'text-ink',
            'url' => $buildInvUrl(['status' => 'maintenance', 'show_archived' => null, 'page' => null]),
            'aria' => 'Filter equipment under maintenance ('.$inventoryKpis['maintenance_units'].' units unavailable)',
        ],
        [
            'key' => 'available',
            'label' => 'Available',
            'count' => $inventoryKpis['available_units'],
            'sublabel' => 'ready to book',
            'icon' => 'circle-check',
            'icon_bg' => 'bg-[#e0efe2] text-[#2f7544]',
            'count_class' => 'text-[#2f7544]',
            'url' => $buildInvUrl(['status' => 'available', 'show_archived' => null, 'page' => null]),
            'aria' => 'Filter available equipment ('.$inventoryKpis['available_units'].' units ready to book)',
        ],
    ];

    $activeStatusMeta = match ($invFilters['status']) {
        'on_rent' => [
            'label' => 'On rent',
            'detail' => 'Active equipment with reserved quantities in '.$dateRangeFormatted,
            'empty_title' => 'No equipment currently on rent',
            'empty_body' => 'No active equipment has reserved or rented units between '.$dateRangeFormatted.' matching your current filters.',
        ],
        'maintenance' => [
            'label' => 'Maintenance',
            'detail' => 'Active equipment with units under maintenance in '.$dateRangeFormatted,
            'empty_title' => 'No equipment under maintenance',
            'empty_body' => 'No active equipment has units scheduled or under maintenance between '.$dateRangeFormatted.' matching your current filters.',
        ],
        'available' => [
            'label' => 'Available',
            'detail' => 'Active equipment with available units ready to book in '.$dateRangeFormatted,
            'empty_title' => 'No equipment available in this range',
            'empty_body' => 'No active equipment has available quantities ready to book between '.$dateRangeFormatted.' matching your current filters.',
        ],
        'low_stock' => [
            'label' => 'Low stock',
            'detail' => 'Active equipment at or below its low-stock threshold in '.$dateRangeFormatted,
            'empty_title' => 'No low-stock equipment found',
            'empty_body' => 'No active equipment is currently flagged as low stock for '.$dateRangeFormatted.' with your current filters.',
        ],
        'unavailable' => [
            'label' => 'Unavailable',
            'detail' => 'Active equipment with zero available units in '.$dateRangeFormatted,
            'empty_title' => 'No unavailable equipment found',
            'empty_body' => 'All matching active equipment still has available stock between '.$dateRangeFormatted.'.',
        ],
        'attention' => [
            'label' => 'Needs attention',
            'detail' => 'Low-stock and unavailable equipment in '.$dateRangeFormatted,
            'empty_title' => 'No equipment needs attention',
            'empty_body' => 'All matching active equipment has healthy availability above low-stock thresholds for '.$dateRangeFormatted.'.',
        ],
        default => null,
    };
@endphp

<div class="space-y-5">
    {{-- 4 Compact Interactive KPI Stat Cards (Real DB-computed over selected date range) --}}
    <section aria-label="Equipment inventory statistics" class="grid grid-cols-1 gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kpiCards as $kpi)
            @php $isSelected = $activeKpi === $kpi['key']; @endphp
            <a
                href="{{ $kpi['url'] }}"
                data-kpi-card="{{ $kpi['key'] }}"
                data-kpi-active="{{ $isSelected ? 'true' : 'false' }}"
                aria-label="{{ $kpi['aria'] }}"
                @if ($isSelected) aria-current="true" @endif
                class="group flex items-center gap-3.5 rounded-xl border p-4 cursor-pointer transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine focus-visible:ring-offset-2 focus-visible:ring-offset-bg {{ $isSelected
                    ? 'border-wine bg-bg-soft shadow-xs ring-1 ring-wine/20'
                    : 'border-line/80 bg-white shadow-2xs hover:-translate-y-0.5 hover:border-wine/40 hover:bg-[#fffbfa] hover:shadow-sm' }}"
            >
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl transition-transform duration-150 group-hover:scale-105 {{ $kpi['icon_bg'] }}">
                    <x-ws.icon :name="$kpi['icon']" :size="18" />
                </span>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-medium {{ $isSelected ? 'text-wine-dark font-semibold' : 'text-muted' }}">{{ $kpi['label'] }}</p>
                        @if ($isSelected)
                            <span class="inline-block size-1.5 shrink-0 rounded-full bg-wine" aria-hidden="true"></span>
                        @endif
                    </div>
                    <div class="mt-0.5 flex items-baseline gap-2">
                        <span class="font-serif text-[26px] font-semibold leading-none {{ $kpi['count_class'] }}">{{ number_format($kpi['count']) }}</span>
                        <span class="truncate text-[10.5px] text-muted-2">{{ $kpi['sublabel'] }}</span>
                    </div>
                </div>
            </a>
        @endforeach
    </section>

    {{-- Equipment Stock Filter Bar + Alert + Table / Grid --}}
    <x-ws.card class="overflow-hidden" aria-labelledby="equipment-stock-heading">
        {{-- Top Toolbar --}}
        <form method="GET" action="{{ route('vendor.rental') }}" class="border-b border-line/70 p-4 sm:px-5">
            <input type="hidden" name="tab" value="inventory">
            <input type="hidden" name="view" value="{{ $invFilters['view'] }}">
            <input type="hidden" name="sort" value="{{ $invFilters['sort'] }}">
            @if (! empty($invFilters['show_archived']))
                <input type="hidden" name="show_archived" value="1">
            @endif

            <div class="flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
                <div class="flex items-center gap-2.5 shrink-0">
                    <h2 id="equipment-stock-heading" class="font-serif text-[20px] font-semibold text-ink">
                        {{ ! empty($invFilters['show_archived']) ? 'Archived equipment' : 'Equipment stock' }}
                    </h2>
                    @if ($inventoryKpis['archived_types'] > 0 || ! empty($invFilters['show_archived']))
                        <a
                            href="{{ $buildInvUrl(['show_archived' => ! empty($invFilters['show_archived']) ? null : '1', 'page' => null]) }}"
                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition {{ ! empty($invFilters['show_archived']) ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-bg-soft text-muted hover:border-wine/40 hover:text-wine-dark' }}"
                        >
                            {{ ! empty($invFilters['show_archived']) ? 'Back to active' : 'Archived ('.$inventoryKpis['archived_types'].')' }}
                        </a>
                    @endif
                </div>

                <div class="grid flex-1 grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-[auto_minmax(0,1.25fr)_minmax(0,.85fr)_minmax(0,.85fr)_auto] xl:max-w-[980px] xl:items-center">
                    {{-- Date-range availability check --}}
                    <div class="flex items-center gap-1.5 rounded-lg border border-line bg-field px-2.5 py-1.5 text-[11.5px]">
                        <x-ws.icon name="calendar" :size="13" class="shrink-0 text-wine" />
                        <label for="inv-start-date" class="sr-only">Availability start date</label>
                        <input
                            id="inv-start-date"
                            type="date"
                            name="start_date"
                            value="{{ $startDate }}"
                            onchange="this.form.submit()"
                            class="w-[110px] bg-transparent text-[11.5px] font-medium text-ink outline-none"
                        >
                        <span class="text-muted-2">&ndash;</span>
                        <label for="inv-end-date" class="sr-only">Availability end date</label>
                        <input
                            id="inv-end-date"
                            type="date"
                            name="end_date"
                            value="{{ $endDate }}"
                            min="{{ $startDate }}"
                            onchange="this.form.submit()"
                            class="w-[110px] bg-transparent text-[11.5px] font-medium text-ink outline-none"
                        >
                    </div>

                    {{-- Search --}}
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-2">
                            <x-ws.icon name="search" :size="14" />
                        </span>
                        <label for="inv-search" class="sr-only">Search equipment</label>
                        <input
                            id="inv-search"
                            type="search"
                            name="q"
                            value="{{ $invFilters['q'] }}"
                            placeholder="Search equipment (name, SKU, brand...)"
                            class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine/45 focus:ring-2 focus:ring-wine/10"
                        >
                    </div>

                    {{-- Category filter --}}
                    <div class="relative">
                        <label for="inv-category" class="sr-only">Filter by category</label>
                        <select
                            id="inv-category"
                            name="category"
                            onchange="this.form.submit()"
                            class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-7 text-[12px] font-medium text-ink outline-none focus:border-wine/45"
                        >
                            <option value="all">All categories</option>
                            @foreach ($equipmentCategories as $catSlug => $catMeta)
                                <option value="{{ $catSlug }}" @selected($invFilters['category'] === $catSlug)>{{ $catMeta['label'] }}</option>
                            @endforeach
                        </select>
                        <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                    </div>

                    {{-- Stock status filter --}}
                    <div class="relative">
                        <label for="inv-status" class="sr-only">Filter by stock status</label>
                        <select
                            id="inv-status"
                            name="status"
                            onchange="this.form.submit()"
                            class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-7 text-[12px] font-medium text-ink outline-none focus:border-wine/45"
                        >
                            <option value="all" @selected($invFilters['status'] === 'all')>All stock status</option>
                            <option value="on_rent" @selected($invFilters['status'] === 'on_rent')>On rent</option>
                            <option value="maintenance" @selected($invFilters['status'] === 'maintenance')>Maintenance</option>
                            <option value="available" @selected($invFilters['status'] === 'available')>Available</option>
                            <option value="low_stock" @selected($invFilters['status'] === 'low_stock')>Low stock</option>
                            <option value="unavailable" @selected($invFilters['status'] === 'unavailable')>Unavailable</option>
                            <option value="attention" @selected($invFilters['status'] === 'attention')>Needs attention</option>
                        </select>
                        <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                    </div>

                    {{-- Submit search + List / Grid View Switch --}}
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-bg-soft px-3 text-[11.5px] font-semibold text-wine-dark transition hover:bg-chip">
                            Apply
                        </button>
                        <div class="inline-flex overflow-hidden rounded-lg border border-line bg-white" role="group" aria-label="Inventory view mode">
                            <a
                                href="{{ $buildInvUrl(['view' => 'list', 'page' => null]) }}"
                                aria-label="List view"
                                aria-current="{{ $invFilters['view'] === 'list' ? 'true' : 'false' }}"
                                class="inline-flex size-9 items-center justify-center transition {{ $invFilters['view'] === 'list' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine' }}"
                            >
                                <x-ws.icon name="list" :size="15" />
                            </a>
                            <a
                                href="{{ $buildInvUrl(['view' => 'grid', 'page' => null]) }}"
                                aria-label="Grid view"
                                aria-current="{{ $invFilters['view'] === 'grid' ? 'true' : 'false' }}"
                                class="inline-flex size-9 items-center justify-center transition {{ $invFilters['view'] === 'grid' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine' }}"
                            >
                                <x-ws.icon name="layout-grid" :size="15" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        {{-- Active KPI / Stock Filter Indicator Bar --}}
        @if (! $isArchivedView && $activeStatusMeta !== null)
            <div data-active-kpi-indicator role="status" class="flex flex-wrap items-center justify-between gap-2 border-b border-line/70 bg-bg-soft/80 px-4 py-2.5 text-[12px] sm:px-5">
                <div class="flex flex-wrap items-center gap-2 text-ink">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-wine/25 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-wine-dark">
                        <span class="size-1.5 rounded-full bg-wine" aria-hidden="true"></span>
                        Filtered by: {{ $activeStatusMeta['label'] }}
                    </span>
                    <span class="text-muted">
                        {{ $activeStatusMeta['detail'] }}
                        <span class="font-medium text-ink">({{ $equipmentPaginator->total() }} {{ $equipmentPaginator->total() === 1 ? 'type' : 'types' }})</span>
                    </span>
                </div>
                <a
                    href="{{ $buildInvUrl(['status' => null, 'page' => null]) }}"
                    class="inline-flex items-center gap-1 text-[11.5px] font-semibold text-wine-dark hover:underline"
                >
                    Clear filter
                </a>
            </div>
        @endif

        {{-- Real Low-Stock & Unavailable Stock Alert Banner --}}
        @if ($inventoryKpis['attention_types'] > 0)
            <div role="status" class="flex flex-wrap items-center justify-between gap-2 border-b border-[#efd7a8] bg-[#fef7e6] px-5 py-2.5 text-[12px] text-[#7a5a14]">
                <span class="inline-flex items-center gap-2 font-medium">
                    <x-ws.icon name="triangle-alert" :size="15" class="shrink-0 text-[#b47c2a]" />
                    <span>
                        <strong class="font-semibold">{{ $inventoryKpis['attention_types'] }} {{ $inventoryKpis['attention_types'] === 1 ? 'equipment type needs' : 'equipment types need' }} attention</strong>
                        @if ($inventoryKpis['unavailable_types'] > 0)
                            ({{ $inventoryKpis['unavailable_types'] }} unavailable, {{ $inventoryKpis['low_stock_types'] }} low stock for {{ \Carbon\Carbon::parse($startDate)->format('d M') }}&ndash;{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }})
                        @else
                            ({{ $inventoryKpis['low_stock_types'] }} low stock for {{ \Carbon\Carbon::parse($startDate)->format('d M') }}&ndash;{{ \Carbon\Carbon::parse($endDate)->format('d M Y') }})
                        @endif
                    </span>
                </span>
                <a
                    href="{{ $buildInvUrl(['status' => $invFilters['status'] === 'attention' ? 'all' : 'attention', 'page' => null]) }}"
                    class="inline-flex items-center gap-1 font-semibold text-wine-dark hover:underline"
                >
                    {{ $invFilters['status'] === 'attention' ? 'Show all stock' : 'Review stock' }}
                    <x-ws.icon name="chevron-right" :size="13" />
                </a>
            </div>
        @endif

        {{-- Inventory Content: Empty State vs List View vs Grid View --}}
        @if ($equipmentPaginator->isEmpty())
            <div class="px-6 py-12 text-center">
                <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                    <x-ws.icon name="package" :size="20" />
                </span>
                <h3 class="mt-3 font-serif text-[18px] font-semibold text-ink">
                    @if ($allEquipment->isEmpty())
                        No equipment in your inventory yet
                    @elseif (! $isArchivedView && $activeStatusMeta !== null)
                        {{ $activeStatusMeta['empty_title'] }}
                    @else
                        No equipment matches your filters
                    @endif
                </h3>
                <p class="mx-auto mt-1 max-w-[440px] text-[12px] text-muted">
                    @if ($allEquipment->isEmpty())
                        Add your first audio, lighting, furniture, marquee, or generator item to start tracking stock and date availability.
                    @elseif (! $isArchivedView && $activeStatusMeta !== null)
                        {{ $activeStatusMeta['empty_body'] }}
                    @else
                        Adjust your search term, category, stock status, or date range to view other items.
                    @endif
                </p>
                <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                    @if ($allEquipment->isNotEmpty())
                        @if (! $isArchivedView && $activeStatusMeta !== null)
                            <x-ws.btn variant="outline" size="sm" href="{{ $buildInvUrl(['status' => null, 'page' => null]) }}">
                                Show all active equipment
                            </x-ws.btn>
                        @endif
                        <x-ws.btn variant="outline" size="sm" href="{{ route('vendor.rental', ['tab' => 'inventory']) }}">
                            Reset filters
                        </x-ws.btn>
                    @endif
                    <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="addEquipmentModal">
                        Add equipment
                    </x-ws.btn>
                </div>
            </div>
        @elseif ($invFilters['view'] === 'list')
            <div class="overflow-x-auto">
                <table class="w-full min-w-[820px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line/80 bg-[#fcf7f5] text-[11px] font-semibold text-muted">
                            <th class="py-3 pl-5 pr-3">
                                <a href="{{ $buildInvUrl(['sort' => $nextSort('name_asc', 'name_desc'), 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    Equipment
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">
                                <a href="{{ $buildInvUrl(['sort' => 'sku_asc', 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    SKU
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">
                                <a href="{{ $buildInvUrl(['sort' => 'total_desc', 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    Total stock
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">
                                <a href="{{ $buildInvUrl(['sort' => 'reserved_desc', 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    Reserved
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">
                                <a href="{{ $buildInvUrl(['sort' => $nextSort('available_desc', 'available_asc'), 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    Available
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">
                                <a href="{{ $buildInvUrl(['sort' => $nextSort('rate_desc', 'rate_asc'), 'page' => null]) }}" class="inline-flex items-center gap-1 hover:text-wine-dark">
                                    Daily rate (LKR)
                                    <x-ws.icon name="chevrons-up-down" :size="12" />
                                </a>
                            </th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60 text-[12.5px]">
                        @foreach ($equipmentPaginator as $eq)
                            @php
                                $m = $equipmentMetrics[$eq->id] ?? [
                                    'total' => $eq->total_quantity,
                                    'reserved' => 0,
                                    'maintenance' => $eq->maintenance_quantity,
                                    'available' => $eq->total_quantity,
                                    'status' => 'available',
                                    'status_label' => 'Available',
                                ];
                                $statusTone = match ($m['status']) {
                                    'unavailable' => 'red',
                                    'low_stock' => 'gold',
                                    default => 'green',
                                };
                                $statusIcon = match ($m['status']) {
                                    'unavailable' => 'x',
                                    'low_stock' => 'triangle-alert',
                                    default => 'check',
                                };
                                $payload = [
                                    'id' => $eq->id,
                                    'name' => $eq->name,
                                    'sku' => $eq->sku,
                                    'category' => $eq->category,
                                    'category_label' => $eq->category_label,
                                    'brand' => $eq->brand ?? '',
                                    'model' => $eq->model ?? '',
                                    'description' => $eq->description ?? '',
                                    'unit_label' => $eq->unit_label,
                                    'total_quantity' => $eq->total_quantity,
                                    'maintenance_quantity' => $eq->maintenance_quantity,
                                    'low_stock_threshold' => $eq->low_stock_threshold,
                                    'daily_rate' => (float) $eq->daily_rate,
                                    'power_spec' => $eq->power_spec ?? '',
                                    'technical_specs' => $eq->technical_specs ?? '',
                                    'image_url' => $eq->image_url,
                                    'reserved' => $m['reserved'],
                                    'maintenance' => $m['maintenance'],
                                    'available' => $m['available'],
                                    'status_label' => $m['status_label'],
                                    'calendar_url' => route('vendor.rental.equipment.calendar', $eq),
                                    'update_url' => route('vendor.rental.equipment.update', $eq),
                                    'destroy_url' => route('vendor.rental.equipment.destroy', $eq),
                                ];
                            @endphp
                            <tr class="transition hover:bg-bg-soft/45">
                                <td class="py-3.5 pl-5 pr-3">
                                    <div class="flex items-center gap-3">
                                        <img
                                            src="{{ $eq->image_url }}"
                                            alt="{{ $eq->name }}"
                                            onerror="this.onerror=null;this.src='{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}';"
                                            class="h-11 w-14 aspect-[4/3] shrink-0 rounded-lg border border-line/80 bg-bg-soft object-cover"
                                            loading="lazy"
                                            decoding="async"
                                        >
                                        <div class="min-w-0">
                                            <button
                                                type="button"
                                                data-view-equipment="{{ json_encode($payload) }}"
                                                class="text-left font-semibold text-ink transition hover:text-wine-dark hover:underline"
                                            >
                                                {{ $eq->name }}
                                            </button>
                                            <p class="truncate text-[11px] text-muted">
                                                {{ collect([$eq->brand, $eq->model])->filter()->implode(' • ') ?: $eq->category_label }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-3 py-3.5 font-mono text-[11.5px] font-semibold text-wine-dark whitespace-nowrap">
                                    {{ $eq->sku }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <span class="font-semibold text-ink">{{ $m['total'] }}</span>
                                    <span class="text-[11px] text-muted">{{ $eq->unit_label }}</span>
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-ink">
                                    {{ $m['reserved'] }}
                                    @if ($m['maintenance'] > 0)
                                        <span class="block text-[10.5px] text-[#b3262f]">+{{ $m['maintenance'] }} maint.</span>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap font-semibold {{ $m['available'] <= 0 ? 'text-[#b3262f]' : ($m['status'] === 'low_stock' ? 'text-[#8a6410]' : 'text-[#2f7544]') }}">
                                    {{ $m['available'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap font-semibold text-ink">
                                    {{ number_format((float) $eq->daily_rate) }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    @if ($eq->is_archived)
                                        <x-ws.badge tone="gray" class="normal-case tracking-normal text-[10.5px] px-2.5 py-1">
                                            Archived
                                        </x-ws.badge>
                                    @else
                                        <x-ws.badge :tone="$statusTone" :icon="$statusIcon" class="normal-case tracking-normal text-[10.5px] px-2.5 py-1">
                                            {{ $m['status_label'] }}
                                        </x-ws.badge>
                                    @endif
                                </td>
                                <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                    @if ($eq->is_archived)
                                        <form method="POST" action="{{ route('vendor.rental.equipment.restore', $eq) }}" class="inline-block">
                                            @csrf
                                            @method('PATCH')
                                            <x-ws.btn type="submit" variant="soft" size="sm" icon="rotate">Restore</x-ws.btn>
                                        </form>
                                    @else
                                        <div class="inline-flex items-center gap-1">
                                            <button
                                                type="button"
                                                data-view-equipment="{{ json_encode($payload) }}"
                                                title="View details"
                                                aria-label="View details for {{ $eq->name }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-wine/35 hover:bg-bg-soft hover:text-wine-dark"
                                            >
                                                <x-ws.icon name="eye" :size="14" />
                                            </button>
                                            <button
                                                type="button"
                                                data-edit-equipment="{{ json_encode($payload) }}"
                                                title="Edit equipment"
                                                aria-label="Edit {{ $eq->name }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-wine/35 hover:bg-bg-soft hover:text-wine-dark"
                                            >
                                                <x-ws.icon name="edit" :size="14" />
                                            </button>
                                            <button
                                                type="button"
                                                data-quick-reserve="{{ $eq->id }}"
                                                title="Reserve equipment"
                                                aria-label="Reserve {{ $eq->name }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-wine/35 hover:bg-bg-soft hover:text-wine-dark"
                                            >
                                                <x-ws.icon name="calendar-check" :size="14" />
                                            </button>
                                            <button
                                                type="button"
                                                data-delete-equipment="{{ json_encode(['name' => $eq->name, 'url' => route('vendor.rental.equipment.destroy', $eq)]) }}"
                                                title="Archive or delete"
                                                aria-label="Archive or delete {{ $eq->name }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3262f]/40 hover:bg-[#fde3e3]/60 hover:text-[#b3262f]"
                                            >
                                                <x-ws.icon name="trash" :size="14" />
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            {{-- Responsive Grid View --}}
            <div class="grid grid-cols-1 gap-4 p-4 sm:grid-cols-2 lg:grid-cols-3 sm:p-5">
                @foreach ($equipmentPaginator as $eq)
                    @php
                        $m = $equipmentMetrics[$eq->id] ?? [
                            'total' => $eq->total_quantity,
                            'reserved' => 0,
                            'maintenance' => $eq->maintenance_quantity,
                            'available' => $eq->total_quantity,
                            'status' => 'available',
                            'status_label' => 'Available',
                        ];
                        $statusTone = match ($m['status']) {
                            'unavailable' => 'red',
                            'low_stock' => 'gold',
                            default => 'green',
                        };
                        $payload = [
                            'id' => $eq->id,
                            'name' => $eq->name,
                            'sku' => $eq->sku,
                            'category' => $eq->category,
                            'category_label' => $eq->category_label,
                            'brand' => $eq->brand ?? '',
                            'model' => $eq->model ?? '',
                            'unit_label' => $eq->unit_label,
                            'total_quantity' => $eq->total_quantity,
                            'maintenance_quantity' => $eq->maintenance_quantity,
                            'low_stock_threshold' => $eq->low_stock_threshold,
                            'daily_rate' => (float) $eq->daily_rate,
                            'power_spec' => $eq->power_spec ?? '',
                            'technical_specs' => $eq->technical_specs ?? '',
                            'image_url' => $eq->image_url,
                            'reserved' => $m['reserved'],
                            'maintenance' => $m['maintenance'],
                            'available' => $m['available'],
                            'status_label' => $m['status_label'],
                            'calendar_url' => route('vendor.rental.equipment.calendar', $eq),
                            'update_url' => route('vendor.rental.equipment.update', $eq),
                            'destroy_url' => route('vendor.rental.equipment.destroy', $eq),
                        ];
                    @endphp
                    <article class="group flex flex-col justify-between overflow-hidden rounded-xl border border-line/80 bg-[#fffdfb] p-4 transition hover:border-wine/35 hover:shadow-sm">
                        <div>
                            <div class="relative mb-3 aspect-[4/3] w-full overflow-hidden rounded-lg border border-line/70 bg-bg-soft">
                                <img
                                    src="{{ $eq->image_url }}"
                                    alt="{{ $eq->name }}"
                                    onerror="this.onerror=null;this.src='{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}';"
                                    class="size-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <div class="absolute right-2.5 top-2.5">
                                    <x-ws.badge :tone="$eq->is_archived ? 'gray' : $statusTone" class="normal-case shadow-xs">
                                        {{ $eq->is_archived ? 'Archived' : $m['status_label'] }}
                                    </x-ws.badge>
                                </div>
                            </div>

                            <div class="min-w-0">
                                <span class="font-mono text-[10.5px] font-semibold text-wine-dark">{{ $eq->sku }}</span>
                                <h3 class="truncate text-[14px] font-semibold text-ink">{{ $eq->name }}</h3>
                                <p class="truncate text-[11px] text-muted">{{ $eq->category_label }}</p>
                            </div>

                            <dl class="mt-3.5 grid grid-cols-3 gap-2 rounded-lg bg-bg-soft/70 p-2.5 text-center text-[11px]">
                                <div>
                                    <dt class="text-muted">Total</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $m['total'] }} {{ $eq->unit_label }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Reserved</dt>
                                    <dd class="mt-0.5 font-semibold text-ink">{{ $m['reserved'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-muted">Available</dt>
                                    <dd class="mt-0.5 font-semibold {{ $m['available'] <= 0 ? 'text-[#b3262f]' : 'text-[#2f7544]' }}">{{ $m['available'] }}</dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-3.5 flex items-center justify-between border-t border-line/70 pt-3">
                            <div>
                                <span class="block text-[10px] text-muted">Daily rate</span>
                                <strong class="font-serif text-[16px] font-semibold text-wine-dark">LKR {{ number_format((float) $eq->daily_rate) }}</strong>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <x-ws.btn variant="outline" size="sm" :data-view-equipment="json_encode($payload)">Details</x-ws.btn>
                                <x-ws.btn variant="soft" size="sm" :data-edit-equipment="json_encode($payload)">Edit</x-ws.btn>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif

        {{-- Pagination Footer --}}
        @if ($equipmentPaginator->total() > 0)
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line/70 bg-[#fcf7f5] px-5 py-3 text-[11.5px] text-muted">
                <span>
                    {{ $equipmentPaginator->firstItem() }}&ndash;{{ $equipmentPaginator->lastItem() }} of {{ $equipmentPaginator->total() }} {{ $equipmentPaginator->total() === 1 ? 'type' : 'types' }}
                </span>

                @if ($equipmentPaginator->hasPages())
                    <nav aria-label="Equipment pagination" class="flex items-center gap-1">
                        @if ($equipmentPaginator->onFirstPage())
                            <span class="inline-flex size-7 items-center justify-center rounded-md border border-line bg-white/60 text-muted-2">
                                <x-ws.icon name="chevron-left" :size="13" />
                            </span>
                        @else
                            <a href="{{ $equipmentPaginator->previousPageUrl() }}" class="inline-flex size-7 items-center justify-center rounded-md border border-line bg-white text-ink hover:border-wine/40 hover:text-wine" aria-label="Previous page">
                                <x-ws.icon name="chevron-left" :size="13" />
                            </a>
                        @endif

                        @foreach (range(1, $equipmentPaginator->lastPage()) as $p)
                            <a
                                href="{{ $equipmentPaginator->url($p) }}"
                                aria-current="{{ $p === $equipmentPaginator->currentPage() ? 'page' : 'false' }}"
                                class="inline-flex size-7 items-center justify-center rounded-md border text-[11px] font-semibold transition {{ $p === $equipmentPaginator->currentPage() ? 'border-wine-dark bg-wine-dark text-white' : 'border-line bg-white text-ink hover:border-wine/40 hover:text-wine' }}"
                            >
                                {{ $p }}
                            </a>
                        @endforeach

                        @if ($equipmentPaginator->hasMorePages())
                            <a href="{{ $equipmentPaginator->nextPageUrl() }}" class="inline-flex size-7 items-center justify-center rounded-md border border-line bg-white text-ink hover:border-wine/40 hover:text-wine" aria-label="Next page">
                                <x-ws.icon name="chevron-right" :size="13" />
                            </a>
                        @else
                            <span class="inline-flex size-7 items-center justify-center rounded-md border border-line bg-white/60 text-muted-2">
                                <x-ws.icon name="chevron-right" :size="13" />
                            </span>
                        @endif
                    </nav>
                @endif
            </div>
        @endif
    </x-ws.card>

    {{-- Quick Actions Bar (matching PDF Page 2) --}}
    <x-ws.card class="flex flex-col justify-between gap-3 p-4 sm:flex-row sm:items-center sm:px-5">
        <span class="text-[12.5px] font-semibold text-ink">Quick actions</span>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-ws.btn variant="outline" size="md" icon="calendar-check" data-open-modal="reserveEquipmentModal">
                Reserve equipment
            </x-ws.btn>
            <x-ws.btn variant="outline" size="md" icon="wrench" data-open-modal="maintenanceModal">
                Record maintenance
            </x-ws.btn>
            <x-ws.btn variant="outline" size="md" icon="layers" data-open-modal="packageBuilderModal">
                Build rental package
            </x-ws.btn>
            <x-ws.btn variant="outline" size="md" icon="tag" data-open-modal="manageCategoriesModal">
                Manage categories
            </x-ws.btn>
        </div>
    </x-ws.card>

    {{-- Active Maintenance Logs & Saved Rental Packages (shown cleanly when records exist) --}}
    @if ($maintenanceLogs->isNotEmpty() || $rentalPackages->isNotEmpty())
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
            {{-- Active Maintenance Periods --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-[17px] font-semibold text-ink">Active maintenance schedule</h3>
                    <button type="button" data-open-modal="maintenanceModal" class="text-[11.5px] font-semibold text-wine-dark hover:underline">
                        + Log maintenance
                    </button>
                </div>

                @if ($maintenanceLogs->isEmpty())
                    <p class="mt-3 text-[12px] text-muted">No equipment currently scheduled for maintenance.</p>
                @else
                    <div class="mt-3 divide-y divide-line/60 text-[12px]">
                        @foreach ($maintenanceLogs as $log)
                            <div class="flex flex-wrap items-center justify-between gap-2 py-2.5">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">
                                        {{ $log->equipment?->name ?? 'Equipment' }}
                                        <span class="font-normal text-muted">&bull; {{ $log->quantity }} {{ $log->equipment?->unit_label ?? 'units' }}</span>
                                    </p>
                                    <p class="text-[11px] text-muted">
                                        {{ $log->typeLabel() }} &bull;
                                        {{ $log->start_date?->format('d M') }} &ndash; {{ $log->end_date?->format('d M Y') }}
                                        @if ($log->notes)
                                            &bull; {{ $log->notes }}
                                        @endif
                                    </p>
                                </div>
                                <form method="POST" action="{{ route('vendor.rental.maintenance.update', $log) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="inline-flex h-7 items-center gap-1 rounded-md border border-line bg-white px-2.5 text-[11px] font-semibold text-[#2f7544] transition hover:border-[#2f7544]/40 hover:bg-[#e8efe9]">
                                        <x-ws.icon name="check" :size="12" /> Complete
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ws.card>

            {{-- Rental Packages --}}
            <x-ws.card class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-serif text-[17px] font-semibold text-ink">Rental packages</h3>
                    <button type="button" data-open-modal="packageBuilderModal" class="text-[11.5px] font-semibold text-wine-dark hover:underline">
                        + New package
                    </button>
                </div>

                @if ($rentalPackages->isEmpty())
                    <p class="mt-3 text-[12px] text-muted">No custom equipment bundles created yet.</p>
                @else
                    @php $eqLookup = $allEquipment->keyBy('id'); @endphp
                    <div class="mt-3 divide-y divide-line/60 text-[12px]">
                        @foreach ($rentalPackages as $pkg)
                            @php
                                $pkgItemsList = $pkg->packageItems->isNotEmpty()
                                    ? $pkg->packageItems->map(fn ($pi) => ['equipment_id' => $pi->rental_equipment_id, 'quantity' => $pi->quantity])->values()->all()
                                    : ($pkg->items ?? []);
                                $pkgPayload = [
                                    'id' => $pkg->id,
                                    'name' => $pkg->name,
                                    'description' => $pkg->description ?? '',
                                    'package_rate' => (float) $pkg->package_rate,
                                    'items' => $pkgItemsList,
                                    'update_url' => route('vendor.rental.packages.update', $pkg),
                                ];
                            @endphp
                            <div class="flex items-start justify-between gap-3 py-2.5">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $pkg->name }}</p>
                                    @if ($pkg->description)
                                        <p class="text-[11px] text-muted">{{ $pkg->description }}</p>
                                    @endif
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        @foreach ($pkgItemsList as $pkgItem)
                                            @php $eqRef = $eqLookup->get((int) ($pkgItem['equipment_id'] ?? 0)); @endphp
                                            @if ($eqRef)
                                                <span class="rounded bg-chip px-2 py-0.5 text-[10.5px] font-medium text-wine-dark">
                                                    {{ $pkgItem['quantity'] }}&times; {{ $eqRef->name }}
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="font-serif text-[15px] font-semibold text-wine-dark">LKR {{ number_format((float) $pkg->package_rate) }}</p>
                                    <div class="mt-1 flex items-center justify-end gap-2">
                                        <button type="button" data-edit-package="{{ json_encode($pkgPayload) }}" class="text-[11px] font-semibold text-wine-dark hover:underline">Edit</button>
                                        <form method="POST" action="{{ route('vendor.rental.packages.destroy', $pkg) }}" onsubmit="return confirm('Delete this rental package?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-[11px] font-medium text-muted hover:text-[#b3262f]">Remove</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </x-ws.card>
        </div>
    @endif
</div>
