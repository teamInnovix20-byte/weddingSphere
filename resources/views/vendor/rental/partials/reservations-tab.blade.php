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
                                        <td colspan="2" class="py-2 pl-3.5 font-semibold text-ink">Booked equipment total</td>
                                        <td class="px-2 py-2 text-right font-serif text-[14px] font-semibold text-wine-dark whitespace-nowrap">
                                            LKR {{ number_format($selTotalValue) }}
                                        </td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>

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
