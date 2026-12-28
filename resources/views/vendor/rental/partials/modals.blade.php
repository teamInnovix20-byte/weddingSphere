{{-- ================================================================
     FUNCTIONAL MODALS FOR EQUIPMENT, RESERVATIONS, PREPARATION & DELIVERY
     All forms include @csrf and submit to authenticated vendor-scoped endpoints.
     ================================================================ --}}

{{-- 1. ADD / EDIT EQUIPMENT MODAL --}}
<div id="addEquipmentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="equipmentModalTitle">
    <div class="max-h-[90vh] w-full max-w-[600px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="equipmentModalTitle" class="font-serif text-[20px] font-semibold text-ink">Add equipment</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="equipmentForm" method="POST" action="{{ route('vendor.rental.equipment.store') }}" enctype="multipart/form-data" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="_method" id="equipmentFormMethod" value="POST">

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="eq-name" class="block text-[11.5px] font-semibold text-ink">Equipment name <span class="text-[#c43d4b]">*</span></label>
                    <input id="eq-name" name="name" type="text" required maxlength="160" placeholder="e.g. Line Array Speaker"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-sku" class="block text-[11.5px] font-semibold text-ink">SKU <span class="text-[#c43d4b]">*</span></label>
                    <input id="eq-sku" name="sku" type="text" required maxlength="60" placeholder="e.g. SND-001"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 font-mono text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-category" class="block text-[11.5px] font-semibold text-ink">Category <span class="text-[#c43d4b]">*</span></label>
                    <select id="eq-category" name="category" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($equipmentCategories as $catSlug => $catMeta)
                            <option value="{{ $catSlug }}">{{ $catMeta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="eq-brand" class="block text-[11.5px] font-semibold text-ink">Brand</label>
                    <input id="eq-brand" name="brand" type="text" maxlength="100" placeholder="e.g. L-Acoustics"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-model" class="block text-[11.5px] font-semibold text-ink">Model</label>
                    <input id="eq-model" name="model" type="text" maxlength="100" placeholder="e.g. Kiva II"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-total-qty" class="block text-[11.5px] font-semibold text-ink">Total quantity <span class="text-[#c43d4b]">*</span></label>
                    <input id="eq-total-qty" name="total_quantity" type="number" min="0" required value="1"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-unit-label" class="block text-[11.5px] font-semibold text-ink">Unit label <span class="text-[#c43d4b]">*</span></label>
                    <input id="eq-unit-label" name="unit_label" type="text" required maxlength="32" value="units" placeholder="units, sets, pcs"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-daily-rate" class="block text-[11.5px] font-semibold text-ink">Daily rental rate (LKR) <span class="text-[#c43d4b]">*</span></label>
                    <input id="eq-daily-rate" name="daily_rate" type="number" min="0" step="0.01" required placeholder="45000"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-low-threshold" class="block text-[11.5px] font-semibold text-ink">Low-stock alert threshold</label>
                    <input id="eq-low-threshold" name="low_stock_threshold" type="number" min="0" value="2"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-maint-qty" class="block text-[11.5px] font-semibold text-ink">Current maintenance units</label>
                    <input id="eq-maint-qty" name="maintenance_quantity" type="number" min="0" value="0"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="eq-power-spec" class="block text-[11.5px] font-semibold text-ink">Power / load spec</label>
                    <input id="eq-power-spec" name="power_spec" type="text" maxlength="120" placeholder="e.g. 230V AC / 3-Phase 400V"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div class="sm:col-span-2">
                    <label for="eq-description" class="block text-[11.5px] font-semibold text-ink">Description</label>
                    <input id="eq-description" name="description" type="text" maxlength="2000" placeholder="Short summary shown on equipment details..."
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div class="sm:col-span-2">
                    <label for="eq-tech-specs" class="block text-[11.5px] font-semibold text-ink">Technical specifications</label>
                    <textarea id="eq-tech-specs" name="technical_specs" rows="2" maxlength="2000" placeholder="Dimensions, output ratings, accessories included..."
                              class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
                </div>

                <div class="sm:col-span-2">
                    <label for="eq-image" class="block text-[11.5px] font-semibold text-ink">Equipment photograph (optional, JPG/PNG/WEBP)</label>
                    <input id="eq-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-wine-dark">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-line/70 pt-4">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="equipmentFormSubmit">Save equipment</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 2. VIEW EQUIPMENT DETAILS MODAL (WITH INTERACTIVE RESERVATION CALENDAR) --}}
<div id="viewEquipmentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="viewEqTitle">
    <div class="max-h-[92vh] w-full max-w-[820px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line/70 bg-bg-soft/95 px-5 py-4 backdrop-blur-xs">
            <div>
                <span id="viewEqSku" class="font-mono text-[11px] font-bold text-wine-dark"></span>
                <h3 id="viewEqTitle" class="font-serif text-[20px] font-semibold text-ink">Equipment details</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <div class="space-y-5 p-5 text-[12.5px]">
            {{-- Top Summary Row --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] md:items-center">
                <div class="flex items-center gap-4">
                    <img
                        id="viewEqImage"
                        src="{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}"
                        alt=""
                        onerror="this.onerror=null;this.src='{{ asset(\App\Models\RentalEquipment::FALLBACK_WAREHOUSE_IMAGE) }}';"
                        class="h-24 w-32 aspect-[4/3] shrink-0 rounded-xl border border-line bg-bg-soft object-cover"
                        decoding="async"
                    >
                    <div class="min-w-0">
                        <p id="viewEqCategory" class="text-[11px] font-semibold uppercase tracking-wide text-wine"></p>
                        <p id="viewEqBrandModel" class="mt-0.5 text-[12.5px] text-muted"></p>
                        <p id="viewEqRate" class="mt-1.5 font-serif text-[19px] font-semibold text-wine-dark"></p>
                    </div>
                </div>
                <div class="grid grid-cols-4 gap-2 rounded-xl border border-line/70 bg-bg-soft/60 p-3 text-center">
                    <div><span class="block text-[10.5px] text-muted">Total</span><strong id="viewEqTotal" class="text-[14px] text-ink"></strong></div>
                    <div><span class="block text-[10.5px] text-muted">Reserved</span><strong id="viewEqReserved" class="text-[14px] text-ink"></strong></div>
                    <div><span class="block text-[10.5px] text-muted">Maint.</span><strong id="viewEqMaint" class="text-[14px] text-[#b3262f]"></strong></div>
                    <div><span class="block text-[10.5px] text-muted">Available</span><strong id="viewEqAvail" class="text-[14px] text-[#2f7544]"></strong></div>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 border-b border-line/70 pb-4 sm:grid-cols-2">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Power &amp; load specification</p>
                    <p id="viewEqPower" class="mt-1 text-ink"></p>
                </div>
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Technical specifications</p>
                    <p id="viewEqSpecs" class="mt-1 leading-relaxed text-muted"></p>
                </div>
            </div>

            {{-- Interactive Equipment Reservation Calendar --}}
            <section aria-label="Equipment reservation calendar" data-equipment-calendar class="space-y-3.5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h4 id="viewEqCalMonthLabel" class="font-serif text-[21px] font-semibold leading-tight text-ink">
                            {{ \Carbon\Carbon::parse($startDate)->format('F Y') }}
                        </h4>
                        <p class="mt-0.5 text-[11.5px] text-muted">
                            Click any date to inspect bookings or pre-fill a reservation for this equipment.
                        </p>
                    </div>
                    <div class="inline-flex items-center gap-1.5">
                        <button
                            type="button"
                            id="viewEqCalPrev"
                            class="inline-flex items-center gap-1 rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark cursor-pointer"
                        >
                            <x-ws.icon name="chevron-left" :size="13" />
                            Prev
                        </button>
                        <button
                            type="button"
                            id="viewEqCalToday"
                            class="inline-flex items-center rounded-lg border border-line bg-bg-soft px-3 py-1.5 text-[11.5px] font-semibold text-wine-dark transition hover:bg-chip cursor-pointer"
                        >
                            Today
                        </button>
                        <button
                            type="button"
                            id="viewEqCalNext"
                            class="inline-flex items-center gap-1 rounded-lg border border-line bg-white px-3 py-1.5 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:bg-bg-soft hover:text-wine-dark cursor-pointer"
                        >
                            Next
                            <x-ws.icon name="chevron-right" :size="13" />
                        </button>
                    </div>
                </div>

                {{-- Legend matching WeddingSphere Master Booking Calendar --}}
                <div class="flex flex-wrap items-center gap-x-5 gap-y-1.5 border-b border-line/70 pb-3 text-[11.5px] text-muted">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-wine-dark" aria-hidden="true"></span>
                        Fully Booked / Maintenance
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-[#2f7544]" aria-hidden="true"></span>
                        Confirmed Reservation
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full bg-[#8a6410]" aria-hidden="true"></span>
                        Pending Hold
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="size-2.5 rounded-full border border-line bg-white" aria-hidden="true"></span>
                        Open Slot
                    </span>
                </div>

                {{-- Loading & Error Banner --}}
                <div id="viewEqCalLoading" class="hidden rounded-xl border border-line/70 bg-bg-soft/60 px-4 py-8 text-center text-[12px] text-muted">
                    Loading equipment reservation calendar&hellip;
                </div>
                <div id="viewEqCalError" class="hidden rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[12px] text-[#7a1f28]">
                    Unable to load reservation calendar right now. Please try again.
                </div>

                {{-- 7-Column Calendar Grid (MON–SUN) --}}
                <div id="viewEqCalBody" class="overflow-x-auto">
                    <div class="min-w-[540px]">
                        <div class="grid grid-cols-7 gap-2 pb-1.5 text-center text-[10.5px] font-bold uppercase tracking-wider text-muted">
                            <span>Mon</span>
                            <span>Tue</span>
                            <span>Wed</span>
                            <span>Thu</span>
                            <span>Fri</span>
                            <span>Sat</span>
                            <span>Sun</span>
                        </div>
                        <div id="viewEqCalGrid" class="grid grid-cols-7 gap-2"></div>
                    </div>
                </div>

                {{-- Selected Date Breakdown & Quick Reserve Bar --}}
                <div id="viewEqCalDayPanel" class="hidden rounded-xl border border-line bg-bg-soft/65 p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p id="viewEqCalDayTitle" class="font-serif text-[15px] font-semibold text-ink"></p>
                            <p id="viewEqCalDayStock" class="mt-0.5 text-[11.5px] text-muted"></p>
                        </div>
                        <button
                            type="button"
                            id="viewEqCalReserveDayBtn"
                            class="hidden items-center gap-1.5 rounded-lg bg-wine px-3 py-1.5 text-[11.5px] font-semibold text-white transition hover:bg-wine-hover cursor-pointer"
                        >
                            <x-ws.icon name="calendar-check" :size="13" />
                            Reserve for this date
                        </button>
                    </div>
                    <div id="viewEqCalDayEvents" class="mt-2.5 space-y-1.5"></div>
                </div>
            </section>
        </div>
        <div class="sticky bottom-0 flex items-center justify-between gap-2 border-t border-line/70 bg-[#fcf7f5] px-5 py-3.5">
            <button
                type="button"
                id="viewEqReserveFooterBtn"
                class="inline-flex items-center gap-1.5 rounded-lg bg-wine px-3.5 py-2 text-[12px] font-semibold text-white transition hover:bg-wine-hover cursor-pointer"
            >
                <x-ws.icon name="calendar-check" :size="14" />
                Reserve equipment
            </button>
            <x-ws.btn variant="outline" size="sm" data-close-modal>Close</x-ws.btn>
        </div>
    </div>
</div>

{{-- 3. ARCHIVE / DELETE EQUIPMENT CONFIRMATION MODAL --}}
<div id="deleteEquipmentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="deleteEqTitle">
    <div class="w-full max-w-[440px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="deleteEqTitle" class="font-serif text-[19px] font-semibold text-ink">Archive or delete equipment</h3>
        </div>
        <form id="deleteEquipmentForm" method="POST" action="" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            @method('DELETE')
            <p class="text-muted">
                Choose how to remove <strong id="deleteEqName" class="text-ink"></strong> from active stock. Items linked to active reservations are safely archived instead of deleted.
            </p>
            <div class="space-y-2">
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-bg-soft/50 p-3">
                    <input type="radio" name="mode" value="archive" checked class="mt-0.5 accent-wine">
                    <span><strong class="block text-ink">Archive equipment</strong><span class="text-[11.5px] text-muted">Hides from active inventory while keeping booking history intact.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-white p-3">
                    <input type="radio" name="mode" value="delete" class="mt-0.5 accent-wine">
                    <span><strong class="block text-[#b3262f]">Permanently delete</strong><span class="text-[11.5px] text-muted">Removes item if it has no active confirmed or pending reservations.</span></span>
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm">Confirm removal</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 4. RESERVE EQUIPMENT MODAL (WITH ATOMIC SERVER-SIDE OVERLAP VALIDATION) --}}
<div id="reserveEquipmentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="reserveModalTitle">
    <div class="max-h-[90vh] w-full max-w-[620px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="reserveModalTitle" class="font-serif text-[20px] font-semibold text-ink">Reserve equipment</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="reservationForm" method="POST" action="{{ route('vendor.rental.reservations.store') }}" class="space-y-4 p-5">
            @csrf
            <input type="hidden" name="_method" id="reservationFormMethod" value="POST">

            @if ($rentalPackages->isNotEmpty())
                <div class="rounded-xl border border-line/80 bg-bg-soft/55 p-3">
                    <label for="reservePackagePreset" class="block text-[11px] font-semibold text-wine-dark">Quick-fill from saved rental package (optional)</label>
                    <select id="reservePackagePreset" class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine">
                        <option value="">Select a rental package to load its items...</option>
                        @foreach ($rentalPackages as $pkg)
                            @php
                                $pkgList = $pkg->packageItems->isNotEmpty()
                                    ? $pkg->packageItems->map(fn ($pi) => ['equipment_id' => $pi->rental_equipment_id, 'quantity' => $pi->quantity])->values()->all()
                                    : ($pkg->items ?? []);
                            @endphp
                            <option value='@json($pkgList)'>{{ $pkg->name }} (LKR {{ number_format((float) $pkg->package_rate) }})</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="res-event-name" class="block text-[11.5px] font-semibold text-ink">Event name <span class="text-[#c43d4b]">*</span></label>
                    <input id="res-event-name" name="event_name" type="text" required maxlength="160" placeholder="e.g. Kandy Peradeniya Garden Reception"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="res-client-name" class="block text-[11.5px] font-semibold text-ink">Client / couple name</label>
                    <input id="res-client-name" name="client_name" type="text" maxlength="140" placeholder="e.g. Nimali & Kasun"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="res-venue" class="block text-[11.5px] font-semibold text-ink">Venue</label>
                    <input id="res-venue" name="venue" type="text" maxlength="180" placeholder="e.g. Cinnamon Grand Colombo"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                @if ($vendorInquiries->isNotEmpty())
                    <div class="sm:col-span-2">
                        <label for="res-inquiry-select" class="block text-[11.5px] font-semibold text-ink">Link to existing couple inquiry (optional)</label>
                        <select id="res-inquiry-select" name="vendor_inquiry_id" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            <option value="">Standalone rental reservation</option>
                            @foreach ($vendorInquiries as $inq)
                                <option value="{{ $inq->id }}">
                                    {{ $inq->reference_code ?: '#'.$inq->id }} &mdash; {{ $inq->couple_name }} ({{ $inq->wedding_date?->format('d M Y') ?? 'Flexible date' }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div>
                    <label for="res-modal-start" class="block text-[11.5px] font-semibold text-ink">Start date <span class="text-[#c43d4b]">*</span></label>
                    <input id="res-modal-start" name="start_date" type="date" required value="{{ $startDate }}"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="res-modal-end" class="block text-[11.5px] font-semibold text-ink">End date <span class="text-[#c43d4b]">*</span></label>
                    <input id="res-modal-end" name="end_date" type="date" required value="{{ $endDate }}"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="res-modal-status" class="block text-[11.5px] font-semibold text-ink">Reservation status</label>
                    <select id="res-modal-status" name="status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="confirmed">Confirmed booking</option>
                        <option value="pending">Pending / tentative hold</option>
                    </select>
                </div>
                <div id="res-hold-expires-wrap" class="hidden">
                    <label for="res-hold-expires" class="block text-[11.5px] font-semibold text-ink">Hold expiration (optional)</label>
                    <input id="res-hold-expires" name="hold_expires_at" type="datetime-local"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>

            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-line/70 bg-bg-soft/40 px-3 py-2 text-[11.5px] text-ink">
                <input id="res-sync-calendar" type="checkbox" name="sync_calendar" value="1" class="size-4 accent-wine">
                <span>Also block these dates on my public WeddingSphere storefront calendar when confirmed</span>
            </label>

            {{-- Optional Initial Delivery Zone Selection / New Location Sync (Create Reservation) --}}
            <div id="resCreateDeliveryWrap" class="space-y-2.5 rounded-xl border border-line/80 bg-bg-soft/45 p-3">
                <div>
                    <label for="res-create-zone-select" class="block text-[11.5px] font-semibold text-ink">
                        Delivery location (optional)
                    </label>
                    <select id="res-create-zone-select" name="rental_delivery_zone_id" class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine">
                        <option value="">Configure delivery later in reservation details...</option>
                        @foreach ($activeDeliveryZones as $z)
                            <option value="{{ $z->id }}">{{ $z->service_area }} &mdash; LKR {{ number_format((float) $z->base_rate) }}</option>
                        @endforeach
                        <option value="__new__">+ Add new delivery location...</option>
                    </select>
                </div>

                <div id="resCreateNewZoneFields" class="hidden space-y-2 rounded-lg border border-wine/25 bg-white p-2.5">
                    <p class="text-[10.5px] font-semibold text-wine-dark">New delivery location (added as Active to Delivery Rates on save)</p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <div>
                            <label for="res-create-new-area" class="block text-[10.5px] font-semibold text-ink">Service area name *</label>
                            <input id="res-create-new-area" type="text" name="new_zone_service_area" maxlength="140" placeholder="e.g. Kandy"
                                   class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                        <div>
                            <label for="res-create-new-rate" class="block text-[10.5px] font-semibold text-ink">Base rate (LKR) *</label>
                            <input id="res-create-new-rate" type="number" name="new_zone_base_rate" min="0" max="100000000" step="100" placeholder="e.g. 20000"
                                   class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                    </div>
                    <div>
                        <label for="res-create-new-service" class="block text-[10.5px] font-semibold text-ink">Included service *</label>
                        <input id="res-create-new-service" type="text" name="new_zone_included_service" maxlength="255" placeholder="e.g. Standard delivery & unloading"
                               class="mt-0.5 h-8 w-full rounded-md border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                    </div>
                </div>
            </div>

            {{-- Equipment Allocation Rows --}}
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-semibold text-ink">Equipment to allocate <span class="text-[#c43d4b]">*</span></span>
                    <button type="button" id="addReserveRowBtn" class="text-[11.5px] font-semibold text-wine-dark hover:underline">+ Add item</button>
                </div>
                <div id="reserveItemRows" class="mt-2 space-y-2">
                    <div class="grid grid-cols-[minmax(0,1fr)_96px_auto] items-center gap-2" data-reserve-row>
                        <select name="items[0][equipment_id]" required class="h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            @foreach ($allEquipment as $eq)
                                <option value="{{ $eq->id }}">
                                    {{ $eq->name }} ({{ $eq->sku }}) &mdash; {{ $equipmentMetrics[$eq->id]['available'] ?? $eq->total_quantity }} {{ $eq->unit_label }} avail.
                                </option>
                            @endforeach
                        </select>
                        <input name="items[0][quantity]" type="number" min="1" value="1" required aria-label="Quantity"
                               class="h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        <button type="button" data-remove-row class="inline-flex size-9 items-center justify-center rounded-lg border border-line text-muted hover:text-[#b3262f]" aria-label="Remove row">
                            <x-ws.icon name="x" :size="14" />
                        </button>
                    </div>
                </div>
                <p class="mt-1.5 text-[11px] text-muted">
                    Server-side validation checks overlapping reservations and active maintenance periods before saving.
                </p>
            </div>

            <div>
                <label for="res-notes" class="block text-[11.5px] font-semibold text-ink">Operational notes</label>
                <textarea id="res-notes" name="notes" rows="2" maxlength="2000" placeholder="Rigging windows, venue access, or crew notes..."
                          class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="reservationFormSubmit" :disabled="$allEquipment->isEmpty()">Save reservation</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 5. RECORD MAINTENANCE MODAL --}}
<div id="maintenanceModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="maintModalTitle">
    <div class="w-full max-w-[480px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="maintModalTitle" class="font-serif text-[20px] font-semibold text-ink">Record maintenance</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form method="POST" action="{{ route('vendor.rental.maintenance.store') }}" class="space-y-3.5 p-5">
            @csrf
            <div>
                <label for="maint-eq" class="block text-[11.5px] font-semibold text-ink">Equipment <span class="text-[#c43d4b]">*</span></label>
                <select id="maint-eq" name="rental_equipment_id" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    @foreach ($allEquipment as $eq)
                        <option value="{{ $eq->id }}">{{ $eq->name }} ({{ $eq->sku }}) &mdash; {{ $eq->total_quantity }} {{ $eq->unit_label }} total</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="maint-type" class="block text-[11.5px] font-semibold text-ink">Maintenance type</label>
                <select id="maint-type" name="maintenance_type" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    @foreach ($maintenanceTypes as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="maint-qty" class="block text-[11.5px] font-semibold text-ink">Quantity <span class="text-[#c43d4b]">*</span></label>
                    <input id="maint-qty" name="quantity" type="number" min="1" value="1" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="maint-status" class="block text-[11.5px] font-semibold text-ink">Status</label>
                    <select id="maint-status" name="status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="in_progress">In maintenance</option>
                        <option value="scheduled">Scheduled</option>
                    </select>
                </div>
                <div>
                    <label for="maint-start" class="block text-[11.5px] font-semibold text-ink">Start date <span class="text-[#c43d4b]">*</span></label>
                    <input id="maint-start" name="start_date" type="date" required value="{{ now()->toDateString() }}" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="maint-end" class="block text-[11.5px] font-semibold text-ink">End date <span class="text-[#c43d4b]">*</span></label>
                    <input id="maint-end" name="end_date" type="date" required value="{{ now()->addDays(2)->toDateString() }}" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>

            <div>
                <label for="maint-notes" class="block text-[11.5px] font-semibold text-ink">Service / inspection notes</label>
                <textarea id="maint-notes" name="notes" rows="2" maxlength="1000" placeholder="Recalibration, lamp replacement, oil service..."
                          class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" :disabled="$allEquipment->isEmpty()">Save maintenance</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 6. BUILD RENTAL PACKAGE MODAL --}}
<div id="packageBuilderModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="pkgModalTitle">
    <div class="max-h-[90vh] w-full max-w-[540px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="pkgModalTitle" class="font-serif text-[20px] font-semibold text-ink">Build rental package</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="packageForm" method="POST" action="{{ route('vendor.rental.packages.store') }}" class="space-y-3.5 p-5">
            @csrf
            <input type="hidden" name="_method" id="packageFormMethod" value="POST">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="pkg-name" class="block text-[11.5px] font-semibold text-ink">Package name <span class="text-[#c43d4b]">*</span></label>
                    <input id="pkg-name" name="name" type="text" required maxlength="160" placeholder="e.g. Outdoor Garden Sound & Lighting Set"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="pkg-rate" class="block text-[11.5px] font-semibold text-ink">Package rate (LKR) <span class="text-[#c43d4b]">*</span></label>
                    <input id="pkg-rate" name="package_rate" type="number" min="0" step="0.01" required placeholder="125000"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="pkg-desc" class="block text-[11.5px] font-semibold text-ink">Short summary</label>
                    <input id="pkg-desc" name="description" type="text" maxlength="1000" placeholder="Ideal for 150–250 guests"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-semibold text-ink">Included equipment <span class="text-[#c43d4b]">*</span></span>
                    <button type="button" id="addPackageRowBtn" class="text-[11.5px] font-semibold text-wine-dark hover:underline">+ Add item</button>
                </div>
                <div id="packageItemRows" class="mt-2 space-y-2">
                    <div class="grid grid-cols-[minmax(0,1fr)_90px_auto] items-center gap-2" data-package-row>
                        <select name="items[0][equipment_id]" required class="h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            @foreach ($allEquipment as $eq)
                                <option value="{{ $eq->id }}">{{ $eq->name }} ({{ $eq->sku }})</option>
                            @endforeach
                        </select>
                        <input name="items[0][quantity]" type="number" min="1" value="1" required aria-label="Package item quantity"
                               class="h-9 w-full rounded-lg border border-line bg-field px-2.5 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        <button type="button" data-remove-row class="inline-flex size-9 items-center justify-center rounded-lg border border-line text-muted hover:text-[#b3262f]" aria-label="Remove row">
                            <x-ws.icon name="x" :size="14" />
                        </button>
                    </div>
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="packageFormSubmit" :disabled="$allEquipment->isEmpty()">Save package</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 7. MANAGE EQUIPMENT PREPARATION CHECKLIST MODAL --}}
<div id="preparationModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="prepModalTitle">
    <div class="max-h-[90vh] w-full max-w-[520px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <div>
                <span id="prepModalMeta" class="text-[11px] font-semibold text-wine-dark"></span>
                <h3 id="prepModalTitle" class="font-serif text-[20px] font-semibold text-ink">Equipment preparation checklist</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="preparationForm" method="POST" action="" class="space-y-4 p-5">
            @csrf
            @method('PATCH')

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="prep-status-select" class="block text-[11.5px] font-semibold text-ink">Preparation status</label>
                    <select id="prep-status-select" name="preparation_status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($preparationStatuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="prep-inspection-select" class="block text-[11.5px] font-semibold text-ink">QA / inspection status</label>
                    <select id="prep-inspection-select" name="inspection_status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($inspectionStatuses as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <span class="block text-[11.5px] font-semibold text-ink">Packing &amp; QA checklist</span>
                <div id="prepChecklistContainer" class="mt-2 space-y-2"></div>
            </div>

            <div>
                <label for="prep-new-step" class="block text-[11.5px] font-semibold text-ink">Add custom preparation task (optional)</label>
                <input id="prep-new-step" name="new_step_label" type="text" maxlength="140" placeholder="e.g. Verify spare XLR mic cables & rain covers"
                       class="mt-1 h-9 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="prep-dispatch-notes" class="block text-[11.5px] font-semibold text-ink">Dispatch &amp; inspection notes</label>
                <textarea id="prep-dispatch-notes" name="dispatch_notes" rows="2" maxlength="1000" placeholder="Flight-case bay, cable pack notes, or departure time..."
                          class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md">Save checklist</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 8. ADD / EDIT DELIVERY ZONE MODAL --}}
<div id="deliveryZoneModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="zoneModalTitle">
    <div class="w-full max-w-[480px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="zoneModalTitle" class="font-serif text-[20px] font-semibold text-ink">Add delivery zone</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="deliveryZoneForm" method="POST" action="{{ route('vendor.rental.delivery-zones.store') }}" class="space-y-3.5 p-5">
            @csrf
            <input type="hidden" name="_method" id="zoneFormMethod" value="POST">

            <div>
                <label for="zone-area" class="block text-[11.5px] font-semibold text-ink">Service area <span class="text-[#c43d4b]">*</span></label>
                <input id="zone-area" name="service_area" type="text" required maxlength="140" placeholder="e.g. Western Province (Negombo)"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="zone-rate" class="block text-[11.5px] font-semibold text-ink">Base delivery rate (LKR) <span class="text-[#c43d4b]">*</span></label>
                <input id="zone-rate" name="base_rate" type="number" min="0" step="0.01" required placeholder="12000"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="zone-included" class="block text-[11.5px] font-semibold text-ink">Included service <span class="text-[#c43d4b]">*</span></label>
                <input id="zone-included" name="included_service" type="text" required maxlength="255" placeholder="e.g. Standard delivery and expressway tolls"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <label class="flex cursor-pointer items-center gap-2 text-[12px] font-medium text-ink">
                <input id="zone-active" name="is_active" type="checkbox" value="1" checked class="size-4 accent-wine">
                <span>Active service area (available in estimator)</span>
            </label>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="zoneFormSubmit">Save zone</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 9. EDIT ADDITIONAL DELIVERY CHARGES MODAL --}}
<div id="additionalChargesModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="chargesModalTitle">
    <div class="w-full max-w-[480px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="chargesModalTitle" class="font-serif text-[20px] font-semibold text-ink">Edit additional delivery charges</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form method="POST" action="{{ route('vendor.rental.delivery-settings.update') }}" class="space-y-3.5 p-5">
            @csrf
            @method('PUT')
            <input type="hidden" name="section" value="charges">

            <p class="text-[11.5px] text-muted">
                Leave any field blank to keep it marked as <strong class="text-ink">Not configured</strong>. Configured rates are applied transparently in the delivery estimate calculator.
            </p>

            <div>
                <label for="chg-fuel" class="block text-[11.5px] font-semibold text-ink">Fuel surcharge (LKR flat / delivery)</label>
                <input id="chg-fuel" name="fuel_surcharge" type="number" min="0" step="0.01"
                       value="{{ $deliverySettings->fuel_surcharge !== null ? (float) $deliverySettings->fuel_surcharge : '' }}"
                       placeholder="Not configured"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="chg-distance" class="block text-[11.5px] font-semibold text-ink">Extra distance fee (LKR / extra km)</label>
                <input id="chg-distance" name="extra_distance_rate" type="number" min="0" step="0.01"
                       value="{{ $deliverySettings->extra_distance_rate !== null ? (float) $deliverySettings->extra_distance_rate : '' }}"
                       placeholder="Not configured"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="chg-trip" class="block text-[11.5px] font-semibold text-ink">Additional trip charge (LKR / extra trip)</label>
                <input id="chg-trip" name="additional_trip_fee" type="number" min="0" step="0.01"
                       value="{{ $deliverySettings->additional_trip_fee !== null ? (float) $deliverySettings->additional_trip_fee : '' }}"
                       placeholder="Not configured"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div>
                <label for="chg-crew" class="block text-[11.5px] font-semibold text-ink">Crew setup / breakdown charge (LKR / event)</label>
                <input id="chg-crew" name="crew_charge" type="number" min="0" step="0.01"
                       value="{{ $deliverySettings->crew_charge !== null ? (float) $deliverySettings->crew_charge : '' }}"
                       placeholder="Not configured"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md">Save charges</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 10. MANAGE EQUIPMENT CATEGORIES MODAL --}}
<div id="manageCategoriesModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="catModalTitle">
    <div class="max-h-[90vh] w-full max-w-[500px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="catModalTitle" class="font-serif text-[20px] font-semibold text-ink">Equipment categories</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <div class="space-y-4 p-5">
            <form method="POST" action="{{ route('vendor.rental.categories.store') }}" class="space-y-3 rounded-xl border border-line/80 bg-bg-soft/50 p-4">
                @csrf
                <p class="text-[12px] font-semibold text-ink">Add custom category</p>
                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                    <div>
                        <label for="cat-name" class="block text-[11px] font-semibold text-ink">Category name <span class="text-[#c43d4b]">*</span></label>
                        <input id="cat-name" name="name" type="text" required maxlength="100" placeholder="e.g. Special Effects & Fog"
                               class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                    </div>
                    <div>
                        <label for="cat-desc" class="block text-[11px] font-semibold text-ink">Description</label>
                        <input id="cat-desc" name="description" type="text" maxlength="255" placeholder="Optional short note"
                               class="mt-1 h-9 w-full rounded-lg border border-line bg-white px-3 text-[12px] text-ink outline-none focus:border-wine">
                    </div>
                </div>
                <div class="flex justify-end">
                    <x-ws.btn type="submit" variant="primary" size="sm" icon="plus">Add category</x-ws.btn>
                </div>
            </form>

            <div>
                <p class="text-[11.5px] font-semibold text-ink">Custom categories ({{ $customCategories->count() }})</p>
                @if ($customCategories->isEmpty())
                    <p class="mt-2 text-[12px] text-muted">Standard WeddingSphere categories are active. Add custom categories above for specialized rental equipment.</p>
                @else
                    <div class="mt-2 divide-y divide-line/70 rounded-xl border border-line/80">
                        @foreach ($customCategories as $cat)
                            <div class="flex items-center justify-between gap-2 px-3.5 py-2.5 text-[12px]">
                                <div class="min-w-0">
                                    <p class="font-semibold text-ink">{{ $cat->name }}</p>
                                    @if ($cat->description)
                                        <p class="truncate text-[11px] text-muted">{{ $cat->description }}</p>
                                    @endif
                                </div>
                                <form method="POST" action="{{ route('vendor.rental.categories.destroy', $cat) }}" onsubmit="return confirm('Delete category {{ $cat->name }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-[11px] font-medium text-muted hover:text-[#b3262f]">Remove</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="flex justify-end border-t border-line/70 bg-[#fcf7f5] px-5 py-3.5">
            <x-ws.btn variant="outline" size="sm" data-close-modal>Close</x-ws.btn>
        </div>
    </div>
</div>
