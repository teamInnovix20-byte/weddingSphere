{{-- ================================================================
     TAB 3: DELIVERY RATES — Service Area Rate Table, Additional
     Charges, Crew Requirements & Transparent Delivery Cost Estimator
     ================================================================ --}}
@php
    $estimatorPayload = [
        'zones' => $activeDeliveryZones->map(fn ($z) => [
            'id' => $z->id,
            'service_area' => $z->service_area,
            'base_rate' => (float) $z->base_rate,
            'included_service' => $z->included_service,
        ])->values()->all(),
        'settings' => [
            'fuel_surcharge' => $deliverySettings->fuel_surcharge !== null ? (float) $deliverySettings->fuel_surcharge : null,
            'extra_distance_rate' => $deliverySettings->extra_distance_rate !== null ? (float) $deliverySettings->extra_distance_rate : null,
            'additional_trip_fee' => $deliverySettings->additional_trip_fee !== null ? (float) $deliverySettings->additional_trip_fee : null,
            'crew_charge' => $deliverySettings->crew_charge !== null ? (float) $deliverySettings->crew_charge : null,
            'crew_requirement' => $deliverySettings->crew_requirement,
        ],
    ];
    $firstZone = $activeDeliveryZones->first();
@endphp

<div class="space-y-5">
    {{-- Delivery Rates Header & Editable Service Area Table --}}
    <x-ws.card class="overflow-hidden" aria-labelledby="delivery-rates-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/70 px-5 py-4">
            <h2 id="delivery-rates-heading" class="font-serif text-[21px] font-semibold text-ink">
                Delivery rates
            </h2>
            <x-ws.btn variant="primary" size="md" icon="plus" data-open-modal="deliveryZoneModal">
                Add delivery zone
            </x-ws.btn>
        </div>

        {{-- Search, Status & Sort Toolbar --}}
        <form method="GET" action="{{ route('vendor.rental') }}" class="border-b border-line/60 bg-bg-soft/45 px-5 py-3">
            <input type="hidden" name="tab" value="delivery">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1.6fr)_minmax(0,.8fr)_minmax(0,.9fr)_auto]">
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-2">
                        <x-ws.icon name="search" :size="14" />
                    </span>
                    <label for="zone-search" class="sr-only">Search service area</label>
                    <input
                        id="zone-search"
                        type="search"
                        name="zone_q"
                        value="{{ $zoneFilters['q'] }}"
                        placeholder="Search service area..."
                        class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[12px] text-ink outline-none focus:border-wine/45 focus:ring-2 focus:ring-wine/10"
                    >
                </div>

                <div class="relative">
                    <label for="zone-status" class="sr-only">Filter by zone status</label>
                    <select
                        id="zone-status"
                        name="zone_status"
                        onchange="this.form.submit()"
                        class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] font-medium text-ink outline-none focus:border-wine/45"
                    >
                        <option value="all" @selected($zoneFilters['status'] === 'all')>All statuses</option>
                        <option value="active" @selected($zoneFilters['status'] === 'active')>Active</option>
                        <option value="inactive" @selected($zoneFilters['status'] === 'inactive')>Inactive</option>
                    </select>
                    <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <div class="relative">
                    <label for="zone-sort" class="sr-only">Sort delivery zones</label>
                    <select
                        id="zone-sort"
                        name="zone_sort"
                        onchange="this.form.submit()"
                        class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] font-medium text-ink outline-none focus:border-wine/45"
                    >
                        <option value="area_asc" @selected($zoneFilters['sort'] === 'area_asc')>Service area (A &ndash; Z)</option>
                        <option value="area_desc" @selected($zoneFilters['sort'] === 'area_desc')>Service area (Z &ndash; A)</option>
                        <option value="rate_asc" @selected($zoneFilters['sort'] === 'rate_asc')>Base rate: Low to High</option>
                        <option value="rate_desc" @selected($zoneFilters['sort'] === 'rate_desc')>Base rate: High to Low</option>
                    </select>
                    <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                </div>

                <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-wine-dark hover:bg-chip">
                    Apply
                </button>
            </div>
        </form>

        {{-- Service Area Rate Table --}}
        @if ($deliveryZones->isEmpty())
            <div class="px-6 py-10 text-center">
                <p class="font-serif text-[17px] font-semibold text-ink">No delivery zones configured</p>
                <p class="mt-1 text-[12px] text-muted">Add service areas and base delivery rates in LKR to enable transparent client estimates.</p>
                <div class="mt-4">
                    <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="deliveryZoneModal">Add delivery zone</x-ws.btn>
                </div>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse text-left">
                    <thead>
                        <tr class="border-b border-line/70 bg-[#fcf7f5] text-[11px] font-semibold text-muted">
                            <th class="py-3 pl-5 pr-3">Service area</th>
                            <th class="px-3 py-3">Base rate (LKR)</th>
                            <th class="px-3 py-3">Included service</th>
                            <th class="px-3 py-3">Status</th>
                            <th class="py-3 pl-3 pr-5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line/60 text-[12.5px]">
                        @foreach ($deliveryZones as $zone)
                            @php
                                $zonePayload = [
                                    'id' => $zone->id,
                                    'service_area' => $zone->service_area,
                                    'base_rate' => (float) $zone->base_rate,
                                    'included_service' => $zone->included_service,
                                    'is_active' => (bool) $zone->is_active,
                                    'notes' => $zone->notes ?? '',
                                    'update_url' => route('vendor.rental.delivery-zones.update', $zone),
                                ];
                            @endphp
                            <tr class="transition hover:bg-bg-soft/45">
                                <td class="py-3.5 pl-5 pr-3 font-semibold text-ink">
                                    <span class="inline-flex items-center gap-2">
                                        <x-ws.icon name="map-pin" :size="14" class="shrink-0 text-wine" />
                                        {{ $zone->service_area }}
                                    </span>
                                </td>
                                <td class="px-3 py-3.5 font-semibold text-ink whitespace-nowrap">
                                    {{ number_format((float) $zone->base_rate) }}
                                </td>
                                <td class="px-3 py-3.5 text-muted">
                                    {{ $zone->included_service }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <x-ws.badge :tone="$zone->is_active ? 'green' : 'gray'" dot class="normal-case text-[10.5px] px-2.5 py-1">
                                        {{ $zone->is_active ? 'Active' : 'Inactive' }}
                                    </x-ws.badge>
                                </td>
                                <td class="py-3.5 pl-3 pr-5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button
                                            type="button"
                                            data-edit-zone="{{ json_encode($zonePayload) }}"
                                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark"
                                        >
                                            <x-ws.icon name="edit" :size="12" /> Edit
                                        </button>
                                        <form method="POST" action="{{ route('vendor.rental.delivery-zones.toggle', $zone) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5 text-[11px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark"
                                            >
                                                {{ $zone->is_active ? 'Deactivate' : 'Activate' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('vendor.rental.delivery-zones.destroy', $zone) }}" onsubmit="return confirm('Delete delivery zone {{ $zone->service_area }}?');">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                title="Delete delivery zone"
                                                aria-label="Delete {{ $zone->service_area }}"
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3262f]/40 hover:bg-[#fde3e3]/60 hover:text-[#b3262f]"
                                            >
                                                <x-ws.icon name="trash" :size="13" />
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ws.card>

    {{-- Lower Two-Column Logistics Grid: Additional Charges & Crew | Delivery Estimate Calculator --}}
    <div class="grid grid-cols-1 gap-5 lg:grid-cols-[minmax(0,1.2fr)_minmax(0,1fr)]">

        {{-- LEFT COLUMN: Additional Charges + Crew Requirements --}}
        <div class="space-y-5">
            {{-- Additional Charges Card --}}
            <x-ws.card class="p-5" aria-labelledby="additional-charges-heading">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h3 id="additional-charges-heading" class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-ink">
                            <x-ws.icon name="receipt" :size="16" class="text-wine" />
                            Additional charges
                        </h3>
                        <p class="mt-0.5 text-[11.5px] text-muted">Configure optional charges that may apply to deliveries.</p>
                    </div>
                    <x-ws.btn variant="outline" size="sm" icon="edit" data-open-modal="additionalChargesModal">
                        Edit charges
                    </x-ws.btn>
                </div>

                @php
                    $chargeRows = [
                        ['label' => 'Fuel surcharge', 'icon' => 'truck', 'value' => $deliverySettings->fuel_surcharge, 'suffix' => 'flat / delivery'],
                        ['label' => 'Extra distance fee', 'icon' => 'map', 'value' => $deliverySettings->extra_distance_rate, 'suffix' => 'per extra km'],
                        ['label' => 'Additional trip charge', 'icon' => 'rotate', 'value' => $deliverySettings->additional_trip_fee, 'suffix' => 'per extra trip'],
                        ['label' => 'Crew setup / breakdown charge', 'icon' => 'users', 'value' => $deliverySettings->crew_charge, 'suffix' => 'per event'],
                    ];
                @endphp

                <div class="mt-4 divide-y divide-line/70 rounded-xl border border-line/80 bg-[#fffdfb]">
                    @foreach ($chargeRows as $row)
                        <div class="flex items-center justify-between gap-3 px-4 py-3 text-[12.5px]">
                            <span class="inline-flex items-center gap-2.5 font-medium text-ink">
                                <x-ws.icon :name="$row['icon']" :size="15" class="text-wine" />
                                {{ $row['label'] }}
                            </span>
                            @if ($row['value'] !== null)
                                <span class="font-semibold text-wine-dark">
                                    LKR {{ number_format((float) $row['value']) }}
                                    <span class="text-[11px] font-normal text-muted">{{ $row['suffix'] }}</span>
                                </span>
                            @else
                                <span class="rounded-full bg-chip px-2.5 py-0.5 text-[11px] font-medium text-muted">
                                    Not configured
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-ws.card>

            {{-- Crew Requirements Card --}}
            <x-ws.card class="p-5" aria-labelledby="crew-requirements-heading">
                <h3 id="crew-requirements-heading" class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-ink">
                    <x-ws.icon name="users" :size="16" class="text-wine" />
                    Crew requirements
                </h3>
                <p class="mt-0.5 text-[11.5px] text-muted">Set the crew requirement for delivery, setup and breakdown.</p>

                <form method="POST" action="{{ route('vendor.rental.delivery-settings.update') }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="section" value="crew">

                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-[120px_minmax(0,1fr)] sm:items-center">
                        <label for="crew-requirement-select" class="text-[12px] font-semibold text-ink">Requirement</label>
                        <div class="relative">
                            <select
                                id="crew-requirement-select"
                                name="crew_requirement"
                                class="h-10 w-full cursor-pointer appearance-none rounded-lg border border-line bg-field pl-3 pr-8 text-[12.5px] font-medium text-ink outline-none focus:border-wine/45 focus:bg-white"
                            >
                                @foreach ($crewRequirements as $key => $label)
                                    <option value="{{ $key }}" @selected($deliverySettings->crew_requirement === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                            <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-muted" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="crew-min-qty" class="block text-[11.5px] font-semibold text-ink">Minimum crew quantity</label>
                            <input
                                id="crew-min-qty"
                                type="number"
                                name="min_crew_quantity"
                                min="0"
                                max="100"
                                value="{{ old('min_crew_quantity', $deliverySettings->min_crew_quantity ?? 1) }}"
                                class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine/45 focus:bg-white"
                            >
                        </div>
                        <div class="flex items-end pb-1.5">
                            <label class="flex cursor-pointer items-center gap-2 text-[12px] font-medium text-ink">
                                <input type="hidden" name="crew_active" value="0">
                                <input type="checkbox" name="crew_active" value="1" @checked($deliverySettings->crew_active ?? true) class="size-4 accent-wine">
                                <span>Crew dispatch active</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label for="crew-notes-input" class="block text-[11.5px] font-semibold text-ink">Setup &amp; breakdown notes (optional)</label>
                        <textarea
                            id="crew-notes-input"
                            name="crew_notes"
                            rows="2"
                            maxlength="1000"
                            placeholder="Assign the type of crew included with deliveries based on the selected equipment (e.g. lighting, staging, large structures)."
                            class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine/45 focus:bg-white"
                        >{{ old('crew_notes', $deliverySettings->crew_notes) }}</textarea>
                    </div>

                    <div class="flex justify-end">
                        <x-ws.btn type="submit" variant="soft" size="sm" icon="check">Save crew policy</x-ws.btn>
                    </div>
                </form>
            </x-ws.card>
        </div>

        {{-- RIGHT COLUMN: Transparent Delivery Cost Estimator (Server-Validated) --}}
        <x-ws.card
            class="flex flex-col justify-between p-5"
            aria-labelledby="delivery-estimate-heading"
            id="deliveryEstimatorCard"
            data-estimator='@json($estimatorPayload)'
            data-estimate-url="{{ route('vendor.rental.delivery-estimate') }}"
        >
            <div>
                <h3 id="delivery-estimate-heading" class="inline-flex items-center gap-2 font-serif text-[18px] font-semibold text-ink">
                    <x-ws.icon name="wallet" :size="16" class="text-wine" />
                    Delivery estimate
                </h3>
                <p class="mt-0.5 text-[11.5px] text-muted">Get an estimated delivery fee for a service area using your verified configured rates.</p>

                @if ($activeDeliveryZones->isEmpty())
                    <p class="mt-5 rounded-xl border border-dashed border-line bg-bg-soft/45 p-5 text-center text-[12px] text-muted">
                        Add at least one active delivery zone to calculate delivery cost estimates.
                    </p>
                @else
                    <div class="mt-4 space-y-3">
                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-[120px_minmax(0,1fr)] sm:items-center">
                            <label for="est-zone-select" class="text-[12px] font-semibold text-ink">Service area</label>
                            <div class="relative">
                                <select id="est-zone-select" class="h-10 w-full cursor-pointer appearance-none rounded-lg border border-line bg-field pl-3 pr-8 text-[12.5px] font-medium text-ink outline-none focus:border-wine/45 focus:bg-white">
                                    @foreach ($activeDeliveryZones as $z)
                                        <option value="{{ $z->id }}">{{ $z->service_area }}</option>
                                    @endforeach
                                </select>
                                <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-muted" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-[120px_minmax(0,1fr)] sm:items-center">
                            <label for="est-trips-select" class="text-[12px] font-semibold text-ink">Number of trips</label>
                            <div class="relative">
                                <select id="est-trips-select" class="h-10 w-full cursor-pointer appearance-none rounded-lg border border-line bg-field pl-3 pr-8 text-[12.5px] font-medium text-ink outline-none focus:border-wine/45 focus:bg-white">
                                    <option value="1">One trip</option>
                                    <option value="2">Two trips (Delivery + Strike)</option>
                                    <option value="3">Three trips</option>
                                    <option value="4">Four trips</option>
                                </select>
                                <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-muted" />
                            </div>
                        </div>

                        @if ($deliverySettings->extra_distance_rate !== null)
                            <div class="grid grid-cols-1 gap-1.5 sm:grid-cols-[120px_minmax(0,1fr)] sm:items-center">
                                <label for="est-extra-km" class="text-[12px] font-semibold text-ink">Extra distance (km)</label>
                                <input
                                    id="est-extra-km"
                                    type="number"
                                    min="0"
                                    step="1"
                                    value="0"
                                    class="h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] font-medium text-ink outline-none focus:border-wine/45 focus:bg-white"
                                >
                            </div>
                        @endif

                        @if ($deliverySettings->crew_charge !== null)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line/70 bg-bg-soft/50 px-3 py-2 text-[12px] text-ink">
                                <input id="est-include-crew" type="checkbox" checked class="size-4 accent-wine">
                                <span>Include setup/breakdown crew charge (LKR {{ number_format((float) $deliverySettings->crew_charge) }})</span>
                            </label>
                        @endif
                    </div>

                    {{-- Transparent Breakdown --}}
                    <div class="mt-5 space-y-2 border-t border-line/70 pt-4 text-[12.5px]">
                        <div class="flex items-center justify-between">
                            <span class="text-muted">Base rate</span>
                            <strong id="estBaseRate" class="font-semibold text-ink">LKR {{ number_format((float) ($firstZone?->base_rate ?? 0)) }}</strong>
                        </div>
                        <div id="estExtraTripsRow" class="hidden items-center justify-between">
                            <span id="estExtraTripsLabel" class="text-muted">Additional trips</span>
                            <strong id="estExtraTripsVal" class="font-semibold text-ink">LKR 0</strong>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <span class="text-muted">Additional charges</span>
                            <span id="estAdditionalCharges" class="text-right font-medium text-muted">
                                {{ $deliverySettings->fuel_surcharge === null && $deliverySettings->extra_distance_rate === null && $deliverySettings->crew_charge === null ? 'Not configured' : 'Calculated below' }}
                            </span>
                        </div>
                    </div>

                    <div class="mt-4 rounded-xl border border-line/80 bg-bg-soft/80 px-4 py-3.5">
                        <div class="flex items-baseline justify-between gap-2">
                            <div>
                                <p id="estTotalTitle" class="text-[12.5px] font-semibold text-ink">
                                    {{ $deliverySettings->hasUnconfiguredCharges() ? 'Estimated base fee' : 'Estimated delivery total' }}
                                </p>
                                <p id="estFootnote" class="mt-0.5 text-[11px] text-muted">
                                    {{ $deliverySettings->hasUnconfiguredCharges() ? 'Unconfigured additional charges may apply.' : 'Includes all configured surcharges.' }}
                                </p>
                            </div>
                            <strong id="estTotalValue" class="font-serif text-[22px] font-semibold text-wine-dark whitespace-nowrap">
                                LKR {{ number_format((float) ($firstZone?->base_rate ?? 0)) }}
                            </strong>
                        </div>
                    </div>
                @endif
            </div>
        </x-ws.card>
    </div>
</div>
