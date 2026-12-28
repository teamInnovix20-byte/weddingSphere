{{-- ================================================================
     TAB 3: DELIVERY RATES — Clean Service Area Rate Management Table
     (Event-specific delivery charges & crew are managed per reservation)
     ================================================================ --}}
<div>
    <x-ws.card class="overflow-hidden" aria-labelledby="delivery-rates-heading">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/70 px-5 py-4">
            <div>
                <h2 id="delivery-rates-heading" class="font-serif text-[21px] font-semibold text-ink">
                    Delivery rates
                </h2>
                <p class="mt-0.5 text-[12px] text-muted">
                    Manage standard delivery service areas and base rates in LKR. New locations added on reservations appear here automatically.
                </p>
            </div>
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

                <button type="submit" class="inline-flex h-9 items-center justify-center rounded-lg border border-line bg-white px-3.5 text-[12px] font-semibold text-wine-dark transition hover:bg-chip cursor-pointer">
                    Apply
                </button>
            </div>
        </form>

        {{-- Service Area Rate Table --}}
        @if ($deliveryZones->isEmpty())
            <div class="px-6 py-10 text-center">
                <p class="font-serif text-[17px] font-semibold text-ink">No delivery zones configured</p>
                <p class="mt-1 text-[12px] text-muted">Add service areas and base delivery rates in LKR to reuse across reservations.</p>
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
                                            class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark cursor-pointer"
                                        >
                                            <x-ws.icon name="edit" :size="12" /> Edit
                                        </button>
                                        <form method="POST" action="{{ route('vendor.rental.delivery-zones.toggle', $zone) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                type="submit"
                                                class="inline-flex h-8 items-center rounded-lg border border-line bg-white px-2.5 text-[11px] font-semibold text-muted transition hover:border-wine/40 hover:text-wine-dark cursor-pointer"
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
                                                class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3262f]/40 hover:bg-[#fde3e3]/60 hover:text-[#b3262f] cursor-pointer"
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
</div>
