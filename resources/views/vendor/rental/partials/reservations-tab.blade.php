{{-- ================================================================
     TAB 2: RESERVATIONS — Toolbar, 3 KPIs, List/Calendar View,
     Selected Booking Inspector, Conflict Warnings, Utilization Bar,
     and Real DB-Backed Equipment Preparation Checklists
     ================================================================ --}}
@php
    $buildResUrl = fn (array $overrides = []) => route('vendor.rental', array_merge([
        'tab' => 'reservations',
        'res_q' => $resFilters['q'] !== '' ? $resFilters['q'] : null,
        'res_status' => $resFilters['status'] !== 'all' ? $resFilters['status'] : null,
        'res_view' => $resFilters['view'] !== 'list' ? $resFilters['view'] : null,
        'res_start' => $resFilters['start'],
        'res_end' => $resFilters['end'],
        'reservation' => $selectedReservation?->id,
    ], $overrides));
@endphp

<div class="space-y-5">
    {{-- Toolbar Row (matching PDF Page 3) --}}
    <form method="GET" action="{{ route('vendor.rental') }}" class="flex flex-col gap-2.5 xl:flex-row xl:items-center xl:justify-between">
        <input type="hidden" name="tab" value="reservations">
        <input type="hidden" name="res_view" value="{{ $resFilters['view'] }}">

        <div class="flex flex-wrap items-center gap-2.5">
            <x-ws.btn variant="primary" size="md" icon="plus" data-open-modal="reserveEquipmentModal">
                Reserve equipment
            </x-ws.btn>

            <div class="flex items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 py-1.5 text-[11.5px]">
                <x-ws.icon name="calendar" :size="13" class="shrink-0 text-wine" />
                <label for="res-start-date" class="sr-only">Filter start date</label>
                <input
                    id="res-start-date"
                    type="date"
                    name="res_start"
                    value="{{ $resFilters['start'] }}"
                    onchange="this.form.submit()"
                    class="w-[112px] bg-transparent text-[11.5px] font-medium text-ink outline-none"
                >
                <span class="text-muted-2">&ndash;</span>
                <label for="res-end-date" class="sr-only">Filter end date</label>
                <input
                    id="res-end-date"
                    type="date"
                    name="res_end"
                    value="{{ $resFilters['end'] }}"
                    onchange="this.form.submit()"
                    class="w-[112px] bg-transparent text-[11.5px] font-medium text-ink outline-none"
                >
            </div>
        </div>

        <div class="flex flex-1 flex-wrap items-center gap-2 xl:justify-end">
            <div class="relative min-w-[210px] flex-1 xl:max-w-[300px]">
                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-muted-2">
                    <x-ws.icon name="search" :size="14" />
                </span>
                <label for="res-search" class="sr-only">Search reservations</label>
                <input
                    id="res-search"
                    type="search"
                    name="res_q"
                    value="{{ $resFilters['q'] }}"
                    placeholder="Search by event name, booking ID or equipment..."
                    class="h-9 w-full rounded-lg border border-line bg-white pl-8 pr-3 text-[12px] text-ink outline-none focus:border-wine/45 focus:ring-2 focus:ring-wine/10"
                >
            </div>

            <div class="relative">
                <label for="res-status-filter" class="sr-only">Filter by reservation status</label>
                <select
                    id="res-status-filter"
                    name="res_status"
                    onchange="this.form.submit()"
                    class="h-9 cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] font-medium text-ink outline-none focus:border-wine/45"
                >
                    <option value="all" @selected($resFilters['status'] === 'all')>Status: All</option>
                    <option value="confirmed" @selected($resFilters['status'] === 'confirmed')>Confirmed</option>
                    <option value="pending" @selected($resFilters['status'] === 'pending')>Pending / Hold</option>
                    <option value="expired" @selected($resFilters['status'] === 'expired')>Expired holds</option>
                    <option value="cancelled" @selected($resFilters['status'] === 'cancelled')>Cancelled</option>
                </select>
                <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
            </div>

            <button type="submit" class="inline-flex h-9 items-center rounded-lg border border-line bg-bg-soft px-3 text-[11.5px] font-semibold text-wine-dark hover:bg-chip">
                Filter
            </button>

            <div class="inline-flex overflow-hidden rounded-lg border border-line bg-white" role="group" aria-label="Reservations view mode">
                <a
                    href="{{ $buildResUrl(['res_view' => 'list']) }}"
                    class="inline-flex h-9 items-center gap-1.5 px-3 text-[12px] font-semibold transition {{ $resFilters['view'] === 'list' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine' }}"
                >
                    <x-ws.icon name="list" :size="14" /> List
                </a>
                <a
                    href="{{ $buildResUrl(['res_view' => 'calendar']) }}"
                    class="inline-flex h-9 items-center gap-1.5 px-3 text-[12px] font-semibold transition {{ $resFilters['view'] === 'calendar' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine' }}"
                >
                    <x-ws.icon name="calendar" :size="14" /> Calendar
                </a>
            </div>
        </div>
    </form>

    {{-- 3 Compact Reservation KPI Cards --}}
    <section aria-label="Reservation statistics" class="grid grid-cols-1 gap-3.5 sm:grid-cols-3">
        <x-ws.card class="flex items-center gap-3.5 p-4">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#e0efe2] text-[#2f7544]">
                <x-ws.icon name="calendar-check" :size="18" />
            </span>
            <div>
                <span class="block font-serif text-[26px] font-semibold leading-none text-ink">{{ $reservationKpis['confirmed'] }}</span>
                <span class="mt-1 block text-[11.5px] text-muted">Confirmed reservations</span>
            </div>
        </x-ws.card>

        <x-ws.card class="flex items-center justify-between gap-3.5 p-4">
            <div class="flex items-center gap-3.5">
                <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#fdebc9] text-[#8a6410]">
                    <x-ws.icon name="clock" :size="18" />
                </span>
                <div>
                    <span class="block font-serif text-[26px] font-semibold leading-none text-ink">{{ $reservationKpis['pending'] }}</span>
                    <span class="mt-1 block text-[11.5px] text-muted">
                        Tentative holds
                        @if (($reservationKpis['expired_holds'] ?? 0) > 0)
                            <span class="font-semibold text-[#b3262f]">&bull; {{ $reservationKpis['expired_holds'] }} expired</span>
                        @endif
                    </span>
                </div>
            </div>
            @if (($reservationKpis['expired_holds'] ?? 0) > 0)
                <form method="POST" action="{{ route('vendor.rental.reservations.expire-holds') }}">
                    @csrf
                    <x-ws.btn type="submit" variant="outline" size="sm">Release expired</x-ws.btn>
                </form>
            @endif
        </x-ws.card>

        <x-ws.card class="flex items-center gap-3.5 p-4">
            <span class="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#f6e3e0] text-wine">
                <x-ws.icon name="wrench" :size="18" />
            </span>
            <div>
                <span class="block font-serif text-[26px] font-semibold leading-none text-ink">{{ $reservationKpis['needs_preparation'] }}</span>
                <span class="mt-1 block text-[11.5px] text-muted">Needs preparation</span>
            </div>
        </x-ws.card>
    </section>

    {{-- Main Two-Column Reservation Master-Detail (List or Calendar + Selected Detail Panel) --}}
    <div class="grid grid-cols-1 gap-5 xl:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">

        {{-- LEFT: Reservations List OR Calendar View --}}
        <x-ws.card class="overflow-hidden">
            @if ($resFilters['view'] === 'list')
                <div class="flex items-center justify-between border-b border-line/70 px-5 py-3.5">
                    <h2 class="font-serif text-[18px] font-semibold text-ink">
                        Reservations
                        @if ($resFilters['start'] || $resFilters['end'])
                            <span class="font-sans text-[12px] font-normal text-muted">
                                ({{ $resFilters['start'] ? \Carbon\Carbon::parse($resFilters['start'])->format('d M') : 'Start' }}
                                &ndash;
                                {{ $resFilters['end'] ? \Carbon\Carbon::parse($resFilters['end'])->format('d M Y') : 'Open' }})
                            </span>
                        @endif
                    </h2>
                    <span class="text-[11px] font-medium text-muted">{{ $reservations->count() }} {{ $reservations->count() === 1 ? 'booking' : 'bookings' }}</span>
                </div>

                @if ($reservations->isEmpty())
                    <div class="px-6 py-12 text-center">
                        <p class="font-serif text-[17px] font-semibold text-ink">No reservations found</p>
                        <p class="mt-1 text-[12px] text-muted">Create a reservation or clear your active filters.</p>
                        <div class="mt-4 flex justify-center gap-2">
                            <x-ws.btn variant="outline" size="sm" href="{{ route('vendor.rental', ['tab' => 'reservations']) }}">Clear filters</x-ws.btn>
                            <x-ws.btn variant="primary" size="sm" icon="plus" data-open-modal="reserveEquipmentModal">Reserve equipment</x-ws.btn>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[420px] border-collapse text-left">
                            <thead>
                                <tr class="border-b border-line/70 bg-[#fcf7f5] text-[11px] font-semibold text-muted">
                                    <th class="py-2.5 pl-5 pr-3">Event name</th>
                                    <th class="px-3 py-2.5">Dates</th>
                                    <th class="py-2.5 pl-3 pr-5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/60 text-[12.5px]">
                                @foreach ($reservations as $res)
                                    @php
                                        $isSelected = $selectedReservation && $selectedReservation->id === $res->id;
                                        $isExpired = $res->isExpiredHold();
                                        $resBadgeTone = $isExpired
                                            ? 'red'
                                            : match ($res->status) {
                                                'confirmed' => 'green',
                                                'cancelled' => 'red',
                                                default => 'gold',
                                            };
                                        $resBadgeIcon = $isExpired
                                            ? 'clock'
                                            : match ($res->status) {
                                                'confirmed' => 'check',
                                                'cancelled' => 'x',
                                                default => 'clock',
                                            };
                                        $resBadgeLabel = $isExpired
                                            ? 'Expired hold'
                                            : (\App\Models\RentalReservation::STATUSES[$res->status] ?? ucfirst($res->status));
                                    @endphp
                                    <tr class="transition {{ $isSelected ? 'bg-bg-soft/90' : 'hover:bg-bg-soft/45' }}">
                                        <td class="py-3.5 pl-5 pr-3">
                                            <a
                                                href="{{ $buildResUrl(['reservation' => $res->id]) }}"
                                                class="block focus:outline-none"
                                            >
                                                <span class="block font-semibold {{ $isSelected ? 'text-wine-dark' : 'text-ink' }}">
                                                    {{ $res->event_name }}
                                                </span>
                                                <span class="font-mono text-[10.5px] text-muted">{{ $res->booking_reference }}</span>
                                            </a>
                                        </td>
                                        <td class="px-3 py-3.5 whitespace-nowrap text-[12px] text-muted">
                                            @if ($res->start_date && $res->end_date && $res->start_date->equalTo($res->end_date))
                                                {{ $res->start_date->format('d M Y') }}
                                            @else
                                                {{ $res->start_date?->format('d') }}&ndash;{{ $res->end_date?->format('d M Y') }}
                                            @endif
                                        </td>
                                        <td class="py-3.5 pl-3 pr-5 whitespace-nowrap">
                                            <a href="{{ $buildResUrl(['reservation' => $res->id]) }}" class="flex items-center justify-between gap-2">
                                                <x-ws.badge :tone="$resBadgeTone" :icon="$resBadgeIcon" class="normal-case text-[10.5px] px-2.5 py-1">
                                                    {{ $resBadgeLabel }}
                                                </x-ws.badge>
                                                <x-ws.icon name="chevron-right" :size="14" class="{{ $isSelected ? 'text-wine-dark' : 'text-muted-2' }}" />
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @else
                {{-- Calendar View --}}
                @php
                    $daysInMonth = $calendarMonth->daysInMonth;
                    $startOffset = $calendarMonth->dayOfWeekIso - 1;
                    $prevMonth = $calendarMonth->copy()->subMonth()->format('Y-m');
                    $nextMonth = $calendarMonth->copy()->addMonth()->format('Y-m');
                @endphp
                <div class="p-5">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="font-serif text-[18px] font-semibold text-ink">{{ $calendarMonth->format('F Y') }}</h2>
                            <p class="text-[11px] text-muted">Click any reservation pill to inspect allocated stock</p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a href="{{ $buildResUrl(['cal_month' => $prevMonth]) }}" class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-ink hover:bg-bg-soft" aria-label="Previous month">
                                <x-ws.icon name="chevron-left" :size="14" />
                            </a>
                            <a href="{{ $buildResUrl(['cal_month' => $nextMonth]) }}" class="inline-flex size-8 items-center justify-center rounded-lg border border-line bg-white text-ink hover:bg-bg-soft" aria-label="Next month">
                                <x-ws.icon name="chevron-right" :size="14" />
                            </a>
                        </div>
                    </div>

                    <div class="mt-4 grid grid-cols-7 gap-1 text-center text-[10px] font-bold uppercase text-muted-2">
                        <span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span><span>Sun</span>
                    </div>

                    <div class="mt-2 grid grid-cols-7 gap-1.5">
                        @for ($empty = 0; $empty < $startOffset; $empty++)
                            <div class="min-h-[68px] rounded-lg bg-bg-soft/30"></div>
                        @endfor

                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $iso = $calendarMonth->copy()->day($day)->toDateString();
                                $dayReservations = $reservations->filter(fn ($r) => $r->start_date && $r->end_date && $r->start_date->toDateString() <= $iso && $r->end_date->toDateString() >= $iso);
                            @endphp
                            <div class="min-h-[68px] rounded-lg border border-line/70 bg-white p-1.5">
                                <span class="block text-[10.5px] font-semibold text-muted">{{ $day }}</span>
                                <div class="mt-1 space-y-1">
                                    @foreach ($dayReservations->take(2) as $dayRes)
                                        @php
                                            $pillCls = match ($dayRes->status) {
                                                'confirmed' => 'bg-wine-dark text-white',
                                                'cancelled' => 'bg-[#fde3e3] text-[#b3262f]',
                                                default => 'bg-[#fdebc9] text-[#7a5a14]',
                                            };
                                        @endphp
                                        <a
                                            href="{{ $buildResUrl(['reservation' => $dayRes->id, 'cal_month' => $calendarMonth->format('Y-m')]) }}"
                                            class="block truncate rounded px-1.5 py-0.5 text-[9.5px] font-semibold {{ $pillCls }}"
                                            title="{{ $dayRes->event_name }} ({{ $dayRes->booking_reference }})"
                                        >
                                            {{ $dayRes->event_name }}
                                        </a>
                                    @endforeach
                                    @if ($dayReservations->count() > 2)
                                        <span class="block text-[9px] font-semibold text-muted">+{{ $dayReservations->count() - 2 }} more</span>
                                    @endif
                                </div>
                            </div>
                        @endfor
                    </div>
                </div>
            @endif
        </x-ws.card>

        {{-- RIGHT: Selected Reservation Details + Conflict Warnings + Utilization Bar --}}
        <x-ws.card class="flex flex-col justify-between p-5">
            @if (! $selectedReservation)
                <div class="py-12 text-center">
                    <p class="font-serif text-[18px] font-semibold text-ink">Select a reservation</p>
                    <p class="mt-1 text-[12px] text-muted">Choose a booking from the list or calendar to inspect equipment allocations and remaining availability.</p>
                </div>
            @else
                @php
                    $selExpired = $selectedReservation->isExpiredHold();
                    $selTone = $selExpired
                        ? 'red'
                        : match ($selectedReservation->status) {
                            'confirmed' => 'green',
                            'cancelled' => 'red',
                            default => 'gold',
                        };
                    $daysCount = $selectedReservation->durationDays();
                    $selTotalValue = $selectedReservation->totalValue();
                    $editResPayload = [
                        'id' => $selectedReservation->id,
                        'event_name' => $selectedReservation->event_name,
                        'client_name' => $selectedReservation->client_name ?? '',
                        'venue' => $selectedReservation->venue ?? '',
                        'vendor_inquiry_id' => $selectedReservation->vendor_inquiry_id,
                        'start_date' => $selectedReservation->start_date?->toDateString(),
                        'end_date' => $selectedReservation->end_date?->toDateString(),
                        'status' => $selectedReservation->status,
                        'hold_expires_at' => $selectedReservation->hold_expires_at?->format('Y-m-d\TH:i'),
                        'notes' => $selectedReservation->notes ?? '',
                        'items' => $selectedReservation->items->map(fn ($i) => [
                            'equipment_id' => $i->rental_equipment_id,
                            'quantity' => $i->quantity,
                        ])->values()->all(),
                        'update_url' => route('vendor.rental.reservations.update', $selectedReservation),
                    ];
                @endphp
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/70 pb-3.5">
                        <div class="min-w-0">
                            <h2 class="font-serif text-[20px] font-semibold text-ink">{{ $selectedReservation->event_name }}</h2>
                            <div class="mt-1.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11.5px] text-muted">
                                <span class="inline-flex items-center gap-1">
                                    <x-ws.icon name="calendar" :size="12" class="text-wine" />
                                    {{ $selectedReservation->start_date?->format('d') }}&ndash;{{ $selectedReservation->end_date?->format('d M Y') }}
                                    ({{ $daysCount }} {{ $daysCount === 1 ? 'day' : 'days' }})
                                </span>
                                @if ($selectedReservation->venue)
                                    <span class="inline-flex items-center gap-1">
                                        <x-ws.icon name="map-pin" :size="12" class="text-wine" />
                                        {{ $selectedReservation->venue }}
                                    </span>
                                @endif
                                @if ($selectedReservation->client_name)
                                    <span>&bull; {{ $selectedReservation->client_name }}</span>
                                @endif
                                @if ($selectedReservation->inquiry)
                                    <span class="rounded bg-chip px-1.5 py-0.5 font-mono text-[10px] font-semibold text-wine-dark">
                                        Linked: {{ $selectedReservation->inquiry->reference_code }}
                                    </span>
                                @endif
                            </div>
                            @if ($selectedReservation->status === 'pending' && $selectedReservation->hold_expires_at)
                                <p class="mt-1 text-[11px] font-medium {{ $selExpired ? 'text-[#b3262f]' : 'text-[#8a6410]' }}">
                                    {{ $selExpired ? 'Tentative hold expired ' : 'Hold expires ' }}{{ $selectedReservation->hold_expires_at->format('d M Y, H:i') }}
                                </p>
                            @endif
                        </div>

                        <div class="flex flex-col items-end gap-1.5">
                            <span class="rounded-md border border-line bg-bg-soft px-2 py-0.5 font-mono text-[11px] font-semibold text-wine-dark">
                                {{ $selectedReservation->booking_reference }}
                            </span>
                            <x-ws.badge :tone="$selTone" class="normal-case text-[10.5px] px-2.5 py-1">
                                {{ $selExpired ? 'Expired hold' : (\App\Models\RentalReservation::STATUSES[$selectedReservation->status] ?? ucfirst($selectedReservation->status)) }}
                            </x-ws.badge>
                        </div>
                    </div>

                    {{-- Allocated Equipment Table --}}
                    <div class="mt-4 overflow-x-auto rounded-xl border border-line/80">
                        <table class="w-full border-collapse text-left text-[12px]">
                            <thead>
                                <tr class="border-b border-line/70 bg-[#fcf7f5] text-[11px] font-semibold text-muted">
                                    <th class="py-2.5 pl-3.5 pr-2">Equipment</th>
                                    <th class="px-2 py-2.5 text-center">Allocated</th>
                                    <th class="px-2 py-2.5 text-right">Booked total</th>
                                    <th class="py-2.5 pl-2 pr-3.5 text-right">Remaining</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line/60">
                                @forelse ($selectedReservation->items as $resItem)
                                    @php
                                        $eq = $resItem->equipment;
                                        $rem = $eq ? ($selectedReservationMetrics[$eq->id]['available'] ?? 0) : 0;
                                    @endphp
                                    <tr>
                                        <td class="py-2.5 pl-3.5 pr-2">
                                            <div class="flex items-center gap-2.5">
                                                @if ($eq)
                                                    <img
                                                        src="{{ $eq->image_url }}"
                                                        alt="{{ $eq->name }}"
                                                        onerror="this.onerror=null;this.src='{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}';"
                                                        class="h-8 w-10 aspect-[4/3] shrink-0 rounded-md border border-line/70 bg-bg-soft object-cover"
                                                        loading="lazy"
                                                        decoding="async"
                                                    >
                                                    <span class="font-medium text-ink">{{ $eq->name }}</span>
                                                @else
                                                    <span class="text-muted">Archived item</span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-2 py-2.5 text-center font-semibold text-ink">{{ $resItem->quantity }}</td>
                                        <td class="px-2 py-2.5 text-right text-muted whitespace-nowrap">
                                            LKR {{ number_format((float) $resItem->line_total) }}
                                        </td>
                                        <td class="py-2.5 pl-2 pr-3.5 text-right font-semibold {{ $rem <= 0 ? 'text-[#b3262f]' : 'text-[#2f7544]' }}">
                                            {{ $rem }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-3.5 py-4 text-center text-muted">No equipment allocated yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($selTotalValue > 0)
                                <tfoot>
                                    <tr class="border-t border-line/70 bg-bg-soft/55 text-[12px]">
                                        <td colspan="2" class="py-2.5 pl-3.5 font-semibold text-ink">Booked equipment total</td>
                                        <td class="px-2 py-2.5 text-right font-serif text-[14.5px] font-semibold text-wine-dark whitespace-nowrap">
                                            LKR {{ number_format($selTotalValue) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

                    {{-- ============================================================
                         DELIVERY CHARGES & RESERVATION COST SUMMARY
                         Exact Order: Basic Delivery Rate -> Additional Charges ->
                         Crew Requirements -> Total Delivery Cost -> Cost Summary -> Grand Total
                         ============================================================ --}}
                    @if ($selectedReservationDelivery)
                        @php
                            $del = $selectedReservationDelivery;
                            $isDelConfigured = (bool) $del['is_configured'];
                            $isCancelledRes = $selectedReservation->status === 'cancelled';
                            $openDelFormInitially = ! $isCancelledRes && (
                                $errors->has('rental_delivery_zone_id')
                                || $errors->has('new_zone_service_area')
                                || $errors->has('new_zone_base_rate')
                                || $errors->has('new_zone_included_service')
                                || $errors->has('confirm_price_change')
                                || $errors->has('delivery')
                            );
                            $zoneChoices = $activeDeliveryZones->keyBy('id');
                            if ($selectedReservation->deliveryZone && ! $zoneChoices->has($selectedReservation->deliveryZone->id)) {
                                $zoneChoices->put($selectedReservation->deliveryZone->id, $selectedReservation->deliveryZone);
                            }
                            $zoneChoices = $zoneChoices->values();
                            $selectedZoneId = old('rental_delivery_zone_id', $del['zone_id'] ?? ($zoneChoices->isEmpty() ? '__new__' : ''));
                            $isCreatingNewZone = (string) $selectedZoneId === '__new__';
                            $initialBaseRateInput = old('delivery_base_rate', $del['base_rate'] !== null ? (string) ((float) $del['base_rate']) : '');
                            $initialFuelRateInput = old('fuel_surcharge_rate', $del['fuel_surcharge_rate'] !== null ? (string) ((float) $del['fuel_surcharge_rate']) : '');
                            $initialDistRateInput = old('extra_distance_rate', $del['extra_distance_rate'] !== null ? (string) ((float) $del['extra_distance_rate']) : '');
                            $initialTripRateInput = old('additional_trip_rate', $del['additional_trip_rate'] !== null ? (string) ((float) $del['additional_trip_rate']) : '');
                            $initialCrewRateInput = old('crew_charge_rate', $del['crew_charge_rate'] !== null ? (string) ((float) $del['crew_charge_rate']) : '');
                            $delCalcConfig = [
                                'equipment_total' => (float) $selTotalValue,
                                'zones' => $zoneChoices->mapWithKeys(fn ($z) => [(string) $z->id => [
                                    'name' => $z->service_area,
                                    'base_rate' => (float) $z->base_rate,
                                ]])->all(),
                            ];
                        @endphp

                        {{-- 3–6. Delivery Charges Card --}}
                        <div
                            data-reservation-delivery-card
                            data-delivery-config="{{ json_encode($delCalcConfig) }}"
                            class="mt-4 rounded-xl border border-line/80 bg-[#fffdfb] p-4"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-line/70">
                                <div class="flex items-center gap-2">
                                    <x-ws.icon name="truck" :size="16" class="text-wine" />
                                    <h3 class="font-serif text-[16px] font-semibold text-wine-dark">Delivery charges</h3>
                                    @if ($isCancelledRes && $isDelConfigured)
                                        <span class="rounded-full bg-chip px-2 py-0.5 text-[10px] font-semibold text-muted">Historical</span>
                                    @elseif ($isDelConfigured)
                                        <span class="rounded-full bg-[#e0efe2] px-2 py-0.5 text-[10px] font-semibold text-[#2f7544]">Saved</span>
                                    @else
                                        <span class="rounded-full bg-[#fdebc9] px-2 py-0.5 text-[10px] font-semibold text-[#8a6410]">Unconfigured</span>
                                    @endif
                                </div>

                                @if (! $isCancelledRes)
                                    <button
                                        type="button"
                                        id="toggleDeliveryEditBtn"
                                        class="inline-flex items-center gap-1.5 rounded-lg border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-wine-dark transition hover:border-wine/40 hover:bg-bg-soft cursor-pointer"
                                    >
                                        <x-ws.icon name="edit" :size="12" />
                                        <span id="toggleDeliveryEditLabel">{{ $isDelConfigured ? 'Edit delivery details' : 'Configure delivery details' }}</span>
                                    </button>
                                @endif
                            </div>

                            {{-- READ-ONLY DELIVERY SUMMARY VIEW --}}
                            <div id="resDeliveryReadView" class="{{ $openDelFormInitially ? 'hidden' : '' }} mt-3 space-y-3.5 text-[12px]">
                                @if (! $isDelConfigured)
                                    <div class="rounded-lg border border-[#efd7a8] bg-[#fef7e6] px-3.5 py-2.5 text-[11.5px] text-[#7a5a14]">
                                        <p class="font-semibold">Delivery charges have not been configured for this reservation yet.</p>
                                        <p class="mt-0.5">
                                            @if ($activeDeliveryZones->isEmpty())
                                                No delivery zones are configured yet. Click <strong>Configure delivery details</strong> to add a new delivery location (it will automatically sync to Delivery Rates).
                                            @elseif ($del['suggested_zone_name'])
                                                Suggested zone for <strong>{{ $selectedReservation->venue ?: 'this venue' }}</strong>: <strong>{{ $del['suggested_zone_name'] }}</strong> (LKR {{ number_format((float) $del['base_rate']) }}). Click <strong>Configure delivery details</strong> to review and save.
                                            @else
                                                Click <strong>Configure delivery details</strong> to select an existing delivery zone or add a new delivery location, optional surcharges, and crew requirements.
                                            @endif
                                        </p>
                                    </div>
                                @else
                                    {{-- 2. Basic Delivery Rate --}}
                                    <div class="space-y-1.5">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Basic delivery rate</p>
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="flex items-start gap-2 min-w-0">
                                                <x-ws.icon name="map-pin" :size="14" class="mt-0.5 shrink-0 text-wine" />
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-ink">{{ $del['zone_name'] }}</p>
                                                    <p class="truncate text-[11px] text-muted">{{ $selectedReservation->venue ?: 'Venue not specified' }}</p>
                                                </div>
                                            </div>
                                            <strong class="shrink-0 font-semibold text-ink whitespace-nowrap">
                                                LKR {{ number_format((float) $del['base_rate']) }}
                                            </strong>
                                        </div>
                                    </div>

                                    {{-- 3. Additional Charges --}}
                                    <div class="space-y-1.5 border-t border-line/60 pt-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Additional charges</p>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-muted">
                                                Fuel surcharge
                                                @if (! $del['apply_fuel_surcharge'])
                                                    <span class="text-[10.5px] text-muted-2">(not applied)</span>
                                                @endif
                                            </span>
                                            <span class="font-medium text-ink whitespace-nowrap">LKR {{ number_format((float) $del['applied_fuel_surcharge']) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-muted">Extra distance &ndash; {{ rtrim(rtrim(number_format((float) $del['extra_distance_km'], 2, '.', ''), '0'), '.') ?: '0' }} km</span>
                                            <span class="font-medium text-ink whitespace-nowrap">LKR {{ number_format((float) $del['applied_extra_distance_cost']) }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-muted">Additional trips &ndash; {{ (int) $del['additional_trips'] }}</span>
                                            <span class="font-medium text-ink whitespace-nowrap">LKR {{ number_format((float) $del['applied_additional_trip_cost']) }}</span>
                                        </div>
                                    </div>

                                    {{-- 4. Crew Requirements --}}
                                    <div class="space-y-1.5 border-t border-line/60 pt-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Crew requirements</p>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="inline-flex items-center gap-1.5 font-medium text-ink">
                                                <x-ws.icon name="users" :size="14" class="shrink-0 text-wine" />
                                                {{ $del['crew_requirement_label'] }}
                                            </span>
                                            @if ($del['crew_dispatch_enabled'])
                                                <span class="rounded-full bg-[#e0efe2] px-2 py-0.5 text-[10px] font-semibold text-[#2f7544]">Required</span>
                                            @else
                                                <span class="rounded-full bg-chip px-2 py-0.5 text-[10px] font-semibold text-muted">Disabled</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-muted">Crew quantity</span>
                                            <span class="font-medium text-ink">{{ (int) $del['crew_quantity'] }}</span>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-muted">Setup / breakdown charge</span>
                                            <span class="font-medium text-ink whitespace-nowrap">LKR {{ number_format((float) $del['applied_crew_charge']) }}</span>
                                        </div>
                                        @if ($del['crew_notes'] !== '')
                                            <p class="rounded-lg bg-bg-soft/70 px-2.5 py-1.5 text-[11px] text-muted">
                                                <strong class="font-semibold text-ink">Notes:</strong> {{ $del['crew_notes'] }}
                                            </p>
                                        @endif
                                    </div>

                                    {{-- 5. Total Delivery Cost --}}
                                    <div class="flex items-center justify-between border-t border-line/70 pt-3">
                                        <span class="text-[12.5px] font-semibold text-ink">Total delivery cost</span>
                                        <strong class="font-serif text-[16px] font-semibold text-wine-dark whitespace-nowrap">
                                            LKR {{ number_format((float) $del['delivery_total']) }}
                                        </strong>
                                    </div>
                                @endif
                            </div>

                            {{-- EDIT DELIVERY DETAILS FORM --}}
                            @if (! $isCancelledRes)
                                <form
                                    id="resDeliveryForm"
                                    method="POST"
                                    action="{{ route('vendor.rental.reservations.delivery.update', $selectedReservation) }}"
                                    class="{{ $openDelFormInitially ? '' : 'hidden' }} mt-3.5 space-y-4 text-[12px]"
                                >
                                    @csrf
                                    @method('PUT')

                                    {{-- 2. Basic Delivery Rate & Inline New Location Support --}}
                                    <div class="space-y-2.5">
                                        <div class="flex items-center justify-between">
                                            <label for="res-del-zone" class="text-[11px] font-semibold uppercase tracking-wide text-muted">
                                                Basic delivery rate
                                            </label>
                                            <span id="resDelLiveBase" class="font-semibold text-wine-dark">
                                                {{ $del['base_rate'] !== null ? 'LKR '.number_format((float) $del['base_rate']) : 'Select location' }}
                                            </span>
                                        </div>

                                        <div class="relative">
                                            <select
                                                id="res-del-zone"
                                                name="rental_delivery_zone_id"
                                                required
                                                class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] font-medium text-ink outline-none focus:border-wine"
                                            >
                                                <option value="">Select delivery service area...</option>
                                                @foreach ($zoneChoices as $z)
                                                    <option value="{{ $z->id }}" @selected((string) $selectedZoneId === (string) $z->id)>
                                                        {{ $z->service_area }} &mdash; LKR {{ number_format((float) $z->base_rate) }}{{ ! $z->is_active ? ' (Inactive)' : '' }}
                                                    </option>
                                                @endforeach
                                                <option value="__new__" @selected($isCreatingNewZone)>+ Add new delivery location...</option>
                                            </select>
                                            <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                                        </div>

                                        <p class="text-[11px] text-muted">
                                            Event venue: <strong class="text-ink">{{ $selectedReservation->venue ?: 'Not specified' }}</strong>
                                            @if (! $isDelConfigured && $del['suggested_zone_name'])
                                                &bull; <span class="font-medium text-[#2f7544]">Auto-matched to {{ $del['suggested_zone_name'] }}</span>
                                            @endif
                                        </p>

                                        {{-- Existing Zone: Optional Per-Reservation Base Rate Override (never alters standard catalog rate) --}}
                                        <div id="resDelExistingRateWrap" class="{{ $isCreatingNewZone ? 'hidden' : '' }}">
                                            <label for="res-del-base-override" class="block text-[11px] font-semibold text-ink">
                                                Reservation base delivery rate (LKR)
                                            </label>
                                            <input
                                                id="res-del-base-override"
                                                type="number"
                                                name="delivery_base_rate"
                                                min="0"
                                                max="100000000"
                                                step="100"
                                                value="{{ $initialBaseRateInput }}"
                                                placeholder="Auto-filled from selected delivery zone"
                                                class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine"
                                            >
                                            <p class="mt-0.5 text-[10.5px] text-muted">
                                                Pre-filled from the selected delivery zone. Adjusting this applies to this reservation only without changing the standard zone rate.
                                            </p>
                                        </div>

                                        {{-- Inline New Delivery Location Fields (Synced to rental_delivery_zones on save) --}}
                                        <div id="resDelNewZoneFields" class="{{ $isCreatingNewZone ? '' : 'hidden' }} space-y-2.5 rounded-xl border border-wine/25 bg-bg-soft/65 p-3">
                                            <p class="text-[11px] font-semibold text-wine-dark">
                                                Add new delivery location (saved as Active in Delivery Rates upon save)
                                            </p>
                                            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                                <div>
                                                    <label for="res-new-zone-area" class="block text-[11px] font-semibold text-ink">Service area name <span class="text-[#c43d4b]">*</span></label>
                                                    <input
                                                        id="res-new-zone-area"
                                                        type="text"
                                                        name="new_zone_service_area"
                                                        maxlength="140"
                                                        value="{{ old('new_zone_service_area') }}"
                                                        placeholder="e.g. Kandy, Galle Fort"
                                                        @if ($isCreatingNewZone) required @endif
                                                        class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine"
                                                    >
                                                </div>
                                                <div>
                                                    <label for="res-new-zone-rate" class="block text-[11px] font-semibold text-ink">Basic delivery rate (LKR) <span class="text-[#c43d4b]">*</span></label>
                                                    <input
                                                        id="res-new-zone-rate"
                                                        type="number"
                                                        name="new_zone_base_rate"
                                                        min="0"
                                                        max="100000000"
                                                        step="100"
                                                        value="{{ old('new_zone_base_rate') }}"
                                                        placeholder="e.g. 20000"
                                                        @if ($isCreatingNewZone) required @endif
                                                        class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine"
                                                    >
                                                </div>
                                            </div>
                                            <div>
                                                <label for="res-new-zone-service" class="block text-[11px] font-semibold text-ink">Included service <span class="text-[#c43d4b]">*</span></label>
                                                <input
                                                    id="res-new-zone-service"
                                                    type="text"
                                                    name="new_zone_included_service"
                                                    maxlength="255"
                                                    value="{{ old('new_zone_included_service') }}"
                                                    placeholder="e.g. Standard delivery, unloading & highway tolls"
                                                    @if ($isCreatingNewZone) required @endif
                                                    class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine"
                                                >
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 3. Additional Charges Inputs (Editable Per Reservation) --}}
                                    <div class="space-y-2.5 border-t border-line/60 pt-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Additional charges</p>

                                        {{-- Fuel surcharge --}}
                                        <div class="grid grid-cols-1 gap-2 rounded-lg border border-line/80 bg-white px-3 py-2 sm:grid-cols-[minmax(0,1fr)_130px] sm:items-center">
                                            <label class="flex cursor-pointer items-center gap-2">
                                                <input type="hidden" name="apply_fuel_surcharge" value="0">
                                                <input
                                                    id="res-del-fuel"
                                                    type="checkbox"
                                                    name="apply_fuel_surcharge"
                                                    value="1"
                                                    @checked(old('apply_fuel_surcharge', $del['apply_fuel_surcharge']))
                                                    class="size-4 accent-wine"
                                                >
                                                <span class="font-medium text-ink">Apply fuel surcharge</span>
                                            </label>
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[11px] text-muted">LKR</span>
                                                <input
                                                    id="res-del-fuel-rate"
                                                    type="number"
                                                    name="fuel_surcharge_rate"
                                                    min="0"
                                                    max="100000000"
                                                    step="100"
                                                    value="{{ $initialFuelRateInput }}"
                                                    placeholder="0"
                                                    aria-label="Fuel surcharge amount in LKR"
                                                    class="h-8 w-full rounded-md border border-line bg-field px-2 text-right text-[12px] font-medium text-ink outline-none focus:border-wine focus:bg-white"
                                                >
                                            </div>
                                        </div>

                                        {{-- Extra distance + per-km rate --}}
                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                                            <div class="rounded-lg border border-line/80 bg-white p-2.5">
                                                <div class="flex items-center justify-between">
                                                    <label for="res-del-km" class="text-[11.5px] font-semibold text-ink">Extra distance</label>
                                                    <span id="resDelLiveDist" class="text-[11px] font-semibold text-wine-dark">LKR 0</span>
                                                </div>
                                                <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                                    <div>
                                                        <label for="res-del-km" class="block text-[10px] text-muted">Extra km</label>
                                                        <input
                                                            id="res-del-km"
                                                            type="number"
                                                            name="extra_distance_km"
                                                            min="0"
                                                            max="5000"
                                                            step="1"
                                                            value="{{ old('extra_distance_km', rtrim(rtrim(number_format((float) $del['extra_distance_km'], 2, '.', ''), '0'), '.') ?: '0') }}"
                                                            class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"
                                                        >
                                                    </div>
                                                    <div>
                                                        <label for="res-del-km-rate" class="block text-[10px] text-muted">Rate / km (LKR)</label>
                                                        <input
                                                            id="res-del-km-rate"
                                                            type="number"
                                                            name="extra_distance_rate"
                                                            min="0"
                                                            max="100000000"
                                                            step="50"
                                                            value="{{ $initialDistRateInput }}"
                                                            placeholder="0"
                                                            class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"
                                                        >
                                                    </div>
                                                </div>
                                            </div>

                                            {{-- Additional trips + per-trip rate --}}
                                            <div class="rounded-lg border border-line/80 bg-white p-2.5">
                                                <div class="flex items-center justify-between">
                                                    <label for="res-del-trips" class="text-[11.5px] font-semibold text-ink">Additional trips</label>
                                                    <span id="resDelLiveTrips" class="text-[11px] font-semibold text-wine-dark">LKR 0</span>
                                                </div>
                                                <div class="mt-1.5 grid grid-cols-2 gap-1.5">
                                                    <div>
                                                        <label for="res-del-trips" class="block text-[10px] text-muted">Trips</label>
                                                        <input
                                                            id="res-del-trips"
                                                            type="number"
                                                            name="additional_trips"
                                                            min="0"
                                                            max="50"
                                                            step="1"
                                                            value="{{ old('additional_trips', (int) $del['additional_trips']) }}"
                                                            class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"
                                                        >
                                                    </div>
                                                    <div>
                                                        <label for="res-del-trip-rate" class="block text-[10px] text-muted">Fee / trip (LKR)</label>
                                                        <input
                                                            id="res-del-trip-rate"
                                                            type="number"
                                                            name="additional_trip_rate"
                                                            min="0"
                                                            max="100000000"
                                                            step="100"
                                                            value="{{ $initialTripRateInput }}"
                                                            placeholder="0"
                                                            class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"
                                                        >
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- 4. Crew Requirements Inputs (Editable Per Reservation) --}}
                                    <div class="space-y-2.5 border-t border-line/60 pt-3">
                                        <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Crew requirements</p>

                                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-[minmax(0,1fr)_100px]">
                                            <div>
                                                <label for="res-del-crew-req" class="block text-[11.5px] font-semibold text-ink">Crew type</label>
                                                <div class="relative mt-1">
                                                    <select
                                                        id="res-del-crew-req"
                                                        name="crew_requirement"
                                                        class="h-9 w-full cursor-pointer appearance-none rounded-lg border border-line bg-white pl-3 pr-8 text-[12px] text-ink outline-none focus:border-wine"
                                                    >
                                                        @foreach ($crewRequirements as $cKey => $cLabel)
                                                            <option value="{{ $cKey }}" @selected(old('crew_requirement', $del['crew_requirement']) === $cKey)>{{ $cLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                    <x-ws.icon name="chevron-down" :size="13" class="pointer-events-none absolute right-2.5 top-1/2 -translate-y-1/2 text-muted" />
                                                </div>
                                            </div>
                                            <div>
                                                <label for="res-del-crew-qty" class="block text-[11.5px] font-semibold text-ink">Crew qty</label>
                                                <input
                                                    id="res-del-crew-qty"
                                                    type="number"
                                                    name="crew_quantity"
                                                    min="0"
                                                    max="100"
                                                    value="{{ old('crew_quantity', (int) $del['crew_quantity']) }}"
                                                    class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine"
                                                >
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 gap-2 rounded-lg border border-line/80 bg-white px-3 py-2 sm:grid-cols-[minmax(0,1fr)_130px] sm:items-center">
                                            <label class="flex cursor-pointer items-center gap-2">
                                                <input type="hidden" name="crew_dispatch_enabled" value="0">
                                                <input
                                                    id="res-del-crew-enabled"
                                                    type="checkbox"
                                                    name="crew_dispatch_enabled"
                                                    value="1"
                                                    @checked(old('crew_dispatch_enabled', $del['crew_dispatch_enabled']))
                                                    class="size-4 accent-wine"
                                                >
                                                <span class="font-medium text-ink">Enable crew dispatch &amp; setup/breakdown</span>
                                            </label>
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[11px] text-muted">LKR</span>
                                                <input
                                                    id="res-del-crew-rate"
                                                    type="number"
                                                    name="crew_charge_rate"
                                                    min="0"
                                                    max="100000000"
                                                    step="100"
                                                    value="{{ $initialCrewRateInput }}"
                                                    placeholder="0"
                                                    aria-label="Crew setup and breakdown charge in LKR"
                                                    class="h-8 w-full rounded-md border border-line bg-field px-2 text-right text-[12px] font-medium text-ink outline-none focus:border-wine focus:bg-white"
                                                >
                                            </div>
                                        </div>

                                        <div>
                                            <label for="res-del-crew-notes" class="block text-[11.5px] font-semibold text-ink">Setup &amp; breakdown notes</label>
                                            <textarea
                                                id="res-del-crew-notes"
                                                name="crew_notes"
                                                rows="2"
                                                maxlength="1000"
                                                placeholder="Rigging timing, crew access, or breakdown instructions for this event..."
                                                class="mt-1 w-full rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink outline-none focus:border-wine"
                                            >{{ old('crew_notes', $del['crew_notes']) }}</textarea>
                                        </div>
                                    </div>

                                    {{-- Live Total Delivery Preview --}}
                                    <div class="flex items-center justify-between rounded-lg border border-line/70 bg-bg-soft/75 px-3.5 py-2.5">
                                        <span class="font-semibold text-ink">Calculated delivery total</span>
                                        <strong id="resDelLiveTotal" class="font-serif text-[16px] font-semibold text-wine-dark">
                                            LKR {{ number_format((float) $del['delivery_total']) }}
                                        </strong>
                                    </div>

                                    @if ($selectedReservation->status === 'confirmed' && $isDelConfigured)
                                        <label class="flex cursor-pointer items-start gap-2 rounded-lg border border-[#efd7a8] bg-[#fef7e6] px-3 py-2 text-[11.5px] text-[#7a5a14]">
                                            <input type="checkbox" name="confirm_price_change" value="1" required class="mt-0.5 size-4 accent-wine">
                                            <span>Confirm updating saved delivery charges on this <strong>confirmed</strong> reservation.</span>
                                        </label>
                                    @endif

                                    <div class="flex flex-wrap items-center justify-end gap-2 pt-1">
                                        <button
                                            type="button"
                                            id="cancelDeliveryEditBtn"
                                            class="inline-flex items-center rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-semibold text-ink transition hover:bg-bg-soft cursor-pointer"
                                        >
                                            Cancel
                                        </button>
                                        <x-ws.btn type="submit" variant="primary" size="sm" icon="check">
                                            Save delivery details
                                        </x-ws.btn>
                                    </div>
                                </form>
                            @endif
                        </div>

                        {{-- 7–8. Reservation Cost Summary & Grand Total Card --}}
                        <div data-reservation-cost-summary class="mt-3.5 rounded-xl border border-line/80 bg-[#fffdfb] p-4">
                            <h3 class="font-serif text-[16px] font-semibold text-wine-dark">Reservation cost summary</h3>

                            <div class="mt-3 space-y-2 text-[12.5px]">
                                <div class="flex items-center justify-between">
                                    <span class="text-muted">Equipment total</span>
                                    <span class="font-semibold text-ink whitespace-nowrap">LKR {{ number_format($selTotalValue) }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-muted">Delivery total</span>
                                    @if ($isDelConfigured)
                                        <span id="resSummaryDeliveryTotal" class="font-semibold text-ink whitespace-nowrap">
                                            LKR {{ number_format((float) $del['delivery_total']) }}
                                        </span>
                                    @else
                                        <span id="resSummaryDeliveryTotal" class="text-[11.5px] font-medium text-[#8a6410]">
                                            Not configured
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-3.5 flex items-center justify-between gap-3 rounded-xl bg-wine-dark px-4 py-3 text-white shadow-xs">
                                <div>
                                    <p class="text-[13px] font-semibold leading-tight">Grand total</p>
                                    <p class="mt-0.5 text-[11px] text-white/75">Equipment + Delivery</p>
                                </div>
                                <strong id="resSummaryGrandTotal" class="font-serif text-[20px] font-semibold tracking-tight whitespace-nowrap">
                                    LKR {{ number_format((float) $del['grand_total']) }}
                                </strong>
                            </div>
                        </div>
                    @endif

                    {{-- Conflict / Low Remaining Stock Warnings --}}
                    @if ($selectedReservationWarnings !== [])
                        <div role="alert" class="mt-3 space-y-1.5 rounded-xl border border-[#f5c2c7] bg-[#fde3e3]/65 px-3.5 py-2.5 text-[11.5px] font-medium text-[#7a1f28]">
                            @foreach ($selectedReservationWarnings as $warning)
                                <p class="flex items-start gap-2">
                                    <x-ws.icon name="triangle-alert" :size="14" class="mt-0.5 shrink-0 text-[#b3262f]" />
                                    <span>{{ $warning }}</span>
                                </p>
                            @endforeach
                        </div>
                    @endif

                    {{-- Edit & Status Transition Controls --}}
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <x-ws.btn variant="outline" size="sm" icon="edit" :data-edit-reservation="json_encode($editResPayload)">
                            Edit reservation
                        </x-ws.btn>
                        @if ($selectedReservation->status !== 'confirmed')
                            <form method="POST" action="{{ route('vendor.rental.reservations.status', $selectedReservation) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="confirmed">
                                <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Confirm reservation</x-ws.btn>
                            </form>
                        @endif
                        @if ($selectedReservation->status !== 'pending')
                            <form method="POST" action="{{ route('vendor.rental.reservations.status', $selectedReservation) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="pending">
                                <x-ws.btn type="submit" variant="outline" size="sm" icon="clock">Move to pending</x-ws.btn>
                            </form>
                        @endif
                        @if ($selectedReservation->status !== 'cancelled')
                            <form method="POST" action="{{ route('vendor.rental.reservations.status', $selectedReservation) }}" onsubmit="return confirm('Cancel this reservation and release its equipment back to available stock?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="cancelled">
                                <x-ws.btn type="submit" variant="outline" size="sm" class="text-[#b3262f] hover:border-[#b3262f]/40 hover:bg-[#fde3e3]/50">Cancel</x-ws.btn>
                            </form>
                        @endif
                    </div>
                </div>

                {{-- Real Equipment Utilization Progress Visualization --}}
                <div class="mt-5 border-t border-line/70 pt-4">
                    <div class="flex items-center justify-between text-[11.5px]">
                        <span class="font-semibold text-ink">Equipment utilization (total inventory)</span>
                        <span class="text-muted">{{ $selectedUtilization['total_units'] }} units</span>
                    </div>

                    <div
                        class="mt-2 flex h-3 w-full overflow-hidden rounded-full bg-[#efe4e1] text-[9px] font-bold text-white"
                        role="img"
                        aria-label="Equipment utilization: {{ $selectedUtilization['confirmed_pct'] }}% confirmed, {{ $selectedUtilization['tentative_pct'] }}% tentative, {{ $selectedUtilization['available_pct'] }}% available"
                    >
                        @if ($selectedUtilization['confirmed_pct'] > 0)
                            <div class="flex items-center justify-center bg-[#2f7544]" style="width: {{ $selectedUtilization['confirmed_pct'] }}%">
                                @if ($selectedUtilization['confirmed_pct'] >= 15) {{ $selectedUtilization['confirmed_pct'] }}% @endif
                            </div>
                        @endif
                        @if ($selectedUtilization['tentative_pct'] > 0)
                            <div class="flex items-center justify-center bg-[#d4a038]" style="width: {{ $selectedUtilization['tentative_pct'] }}%">
                                @if ($selectedUtilization['tentative_pct'] >= 15) {{ $selectedUtilization['tentative_pct'] }}% @endif
                            </div>
                        @endif
                        @if ($selectedUtilization['available_pct'] > 0)
                            <div class="flex items-center justify-center bg-[#d9cecb] text-ink" style="width: {{ $selectedUtilization['available_pct'] }}%">
                                @if ($selectedUtilization['available_pct'] >= 15) {{ $selectedUtilization['available_pct'] }}% @endif
                            </div>
                        @endif
                    </div>

                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-[10.5px] text-muted">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-[#2f7544]"></span>
                            {{ $selectedUtilization['confirmed_pct'] }}% Confirmed ({{ $selectedUtilization['confirmed_units'] }} units)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-[#d4a038]"></span>
                            {{ $selectedUtilization['tentative_pct'] }}% Tentative ({{ $selectedUtilization['tentative_units'] }} units)
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-2 rounded-full bg-[#d9cecb]"></span>
                            {{ $selectedUtilization['available_pct'] }}% Available ({{ $selectedUtilization['available_units'] }} units)
                        </span>
                    </div>
                </div>
            @endif
        </x-ws.card>
    </div>

    {{-- ================================================================
         EQUIPMENT PREPARATION MANAGEMENT (Scoped to Selected Reservation)
         ================================================================ --}}
    <x-ws.card class="p-5" aria-labelledby="equipment-preparation-heading">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-ws.icon name="wrench" :size="16" class="text-wine" />
                    <h2 id="equipment-preparation-heading" class="font-serif text-[19px] font-semibold text-ink">
                        Equipment preparation
                    </h2>
                    @if ($prepScope === 'selected' && $selectedReservation)
                        <span class="rounded-md border border-line bg-bg-soft px-2 py-0.5 font-mono text-[10.5px] font-semibold text-wine-dark">
                            {{ $selectedReservation->booking_reference }}
                        </span>
                    @endif
                </div>
                <p class="mt-0.5 text-[11.5px] text-muted">
                    @if ($prepScope === 'selected' && $selectedReservation)
                        Showing checklists for <strong class="font-semibold text-ink">{{ $selectedReservation->event_name }}</strong>
                        ({{ $preparationItems->count() }} {{ $preparationItems->count() === 1 ? 'allocated item' : 'allocated items' }})
                    @else
                        Showing checklists across all active reservations ({{ $preparationItems->count() }} {{ $preparationItems->count() === 1 ? 'allocation' : 'allocations' }})
                    @endif
                </p>
            </div>

            @if ($selectedReservation || $allPreparationCount > 0)
                <div class="inline-flex overflow-hidden rounded-lg border border-line bg-white text-[11.5px] font-semibold" role="group" aria-label="Preparation scope">
                    <a
                        href="{{ $buildResUrl(['prep_scope' => null]) }}"
                        aria-current="{{ $prepScope === 'selected' ? 'true' : 'false' }}"
                        class="px-3 py-1.5 transition {{ $prepScope === 'selected' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine-dark' }}"
                    >
                        Selected reservation ({{ $selectedPreparationCount }})
                    </a>
                    <a
                        href="{{ $buildResUrl(['prep_scope' => 'all']) }}"
                        aria-current="{{ $prepScope === 'all' ? 'true' : 'false' }}"
                        class="border-l border-line px-3 py-1.5 transition {{ $prepScope === 'all' ? 'bg-wine-dark text-white' : 'text-muted hover:bg-bg-soft hover:text-wine-dark' }}"
                    >
                        All active ({{ $allPreparationCount }})
                    </a>
                </div>
            @endif
        </div>

        @if ($preparationItems->isEmpty())
            <div class="mt-4 rounded-xl border border-dashed border-line bg-bg-soft/45 px-5 py-7 text-center text-[12px] text-muted">
                @if ($prepScope === 'selected' && $selectedReservation && $selectedReservation->status === 'cancelled')
                    <p>
                        <strong class="text-ink">{{ $selectedReservation->event_name }}</strong> ({{ $selectedReservation->booking_reference }}) is cancelled &mdash; equipment preparation is not required.
                    </p>
                @elseif ($prepScope === 'selected' && $selectedReservation && $selectedReservation->isExpiredHold())
                    <p>
                        The tentative hold for <strong class="text-ink">{{ $selectedReservation->event_name }}</strong> has expired &mdash; confirm or renew the booking to manage preparation checklists.
                    </p>
                @elseif ($prepScope === 'selected' && $selectedReservation)
                    <p>No equipment items are allocated to <strong class="text-ink">{{ $selectedReservation->event_name }}</strong> yet.</p>
                @else
                    <p>No active reservations currently require equipment preparation. Create or confirm a reservation above to manage packing checklists and QA status.</p>
                @endif
                @if ($prepScope === 'selected' && $allPreparationCount > 0)
                    <div class="mt-3">
                        <a href="{{ $buildResUrl(['prep_scope' => 'all']) }}" class="text-[11.5px] font-semibold text-wine-dark hover:underline">
                            View all {{ $allPreparationCount }} active allocations &rarr;
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach ($preparationItems as $prepItem)
                    @php
                        $eq = $prepItem->equipment;
                        $res = $prepItem->reservation;
                        $checklistSteps = is_array($prepItem->checklist) && count($prepItem->checklist) > 0
                            ? $prepItem->checklist
                            : \App\Models\RentalReservationItem::defaultChecklist();
                        $progress = $prepItem->checklistProgress();
                        $prepTone = match ($prepItem->preparation_status) {
                            'ready_for_dispatch', 'dispatched', 'qa_completed' => 'green',
                            'preparing' => 'gold',
                            default => 'gray',
                        };
                        $barTone = match ($prepItem->preparation_status) {
                            'ready_for_dispatch', 'dispatched', 'qa_completed' => 'green',
                            'preparing' => 'gold',
                            default => 'wine',
                        };
                        $prepPayload = [
                            'id' => $prepItem->id,
                            'equipment_name' => $eq?->name ?? 'Equipment',
                            'quantity' => $prepItem->quantity,
                            'unit_label' => $eq?->unit_label ?? 'units',
                            'event_name' => $res?->event_name ?? '',
                            'booking_reference' => $res?->booking_reference ?? '',
                            'preparation_status' => $prepItem->preparation_status,
                            'inspection_status' => $prepItem->inspection_status,
                            'dispatch_notes' => $prepItem->dispatch_notes ?? '',
                            'checklist' => $checklistSteps,
                            'update_url' => route('vendor.rental.preparation.update', $prepItem),
                        ];
                    @endphp
                    <article data-prep-card data-prep-reservation-id="{{ $res?->id }}" class="group flex flex-col justify-between overflow-hidden rounded-xl border border-line/80 bg-[#fffdfb] shadow-2xs transition hover:border-wine/35">
                        <div class="space-y-3 p-3.5">
                            <div class="flex flex-col gap-3.5 sm:flex-row sm:items-stretch">
                                <div class="aspect-[4/3] w-full shrink-0 overflow-hidden rounded-lg border border-line/70 bg-bg-soft sm:w-[120px]">
                                    <img
                                        src="{{ $eq?->image_url ?? asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}"
                                        alt="{{ $eq?->name ?? 'Equipment staging' }}"
                                        onerror="this.onerror=null;this.src='{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}';"
                                        class="size-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </div>

                                <div class="min-w-0 flex-1">
                                    <h3 class="truncate text-[13.5px] font-semibold text-ink">{{ $eq?->name ?? 'Equipment' }}</h3>
                                    <p class="truncate text-[10.5px] text-muted">
                                        {{ $prepItem->quantity }} {{ $eq?->unit_label ?? 'units' }}
                                        @if ($prepScope === 'all')
                                            &bull; {{ $res?->booking_reference }} &bull; {{ $res?->event_name }}
                                        @else
                                            &bull; {{ $eq?->sku ?? $res?->booking_reference }}
                                        @endif
                                    </p>

                                    <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                        <x-ws.badge :tone="$prepTone" class="normal-case text-[10px]">
                                            {{ $prepItem->preparationStatusLabel() }}
                                        </x-ws.badge>
                                        @if ($prepItem->inspection_status === 'issue_flagged')
                                            <x-ws.badge tone="red" class="normal-case text-[10px]">Issue flagged</x-ws.badge>
                                        @elseif ($prepItem->inspection_status === 'passed')
                                            <span class="text-[10px] font-semibold text-[#2f7544]">QA passed</span>
                                        @endif
                                    </div>

                                    <div class="mt-2.5">
                                        <div class="flex items-center justify-between text-[10.5px]">
                                            <span class="font-medium text-muted">Checklist {{ $progress['completed'] }}/{{ $progress['total'] }}</span>
                                            <span class="font-semibold text-ink">{{ $progress['percent'] }}%</span>
                                        </div>
                                        <x-ws.progress :value="$progress['percent']" :tone="$barTone" class="mt-1" />
                                        @if ($prepItem->dispatched_at)
                                            <p class="mt-1 text-[10px] text-[#2f7544]">Dispatched {{ $prepItem->dispatched_at->format('d M, H:i') }}</p>
                                        @elseif ($prepItem->completed_at)
                                            <p class="mt-1 text-[10px] text-muted">Completed {{ $prepItem->completed_at->format('d M, H:i') }}</p>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            {{-- Per-equipment checklist steps preview --}}
                            <ul class="space-y-1 border-t border-line/60 pt-2.5 text-[11px]">
                                @foreach ($checklistSteps as $step)
                                    @php $isStepDone = ! empty($step['done']); @endphp
                                    <li class="flex items-center gap-2 {{ $isStepDone ? 'text-muted line-through' : 'text-ink' }}">
                                        @if ($isStepDone)
                                            <span class="inline-flex size-4 shrink-0 items-center justify-center rounded-full bg-[#e0efe2] text-[#2f7544]">
                                                <x-ws.icon name="check" :size="10" />
                                            </span>
                                        @else
                                            <span class="inline-flex size-4 shrink-0 rounded-full border border-line bg-white" aria-hidden="true"></span>
                                        @endif
                                        <span class="truncate">{{ $step['label'] ?? '' }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="border-t border-line/70 bg-[#fcf7f5] px-3.5 py-2.5">
                            <button
                                type="button"
                                data-manage-preparation="{{ json_encode($prepPayload) }}"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark cursor-pointer"
                            >
                                <x-ws.icon name="list-checks" :size="13" />
                                View &amp; update checklist
                            </button>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </x-ws.card>
</div>
