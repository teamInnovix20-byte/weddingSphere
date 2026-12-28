@extends('layouts.vendor-dashboard')

@section('title', 'Equipment Inventory — '.($vendor->business_name ?? 'WeddingSphere').' | WeddingSphere')
@section('nav', 'Equipment & Rental Inventory')

@section('content')
<div class="mx-auto max-w-[1380px] space-y-5" id="rental-inventory-module">

    {{-- Flash Status & Validation Error Banners --}}
    @if (session('status'))
        <div role="status" class="flex items-center gap-2 rounded-xl border border-success-ink/25 bg-success-bg px-4 py-3 text-[12.5px] font-semibold text-success-ink">
            <x-ws.icon name="check" :size="16" />
            <span>{{ session('status') }}</span>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[12.5px] text-[#7a1f28]">
            <p class="font-semibold">Please review the following issue before saving:</p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-[12px]">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================================================================
         PAGE HEADER & PRIMARY ACTIONS (matching PDF Specification)
         ================================================================ --}}
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <h1 class="font-serif text-[30px] font-semibold leading-tight tracking-tight text-ink sm:text-[34px]">
                Equipment Inventory
            </h1>
            <p class="mt-1 text-[13px] text-muted">
                Manage stock, reservations and equipment availability.
            </p>
        </div>

        @php
            $exportParams = array_filter([
                'start_date' => $startDate,
                'end_date' => $endDate,
                'q' => $invFilters['q'] !== '' ? $invFilters['q'] : null,
                'category' => $invFilters['category'] !== 'all' ? $invFilters['category'] : null,
                'status' => $invFilters['status'] !== 'all' ? $invFilters['status'] : null,
                'show_archived' => ! empty($invFilters['show_archived']) ? '1' : null,
            ], fn ($v) => $v !== null);
        @endphp

        <div class="flex flex-wrap items-center gap-2.5">
            @if ($activeTab === 'inventory')
                <x-ws.btn variant="primary" size="md" icon="plus" data-open-modal="addEquipmentModal">
                    Add equipment
                </x-ws.btn>
                <x-ws.btn variant="outline" size="md" icon="download" href="{{ route('vendor.rental.export', $exportParams) }}">
                    Export
                </x-ws.btn>
            @elseif ($activeTab === 'reservations')
                <x-ws.btn variant="outline" size="md" icon="download" href="{{ route('vendor.rental.export', $exportParams) }}">
                    Export inventory
                </x-ws.btn>
            @endif
        </div>
    </header>

    {{-- ================================================================
         THREE MAIN MODULE TABS: Inventory | Reservations | Delivery rates
         ================================================================ --}}
    <nav aria-label="Equipment inventory sections" class="border-b border-line">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-px">
            @foreach ([
                'inventory' => 'Inventory',
                'reservations' => 'Reservations',
                'delivery' => 'Delivery rates',
            ] as $tabKey => $tabLabel)
                @php $isTabActive = $activeTab === $tabKey; @endphp
                <a
                    href="{{ route('vendor.rental', ['tab' => $tabKey]) }}"
                    aria-current="{{ $isTabActive ? 'page' : 'false' }}"
                    class="shrink-0 rounded-t-lg border border-b-0 px-5 py-2.5 text-[12.5px] font-semibold transition
                           {{ $isTabActive
                                ? 'border-wine-dark bg-wine-dark text-white shadow-2xs'
                                : 'border-transparent bg-transparent text-muted hover:border-line hover:bg-bg-soft/75 hover:text-wine-dark' }}"
                >
                    {{ $tabLabel }}
                </a>
            @endforeach
        </div>
    </nav>

    {{-- Active Tab Panel --}}
    @if ($activeTab === 'inventory')
        @include('vendor.rental.partials.inventory-tab')
    @elseif ($activeTab === 'reservations')
        @include('vendor.rental.partials.reservations-tab')
    @else
        @include('vendor.rental.partials.delivery-tab')
    @endif
</div>

@include('vendor.rental.partials.modals')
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
                if (target === 'addEquipmentModal') resetEquipmentFormForCreate();
                if (target === 'deliveryZoneModal') resetZoneFormForCreate();
                if (target === 'reserveEquipmentModal') resetReservationFormForCreate();
                if (target === 'packageBuilderModal') resetPackageFormForCreate();
                openModal(target);
            });
        });

        document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
            btn.addEventListener('click', closeAllModals);
        });

        modals.forEach(function (modal) {
            modal.addEventListener('click', function (e) {
                if (e.target === modal) closeAllModals();
            });
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeAllModals();
        });

        // ---------- Add / Edit Equipment ----------
        var eqForm = document.getElementById('equipmentForm');
        var eqMethod = document.getElementById('equipmentFormMethod');
        var eqTitle = document.getElementById('equipmentModalTitle');
        var eqSubmit = document.getElementById('equipmentFormSubmit');
        var storeEqUrl = eqForm ? eqForm.getAttribute('action') : '';

        function resetEquipmentFormForCreate() {
            if (!eqForm) return;
            eqForm.reset();
            eqForm.setAttribute('action', storeEqUrl);
            if (eqMethod) eqMethod.value = 'POST';
            if (eqTitle) eqTitle.textContent = 'Add equipment';
            if (eqSubmit) eqSubmit.textContent = 'Save equipment';
        }

        document.querySelectorAll('[data-edit-equipment]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var data = JSON.parse(btn.getAttribute('data-edit-equipment') || '{}');
                if (!eqForm || !data.update_url) return;

                eqForm.setAttribute('action', data.update_url);
                if (eqMethod) eqMethod.value = 'PUT';
                if (eqTitle) eqTitle.textContent = 'Edit equipment';
                if (eqSubmit) eqSubmit.textContent = 'Update equipment';

                var map = {
                    'eq-name': data.name,
                    'eq-sku': data.sku,
                    'eq-category': data.category,
                    'eq-brand': data.brand,
                    'eq-model': data.model,
                    'eq-description': data.description,
                    'eq-total-qty': data.total_quantity,
                    'eq-unit-label': data.unit_label,
                    'eq-daily-rate': data.daily_rate,
                    'eq-low-threshold': data.low_stock_threshold,
                    'eq-maint-qty': data.maintenance_quantity,
                    'eq-power-spec': data.power_spec,
                    'eq-tech-specs': data.technical_specs
                };
                Object.keys(map).forEach(function (id) {
                    var input = document.getElementById(id);
                    if (input) input.value = map[id] != null ? map[id] : '';
                });

                openModal('addEquipmentModal');
            });
        });

        // ---------- View Equipment Details + Interactive Reservation Calendar ----------
        var calState = {
            equipmentId: null,
            calendarUrl: '',
            unitLabel: 'units',
            currentMonth: '{{ \Carbon\Carbon::parse($startDate)->format('Y-m') }}',
            todayMonth: '{{ now()->format('Y-m') }}',
            prevMonth: '',
            nextMonth: '',
            selectedDate: null,
            data: null,
            requestSeq: 0
        };

        var calMonthLabel = document.getElementById('viewEqCalMonthLabel');
        var calGrid = document.getElementById('viewEqCalGrid');
        var calBody = document.getElementById('viewEqCalBody');
        var calLoading = document.getElementById('viewEqCalLoading');
        var calError = document.getElementById('viewEqCalError');
        var calDayPanel = document.getElementById('viewEqCalDayPanel');
        var calDayTitle = document.getElementById('viewEqCalDayTitle');
        var calDayStock = document.getElementById('viewEqCalDayStock');
        var calDayEvents = document.getElementById('viewEqCalDayEvents');
        var calReserveDayBtn = document.getElementById('viewEqCalReserveDayBtn');
        var calReserveFooterBtn = document.getElementById('viewEqReserveFooterBtn');

        function openReserveForEquipment(eqId, dateStr) {
            closeAllModals();
            resetReservationFormForCreate();
            var firstSelect = document.querySelector('#reserveItemRows select');
            if (firstSelect && eqId) firstSelect.value = String(eqId);
            if (dateStr) {
                var startInp = document.getElementById('res-modal-start');
                var endInp = document.getElementById('res-modal-end');
                if (startInp) startInp.value = dateStr;
                if (endInp) endInp.value = dateStr;
            }
            openModal('reserveEquipmentModal');
        }

        function renderSelectedDayPanel(dayObj) {
            if (!calDayPanel || !dayObj) {
                if (calDayPanel) calDayPanel.classList.add('hidden');
                return;
            }

            calState.selectedDate = dayObj.date;
            calDayPanel.classList.remove('hidden');

            if (calDayTitle) calDayTitle.textContent = dayObj.formatted_date || dayObj.date;
            if (calDayStock) {
                calDayStock.textContent =
                    'Total: ' + dayObj.total + ' ' + calState.unitLabel +
                    ' • Reserved: ' + dayObj.reserved +
                    ' • Maint: ' + dayObj.maintenance +
                    ' • Available: ' + dayObj.available;
            }

            if (calReserveDayBtn) {
                if (!dayObj.is_past && dayObj.available > 0 && calState.equipmentId) {
                    calReserveDayBtn.classList.remove('hidden');
                    calReserveDayBtn.classList.add('inline-flex');
                    calReserveDayBtn.setAttribute('data-reserve-date', dayObj.date);
                } else {
                    calReserveDayBtn.classList.add('hidden');
                    calReserveDayBtn.classList.remove('inline-flex');
                }
            }

            if (calDayEvents) {
                calDayEvents.innerHTML = '';
                var events = Array.isArray(dayObj.events) ? dayObj.events : [];
                if (events.length === 0) {
                    var emptyP = document.createElement('p');
                    emptyP.className = 'text-[11.5px] text-muted';
                    emptyP.textContent = dayObj.is_past
                        ? 'No bookings or maintenance logged for this past date.'
                        : 'Open slot — full available stock can be reserved on this date.';
                    calDayEvents.appendChild(emptyP);
                } else {
                    events.forEach(function (ev) {
                        var row = document.createElement('div');
                        var badgeClass = ev.type === 'confirmed'
                            ? 'bg-[#e0efe2] text-[#2f7544]'
                            : (ev.type === 'pending' ? 'bg-[#fdebc9] text-[#8a6410]' : 'bg-[#fde3e3] text-[#b3262f]');

                        row.className = 'flex flex-wrap items-center justify-between gap-2 rounded-lg border border-line/70 bg-white px-3 py-2 text-[11.5px]';

                        var left = document.createElement('div');
                        left.className = 'min-w-0';

                        var titleLine = document.createElement('div');
                        titleLine.className = 'flex flex-wrap items-center gap-1.5';

                        var badge = document.createElement('span');
                        badge.className = 'inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold ' + badgeClass;
                        badge.textContent = ev.status_label || '';

                        var title = document.createElement('strong');
                        title.className = 'text-ink';
                        title.textContent = ev.title || '';

                        var qtySpan = document.createElement('span');
                        qtySpan.className = 'font-medium text-wine-dark';
                        qtySpan.textContent = '• ' + ev.quantity + ' ' + calState.unitLabel;

                        titleLine.appendChild(badge);
                        titleLine.appendChild(title);
                        titleLine.appendChild(qtySpan);

                        var sub = document.createElement('p');
                        sub.className = 'mt-0.5 text-[11px] text-muted';
                        sub.textContent = [ev.subtitle, ev.date_range].filter(Boolean).join(' • ');

                        left.appendChild(titleLine);
                        left.appendChild(sub);
                        row.appendChild(left);

                        if (ev.url) {
                            var link = document.createElement('a');
                            link.href = ev.url;
                            link.className = 'shrink-0 text-[11px] font-semibold text-wine-dark hover:underline';
                            link.textContent = 'View booking →';
                            row.appendChild(link);
                        }

                        calDayEvents.appendChild(row);
                    });
                }
            }
        }

        function renderEquipmentCalendar(payload) {
            calState.data = payload;
            calState.currentMonth = payload.month;
            calState.prevMonth = payload.prev_month;
            calState.nextMonth = payload.next_month;
            calState.todayMonth = payload.today_month || calState.todayMonth;
            if (payload.equipment && payload.equipment.unit_label) {
                calState.unitLabel = payload.equipment.unit_label;
            }

            if (calMonthLabel) calMonthLabel.textContent = payload.month_label || payload.month;
            if (!calGrid) return;

            calGrid.innerHTML = '';

            var offset = Number(payload.start_offset || 0);
            for (var i = 0; i < offset; i++) {
                var blank = document.createElement('div');
                blank.className = 'min-h-[68px] rounded-xl bg-bg-soft/40';
                blank.setAttribute('aria-hidden', 'true');
                calGrid.appendChild(blank);
            }

            var days = Array.isArray(payload.days) ? payload.days : [];
            var autoSelectDay = null;

            days.forEach(function (d) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.setAttribute('data-cal-date', d.date);

                var baseClass = 'group relative flex min-h-[68px] flex-col justify-between rounded-xl border p-2 text-left transition cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-wine';
                var toneClass = 'border-line/70 bg-white hover:border-wine/40 hover:bg-bg-soft/40';
                var dotClass = '';

                if (d.state === 'blocked' || d.state === 'maintenance') {
                    toneClass = 'border-[#e4b8c2] bg-[#faeef0] hover:border-wine';
                    dotClass = 'bg-wine-dark';
                } else if (d.state === 'confirmed') {
                    toneClass = 'border-[#b7d6be] bg-[#edf5ef] hover:border-[#2f7544]';
                    dotClass = 'bg-[#2f7544]';
                } else if (d.state === 'pending') {
                    toneClass = 'border-[#ebd6a7] bg-[#fef7e6] hover:border-[#8a6410]';
                    dotClass = 'bg-[#8a6410]';
                } else if (d.is_past) {
                    toneClass = 'border-line/50 bg-[#fcfaf9] text-muted-2 hover:border-line';
                }

                if (d.is_today) {
                    toneClass += ' border-2 border-wine-dark';
                }

                btn.className = baseClass + ' ' + toneClass;

                // Top row: day number + status dot
                var topRow = document.createElement('div');
                topRow.className = 'flex items-center justify-between gap-1';

                var dayNum = document.createElement('span');
                dayNum.className = d.is_today
                    ? 'text-[12px] font-bold text-ink underline decoration-wine-dark underline-offset-2'
                    : (d.is_past && d.state === 'open' ? 'text-[12px] font-medium text-muted-2' : 'text-[12px] font-semibold text-ink');
                dayNum.textContent = String(d.day);
                topRow.appendChild(dayNum);

                if (dotClass) {
                    var dot = document.createElement('span');
                    dot.className = 'size-2 shrink-0 rounded-full ' + dotClass;
                    dot.setAttribute('aria-hidden', 'true');
                    topRow.appendChild(dot);
                }
                btn.appendChild(topRow);

                // Bottom info: primary event title + status/qty OR Past
                var bottom = document.createElement('div');
                bottom.className = 'mt-1.5 min-w-0';

                if (d.events && d.events.length > 0) {
                    var firstEv = d.events[0];
                    var evTitle = document.createElement('p');
                    evTitle.className = 'truncate text-[10.5px] font-semibold leading-tight text-ink';
                    evTitle.textContent = firstEv.title || firstEv.status_label;
                    bottom.appendChild(evTitle);

                    var evSub = document.createElement('p');
                    evSub.className = 'mt-0.5 truncate text-[9.5px] text-muted';
                    if (d.state === 'blocked') {
                        evSub.textContent = d.maintenance > 0 && d.reserved === 0
                            ? d.maintenance + ' in maint.'
                            : 'Booked out';
                    } else if (d.events.length > 1) {
                        evSub.textContent = d.reserved + ' booked • +' + (d.events.length - 1) + ' more';
                    } else if (firstEv.type === 'maintenance') {
                        evSub.textContent = d.maintenance + ' maint. • ' + d.available + ' free';
                    } else {
                        evSub.textContent = firstEv.status_label + ' (' + firstEv.quantity + ')';
                    }
                    bottom.appendChild(evSub);
                } else if (d.is_past) {
                    var pastSpan = document.createElement('span');
                    pastSpan.className = 'text-[10px] text-muted-2';
                    pastSpan.textContent = 'Past';
                    bottom.appendChild(pastSpan);
                }
                btn.appendChild(bottom);

                btn.addEventListener('click', function () {
                    calGrid.querySelectorAll('[data-cal-date]').forEach(function (el) {
                        el.classList.remove('ring-2', 'ring-wine', 'ring-offset-1');
                    });
                    btn.classList.add('ring-2', 'ring-wine', 'ring-offset-1');
                    renderSelectedDayPanel(d);
                });

                calGrid.appendChild(btn);

                if (calState.selectedDate && d.date === calState.selectedDate) {
                    autoSelectDay = { btn: btn, day: d };
                } else if (!autoSelectDay && d.is_today) {
                    autoSelectDay = { btn: btn, day: d };
                }
            });

            if (autoSelectDay) {
                autoSelectDay.btn.classList.add('ring-2', 'ring-wine', 'ring-offset-1');
                renderSelectedDayPanel(autoSelectDay.day);
            } else {
                renderSelectedDayPanel(null);
            }
        }

        function loadEquipmentCalendar(monthStr) {
            if (!calState.calendarUrl) return;
            var seq = ++calState.requestSeq;

            if (calLoading) calLoading.classList.remove('hidden');
            if (calError) calError.classList.add('hidden');
            if (calBody) calBody.classList.add('opacity-40');

            var url = calState.calendarUrl + (monthStr ? ('?month=' + encodeURIComponent(monthStr)) : '');
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (resp) {
                    if (!resp.ok) throw new Error('Calendar fetch failed');
                    return resp.json();
                })
                .then(function (payload) {
                    if (seq !== calState.requestSeq) return;
                    if (calLoading) calLoading.classList.add('hidden');
                    if (calBody) calBody.classList.remove('opacity-40');
                    renderEquipmentCalendar(payload);
                })
                .catch(function () {
                    if (seq !== calState.requestSeq) return;
                    if (calLoading) calLoading.classList.add('hidden');
                    if (calBody) calBody.classList.remove('opacity-40');
                    if (calError) calError.classList.remove('hidden');
                });
        }

        var prevBtn = document.getElementById('viewEqCalPrev');
        var todayBtn = document.getElementById('viewEqCalToday');
        var nextBtn = document.getElementById('viewEqCalNext');
        if (prevBtn) prevBtn.addEventListener('click', function () {
            if (calState.prevMonth) { calState.selectedDate = null; loadEquipmentCalendar(calState.prevMonth); }
        });
        if (todayBtn) todayBtn.addEventListener('click', function () {
            calState.selectedDate = null;
            loadEquipmentCalendar(calState.todayMonth);
        });
        if (nextBtn) nextBtn.addEventListener('click', function () {
            if (calState.nextMonth) { calState.selectedDate = null; loadEquipmentCalendar(calState.nextMonth); }
        });

        if (calReserveDayBtn) {
            calReserveDayBtn.addEventListener('click', function () {
                openReserveForEquipment(calState.equipmentId, calReserveDayBtn.getAttribute('data-reserve-date'));
            });
        }
        if (calReserveFooterBtn) {
            calReserveFooterBtn.addEventListener('click', function () {
                openReserveForEquipment(calState.equipmentId, calState.selectedDate);
            });
        }

        document.querySelectorAll('[data-view-equipment]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = JSON.parse(btn.getAttribute('data-view-equipment') || '{}');
                var setText = function (id, val) {
                    var el = document.getElementById(id);
                    if (el) el.textContent = val;
                };
                var img = document.getElementById('viewEqImage');
                if (img) { img.src = d.image_url || ''; img.alt = d.name || ''; }
                setText('viewEqSku', d.sku || '');
                setText('viewEqTitle', d.name || 'Equipment details');
                setText('viewEqCategory', d.category_label || '');
                setText('viewEqBrandModel', [d.brand, d.model].filter(Boolean).join(' • ') || 'Standard specification');
                setText('viewEqRate', 'LKR ' + Number(d.daily_rate || 0).toLocaleString('en-US') + ' / day');
                setText('viewEqTotal', (d.total_quantity || 0) + ' ' + (d.unit_label || ''));
                setText('viewEqReserved', String(d.reserved || 0));
                setText('viewEqMaint', String(d.maintenance || 0));
                setText('viewEqAvail', String(d.available || 0));
                setText('viewEqPower', d.power_spec || 'Not specified');
                setText('viewEqSpecs', d.technical_specs || 'No additional technical notes recorded.');

                calState.equipmentId = d.id || null;
                calState.calendarUrl = d.calendar_url || '';
                calState.unitLabel = d.unit_label || 'units';
                calState.selectedDate = null;
                if (calGrid) calGrid.innerHTML = '';
                if (calDayPanel) calDayPanel.classList.add('hidden');

                openModal('viewEquipmentModal');
                loadEquipmentCalendar('{{ \Carbon\Carbon::parse($startDate)->format('Y-m') }}');
            });
        });

        // ---------- Archive / Delete Equipment ----------
        var delForm = document.getElementById('deleteEquipmentForm');
        var delName = document.getElementById('deleteEqName');
        document.querySelectorAll('[data-delete-equipment]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = JSON.parse(btn.getAttribute('data-delete-equipment') || '{}');
                if (delForm && d.url) delForm.setAttribute('action', d.url);
                if (delName) delName.textContent = d.name || 'this equipment';
                openModal('deleteEquipmentModal');
            });
        });

        // ---------- Quick Reserve Pre-select ----------
        document.querySelectorAll('[data-quick-reserve]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var eqId = btn.getAttribute('data-quick-reserve');
                var firstSelect = document.querySelector('#reserveItemRows select');
                if (firstSelect && eqId) firstSelect.value = eqId;
                openModal('reserveEquipmentModal');
            });
        });

        // ---------- Dynamic Multi-Row Builders (Reserve & Package) ----------
        function wireRepeater(containerId, addBtnId, rowAttr) {
            var container = document.getElementById(containerId);
            var addBtn = document.getElementById(addBtnId);
            if (!container || !addBtn) return;

            function reindex() {
                var rows = container.querySelectorAll('[' + rowAttr + ']');
                rows.forEach(function (row, idx) {
                    var sel = row.querySelector('select');
                    var inp = row.querySelector('input[type="number"]');
                    if (sel) sel.name = 'items[' + idx + '][equipment_id]';
                    if (inp) inp.name = 'items[' + idx + '][quantity]';
                });
            }

            container.addEventListener('click', function (e) {
                var removeBtn = e.target.closest('[data-remove-row]');
                if (!removeBtn) return;
                var rows = container.querySelectorAll('[' + rowAttr + ']');
                if (rows.length <= 1) return;
                removeBtn.closest('[' + rowAttr + ']').remove();
                reindex();
            });

            addBtn.addEventListener('click', function () {
                var first = container.querySelector('[' + rowAttr + ']');
                if (!first) return;
                var clone = first.cloneNode(true);
                var qty = clone.querySelector('input[type="number"]');
                if (qty) qty.value = '1';
                container.appendChild(clone);
                reindex();
            });
        }

        wireRepeater('reserveItemRows', 'addReserveRowBtn', 'data-reserve-row');
        wireRepeater('packageItemRows', 'addPackageRowBtn', 'data-package-row');

        function populateRepeaterRows(containerId, rowAttr, items) {
            var container = document.getElementById(containerId);
            if (!container || !Array.isArray(items) || items.length === 0) return;
            var template = container.querySelector('[' + rowAttr + ']');
            if (!template) return;
            var prototype = template.cloneNode(true);
            container.innerHTML = '';
            items.forEach(function (entry, idx) {
                var row = prototype.cloneNode(true);
                var sel = row.querySelector('select');
                var inp = row.querySelector('input[type="number"]');
                if (sel) {
                    sel.name = 'items[' + idx + '][equipment_id]';
                    sel.value = String(entry.equipment_id || '');
                }
                if (inp) {
                    inp.name = 'items[' + idx + '][quantity]';
                    inp.value = String(entry.quantity || 1);
                }
                container.appendChild(row);
            });
        }

        // ---------- Reserve Equipment: Create / Edit / Package Preset / Hold Expiry ----------
        var resForm = document.getElementById('reservationForm');
        var resMethod = document.getElementById('reservationFormMethod');
        var resTitle = document.getElementById('reserveModalTitle');
        var resSubmit = document.getElementById('reservationFormSubmit');
        var storeResUrl = resForm ? resForm.getAttribute('action') : '';
        var resStatusSel = document.getElementById('res-modal-status');
        var resHoldWrap = document.getElementById('res-hold-expires-wrap');

        function toggleHoldExpiryVisibility() {
            if (!resHoldWrap || !resStatusSel) return;
            resHoldWrap.classList.toggle('hidden', resStatusSel.value !== 'pending');
        }
        if (resStatusSel) {
            resStatusSel.addEventListener('change', toggleHoldExpiryVisibility);
            toggleHoldExpiryVisibility();
        }

        var resCreateDelWrap = document.getElementById('resCreateDeliveryWrap');
        var resCreateZoneSel = document.getElementById('res-create-zone-select');
        var resCreateNewZoneFields = document.getElementById('resCreateNewZoneFields');
        var resCreateNewArea = document.getElementById('res-create-new-area');
        var resCreateNewRate = document.getElementById('res-create-new-rate');
        var resCreateNewService = document.getElementById('res-create-new-service');

        function toggleCreateNewZoneFields() {
            if (!resCreateZoneSel || !resCreateNewZoneFields) return;
            var isNew = resCreateZoneSel.value === '__new__';
            resCreateNewZoneFields.classList.toggle('hidden', !isNew);
            [resCreateNewArea, resCreateNewRate, resCreateNewService].forEach(function (inp) {
                if (inp) inp.required = isNew;
            });
        }
        if (resCreateZoneSel) {
            resCreateZoneSel.addEventListener('change', toggleCreateNewZoneFields);
            toggleCreateNewZoneFields();
        }

        function resetReservationFormForCreate() {
            if (!resForm) return;
            resForm.reset();
            resForm.setAttribute('action', storeResUrl);
            if (resMethod) resMethod.value = 'POST';
            if (resTitle) resTitle.textContent = 'Reserve equipment';
            if (resSubmit) resSubmit.textContent = 'Save reservation';
            if (resCreateDelWrap) resCreateDelWrap.classList.remove('hidden');
            toggleCreateNewZoneFields();

            var rowContainer = document.getElementById('reserveItemRows');
            if (rowContainer) {
                var rows = rowContainer.querySelectorAll('[data-reserve-row]');
                rows.forEach(function (row, idx) {
                    if (idx > 0) row.remove();
                });
                var firstRow = rowContainer.querySelector('[data-reserve-row]');
                if (firstRow) {
                    var sel = firstRow.querySelector('select');
                    var inp = firstRow.querySelector('input[type="number"]');
                    if (sel) sel.name = 'items[0][equipment_id]';
                    if (inp) { inp.name = 'items[0][quantity]'; inp.value = '1'; }
                }
            }
            toggleHoldExpiryVisibility();
        }

        var pkgPresetSel = document.getElementById('reservePackagePreset');
        if (pkgPresetSel) {
            pkgPresetSel.addEventListener('change', function () {
                if (!pkgPresetSel.value) return;
                try {
                    var parsed = JSON.parse(pkgPresetSel.value);
                    populateRepeaterRows('reserveItemRows', 'data-reserve-row', parsed);
                } catch (err) {}
            });
        }

        document.querySelectorAll('[data-edit-reservation]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var r = {};
                try {
                    r = JSON.parse(btn.getAttribute('data-edit-reservation') || '{}');
                } catch (err) {
                    return;
                }
                if (!resForm || !r.update_url) return;

                resForm.setAttribute('action', r.update_url);
                if (resMethod) resMethod.value = 'PUT';
                if (resTitle) resTitle.textContent = 'Edit reservation';
                if (resSubmit) resSubmit.textContent = 'Update reservation';
                if (resCreateDelWrap) resCreateDelWrap.classList.add('hidden');
                [resCreateNewArea, resCreateNewRate, resCreateNewService].forEach(function (inp) {
                    if (inp) inp.required = false;
                });

                var editableStatus = (r.status === 'confirmed' || r.status === 'pending') ? r.status : 'pending';
                var map = {
                    'res-event-name': r.event_name,
                    'res-client-name': r.client_name,
                    'res-venue': r.venue,
                    'res-inquiry-select': r.vendor_inquiry_id || '',
                    'res-modal-start': r.start_date,
                    'res-modal-end': r.end_date,
                    'res-modal-status': editableStatus,
                    'res-hold-expires': r.hold_expires_at || '',
                    'res-notes': r.notes
                };
                Object.keys(map).forEach(function (id) {
                    var input = document.getElementById(id);
                    if (input) input.value = map[id] != null ? map[id] : '';
                });

                if (Array.isArray(r.items) && r.items.length > 0) {
                    populateRepeaterRows('reserveItemRows', 'data-reserve-row', r.items);
                }
                toggleHoldExpiryVisibility();
                openModal('reserveEquipmentModal');
            });
        });

        // ---------- Rental Package: Create / Edit ----------
        var pkgForm = document.getElementById('packageForm');
        var pkgMethod = document.getElementById('packageFormMethod');
        var pkgTitle = document.getElementById('pkgModalTitle');
        var pkgSubmit = document.getElementById('packageFormSubmit');
        var storePkgUrl = pkgForm ? pkgForm.getAttribute('action') : '';

        function resetPackageFormForCreate() {
            if (!pkgForm) return;
            pkgForm.reset();
            pkgForm.setAttribute('action', storePkgUrl);
            if (pkgMethod) pkgMethod.value = 'POST';
            if (pkgTitle) pkgTitle.textContent = 'Build rental package';
            if (pkgSubmit) pkgSubmit.textContent = 'Save package';
        }

        document.querySelectorAll('[data-edit-package]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var p = JSON.parse(btn.getAttribute('data-edit-package') || '{}');
                if (!pkgForm || !p.update_url) return;

                pkgForm.setAttribute('action', p.update_url);
                if (pkgMethod) pkgMethod.value = 'PUT';
                if (pkgTitle) pkgTitle.textContent = 'Edit rental package';
                if (pkgSubmit) pkgSubmit.textContent = 'Update package';

                var n = document.getElementById('pkg-name');
                var r = document.getElementById('pkg-rate');
                var d = document.getElementById('pkg-desc');
                if (n) n.value = p.name || '';
                if (r) r.value = p.package_rate != null ? p.package_rate : '';
                if (d) d.value = p.description || '';

                populateRepeaterRows('packageItemRows', 'data-package-row', p.items || []);
                openModal('packageBuilderModal');
            });
        });

        // ---------- Equipment Preparation Checklist Modal ----------
        var prepForm = document.getElementById('preparationForm');
        var prepTitle = document.getElementById('prepModalTitle');
        var prepMeta = document.getElementById('prepModalMeta');
        var prepStatusSel = document.getElementById('prep-status-select');
        var prepInspSel = document.getElementById('prep-inspection-select');
        var prepNotes = document.getElementById('prep-dispatch-notes');
        var prepList = document.getElementById('prepChecklistContainer');

        document.querySelectorAll('[data-manage-preparation]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var d = JSON.parse(btn.getAttribute('data-manage-preparation') || '{}');
                if (!prepForm || !d.update_url) return;

                prepForm.setAttribute('action', d.update_url);
                if (prepTitle) prepTitle.textContent = d.equipment_name || 'Preparation checklist';
                if (prepMeta) prepMeta.textContent = (d.booking_reference || '') + ' • ' + (d.event_name || '') + ' (' + (d.quantity || 0) + ' ' + (d.unit_label || '') + ')';
                if (prepStatusSel) prepStatusSel.value = d.preparation_status || 'not_started';
                if (prepInspSel) prepInspSel.value = d.inspection_status || 'pending';
                if (prepNotes) prepNotes.value = d.dispatch_notes || '';

                if (prepList) {
                    prepList.innerHTML = '';
                    (d.checklist || []).forEach(function (step) {
                        var row = document.createElement('label');
                        row.className = 'flex cursor-pointer items-center gap-2.5 rounded-lg border border-line/80 bg-bg-soft/45 px-3 py-2 text-[12px] text-ink';
                        var cb = document.createElement('input');
                        cb.type = 'checkbox';
                        cb.name = 'completed_keys[]';
                        cb.value = step.key || '';
                        cb.checked = Boolean(step.done);
                        cb.className = 'size-4 accent-wine';
                        var text = document.createElement('span');
                        text.textContent = step.label || '';
                        row.appendChild(cb);
                        row.appendChild(text);
                        prepList.appendChild(row);
                    });
                }

                openModal('preparationModal');
            });
        });

        // ---------- Add / Edit Delivery Zone ----------
        var zoneForm = document.getElementById('deliveryZoneForm');
        var zoneMethod = document.getElementById('zoneFormMethod');
        var zoneTitle = document.getElementById('zoneModalTitle');
        var zoneSubmit = document.getElementById('zoneFormSubmit');
        var storeZoneUrl = zoneForm ? zoneForm.getAttribute('action') : '';

        function resetZoneFormForCreate() {
            if (!zoneForm) return;
            zoneForm.reset();
            zoneForm.setAttribute('action', storeZoneUrl);
            if (zoneMethod) zoneMethod.value = 'POST';
            if (zoneTitle) zoneTitle.textContent = 'Add delivery zone';
            if (zoneSubmit) zoneSubmit.textContent = 'Save zone';
            var activeCb = document.getElementById('zone-active');
            if (activeCb) activeCb.checked = true;
        }

        document.querySelectorAll('[data-edit-zone]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var z = JSON.parse(btn.getAttribute('data-edit-zone') || '{}');
                if (!zoneForm || !z.update_url) return;

                zoneForm.setAttribute('action', z.update_url);
                if (zoneMethod) zoneMethod.value = 'PUT';
                if (zoneTitle) zoneTitle.textContent = 'Edit delivery zone';
                if (zoneSubmit) zoneSubmit.textContent = 'Update zone';

                var area = document.getElementById('zone-area');
                var rate = document.getElementById('zone-rate');
                var inc = document.getElementById('zone-included');
                var act = document.getElementById('zone-active');
                if (area) area.value = z.service_area || '';
                if (rate) rate.value = z.base_rate != null ? z.base_rate : '';
                if (inc) inc.value = z.included_service || '';
                if (act) act.checked = Boolean(z.is_active);

                openModal('deliveryZoneModal');
            });
        });

        // ---------- Per-Reservation Delivery Charges Toggle & Live Preview ----------
        var resDelCard = document.querySelector('[data-reservation-delivery-card]');
        if (resDelCard) {
            var resDelConfig = {};
            try {
                resDelConfig = JSON.parse(resDelCard.getAttribute('data-delivery-config') || '{}');
            } catch (err) {}

            var resDelReadView = document.getElementById('resDeliveryReadView');
            var resDelForm = document.getElementById('resDeliveryForm');
            var toggleDelBtn = document.getElementById('toggleDeliveryEditBtn');
            var cancelDelBtn = document.getElementById('cancelDeliveryEditBtn');

            var delZoneSel = document.getElementById('res-del-zone');
            var delExistingRateWrap = document.getElementById('resDelExistingRateWrap');
            var delBaseOverrideInp = document.getElementById('res-del-base-override');
            var delNewZoneFields = document.getElementById('resDelNewZoneFields');
            var delNewAreaInp = document.getElementById('res-new-zone-area');
            var delNewRateInp = document.getElementById('res-new-zone-rate');
            var delNewServiceInp = document.getElementById('res-new-zone-service');

            var delFuelCb = document.getElementById('res-del-fuel');
            var delFuelRateInp = document.getElementById('res-del-fuel-rate');
            var delKmInp = document.getElementById('res-del-km');
            var delKmRateInp = document.getElementById('res-del-km-rate');
            var delTripsInp = document.getElementById('res-del-trips');
            var delTripRateInp = document.getElementById('res-del-trip-rate');
            var delCrewReqSel = document.getElementById('res-del-crew-req');
            var delCrewQtyInp = document.getElementById('res-del-crew-qty');
            var delCrewEnabledCb = document.getElementById('res-del-crew-enabled');
            var delCrewRateInp = document.getElementById('res-del-crew-rate');

            var liveBaseOut = document.getElementById('resDelLiveBase');
            var liveDistOut = document.getElementById('resDelLiveDist');
            var liveTripsOut = document.getElementById('resDelLiveTrips');
            var liveDelTotalOut = document.getElementById('resDelLiveTotal');
            var sumDelOut = document.getElementById('resSummaryDeliveryTotal');
            var sumGrandOut = document.getElementById('resSummaryGrandTotal');

            var origSumDelText = sumDelOut ? sumDelOut.textContent : '';
            var origSumGrandText = sumGrandOut ? sumGrandOut.textContent : '';

            function fmtLkr(val) {
                return 'LKR ' + Math.round(Number(val || 0)).toLocaleString('en-US');
            }

            function syncZoneMode(fromZoneChange) {
                if (!delZoneSel) return;
                var isNew = delZoneSel.value === '__new__';
                if (delNewZoneFields) delNewZoneFields.classList.toggle('hidden', !isNew);
                if (delExistingRateWrap) delExistingRateWrap.classList.toggle('hidden', isNew);
                [delNewAreaInp, delNewRateInp, delNewServiceInp].forEach(function (inp) {
                    if (inp) inp.required = isNew;
                });

                if (fromZoneChange && !isNew && delBaseOverrideInp) {
                    var zones = resDelConfig.zones || {};
                    var zObj = zones[String(delZoneSel.value)];
                    delBaseOverrideInp.value = zObj ? String(zObj.base_rate) : '';
                }
            }

            function recalcReservationDelivery() {
                var zones = resDelConfig.zones || {};
                var eqTotal = Number(resDelConfig.equipment_total || 0);
                var isNew = delZoneSel && delZoneSel.value === '__new__';

                var baseRate = 0;
                var hasBase = false;
                if (isNew) {
                    if (delNewRateInp && delNewRateInp.value !== '') {
                        baseRate = Math.max(0, Number(delNewRateInp.value || 0));
                        hasBase = true;
                    }
                } else {
                    var zoneObj = delZoneSel ? zones[String(delZoneSel.value)] : null;
                    if (delBaseOverrideInp && delBaseOverrideInp.value !== '') {
                        baseRate = Math.max(0, Number(delBaseOverrideInp.value || 0));
                        hasBase = true;
                    } else if (zoneObj) {
                        baseRate = Number(zoneObj.base_rate || 0);
                        hasBase = true;
                    }
                }

                var applyFuel = delFuelCb ? delFuelCb.checked : false;
                var fuelRate = delFuelRateInp && delFuelRateInp.value !== '' ? Math.max(0, Number(delFuelRateInp.value || 0)) : 0;
                var appliedFuel = applyFuel ? fuelRate : 0;

                var extraKm = delKmInp ? Math.max(0, Number(delKmInp.value || 0)) : 0;
                var distRate = delKmRateInp && delKmRateInp.value !== '' ? Math.max(0, Number(delKmRateInp.value || 0)) : 0;
                var appliedDist = extraKm > 0 ? (extraKm * distRate) : 0;

                var extraTrips = delTripsInp ? Math.max(0, parseInt(delTripsInp.value || '0', 10) || 0) : 0;
                var tripRate = delTripRateInp && delTripRateInp.value !== '' ? Math.max(0, Number(delTripRateInp.value || 0)) : 0;
                var appliedTrips = extraTrips > 0 ? (extraTrips * tripRate) : 0;

                var crewReq = delCrewReqSel ? delCrewReqSel.value : 'technical_crew_selected';
                var crewEnabled = (delCrewEnabledCb ? delCrewEnabledCb.checked : false) && crewReq !== 'self_pickup_none';
                var crewRate = delCrewRateInp && delCrewRateInp.value !== '' ? Math.max(0, Number(delCrewRateInp.value || 0)) : 0;
                var appliedCrew = crewEnabled ? crewRate : 0;

                if (delCrewQtyInp && (!crewEnabled || crewReq === 'self_pickup_none')) {
                    delCrewQtyInp.value = '0';
                }

                var deliveryTotal = baseRate + appliedFuel + appliedDist + appliedTrips + appliedCrew;
                var grandTotal = eqTotal + deliveryTotal;

                if (liveBaseOut) liveBaseOut.textContent = hasBase ? fmtLkr(baseRate) : 'Select location';
                if (liveDistOut) liveDistOut.textContent = fmtLkr(appliedDist);
                if (liveTripsOut) liveTripsOut.textContent = fmtLkr(appliedTrips);
                if (liveDelTotalOut) liveDelTotalOut.textContent = fmtLkr(deliveryTotal);

                if (resDelForm && !resDelForm.classList.contains('hidden')) {
                    if (sumDelOut) sumDelOut.textContent = fmtLkr(deliveryTotal);
                    if (sumGrandOut) sumGrandOut.textContent = fmtLkr(grandTotal);
                }
            }

            function setDelEditMode(editing) {
                if (!resDelForm || !resDelReadView) return;
                resDelForm.classList.toggle('hidden', !editing);
                resDelReadView.classList.toggle('hidden', editing);
                if (editing) {
                    syncZoneMode(false);
                    recalcReservationDelivery();
                } else {
                    if (sumDelOut) sumDelOut.textContent = origSumDelText;
                    if (sumGrandOut) sumGrandOut.textContent = origSumGrandText;
                }
            }

            if (toggleDelBtn) {
                toggleDelBtn.addEventListener('click', function () {
                    var isHidden = resDelForm && resDelForm.classList.contains('hidden');
                    setDelEditMode(isHidden);
                });
            }
            if (cancelDelBtn) {
                cancelDelBtn.addEventListener('click', function () {
                    setDelEditMode(false);
                });
            }

            if (delZoneSel) {
                delZoneSel.addEventListener('change', function () {
                    syncZoneMode(true);
                    recalcReservationDelivery();
                });
            }

            [
                delBaseOverrideInp, delNewRateInp, delFuelCb, delFuelRateInp,
                delKmInp, delKmRateInp, delTripsInp, delTripRateInp,
                delCrewReqSel, delCrewQtyInp, delCrewEnabledCb, delCrewRateInp
            ].forEach(function (el) {
                if (!el) return;
                el.addEventListener('change', recalcReservationDelivery);
                el.addEventListener('input', recalcReservationDelivery);
            });

            if (resDelForm && !resDelForm.classList.contains('hidden')) {
                syncZoneMode(false);
                recalcReservationDelivery();
            }
        }

        // ---------- Transparent Delivery Cost Estimator ----------
        var estCard = document.getElementById('deliveryEstimatorCard');
        if (estCard) {
            var estData = JSON.parse(estCard.getAttribute('data-estimator') || '{}');
            var zoneSel = document.getElementById('est-zone-select');
            var tripsSel = document.getElementById('est-trips-select');
            var extraKmInp = document.getElementById('est-extra-km');
            var crewCb = document.getElementById('est-include-crew');

            var baseOut = document.getElementById('estBaseRate');
            var extraTripsRow = document.getElementById('estExtraTripsRow');
            var extraTripsLbl = document.getElementById('estExtraTripsLabel');
            var extraTripsVal = document.getElementById('estExtraTripsVal');
            var addOut = document.getElementById('estAdditionalCharges');
            var totalTitle = document.getElementById('estTotalTitle');
            var footnote = document.getElementById('estFootnote');
            var totalOut = document.getElementById('estTotalValue');

            function fmtLkr(n) {
                return 'LKR ' + Math.round(Number(n || 0)).toLocaleString('en-US');
            }

            function recalcEstimate() {
                if (!zoneSel) return;
                var selectedId = Number(zoneSel.value);
                var zone = (estData.zones || []).find(function (z) { return Number(z.id) === selectedId; });
                if (!zone) return;

                var settings = estData.settings || {};
                var trips = Math.max(1, Number(tripsSel ? tripsSel.value : 1));
                var extraTrips = trips - 1;
                var baseRate = Number(zone.base_rate || 0);
                var total = baseRate;
                var hasUnconfigured = false;

                if (baseOut) baseOut.textContent = fmtLkr(baseRate);

                if (extraTripsRow) {
                    if (extraTrips > 0) {
                        extraTripsRow.classList.remove('hidden');
                        extraTripsRow.classList.add('flex');
                        if (settings.additional_trip_fee != null) {
                            var tripCost = extraTrips * Number(settings.additional_trip_fee);
                            total += tripCost;
                            if (extraTripsLbl) extraTripsLbl.textContent = 'Additional trips (' + extraTrips + ' × configured fee)';
                            if (extraTripsVal) extraTripsVal.textContent = fmtLkr(tripCost);
                        } else {
                            hasUnconfigured = true;
                            if (extraTripsLbl) extraTripsLbl.textContent = 'Additional trips (' + extraTrips + ')';
                            if (extraTripsVal) extraTripsVal.textContent = 'Not configured';
                        }
                    } else {
                        extraTripsRow.classList.add('hidden');
                        extraTripsRow.classList.remove('flex');
                    }
                }

                var configuredParts = [];
                var configuredSum = 0;

                if (settings.fuel_surcharge != null) {
                    var fuel = Number(settings.fuel_surcharge);
                    configuredSum += fuel;
                    configuredParts.push('Fuel ' + fmtLkr(fuel));
                } else {
                    hasUnconfigured = true;
                }

                if (settings.extra_distance_rate != null) {
                    var km = Math.max(0, Number(extraKmInp ? extraKmInp.value : 0));
                    if (km > 0) {
                        var distCost = km * Number(settings.extra_distance_rate);
                        configuredSum += distCost;
                        configuredParts.push(km + ' km ' + fmtLkr(distCost));
                    }
                } else {
                    hasUnconfigured = true;
                }

                if (settings.crew_charge != null) {
                    if (!crewCb || crewCb.checked) {
                        var crewCost = Number(settings.crew_charge);
                        configuredSum += crewCost;
                        configuredParts.push('Crew ' + fmtLkr(crewCost));
                    }
                } else {
                    hasUnconfigured = true;
                }

                total += configuredSum;

                if (addOut) {
                    if (configuredParts.length > 0) {
                        addOut.textContent = configuredParts.join(' + ');
                        addOut.className = 'text-right font-semibold text-ink';
                    } else {
                        addOut.textContent = 'Not configured';
                        addOut.className = 'text-right font-medium text-muted';
                    }
                }

                if (totalTitle) {
                    totalTitle.textContent = hasUnconfigured ? 'Estimated base fee' : 'Estimated delivery total';
                }
                if (footnote) {
                    footnote.textContent = hasUnconfigured
                        ? 'Unconfigured additional charges may apply.'
                        : 'Calculated from verified configured rates.';
                }
                if (totalOut) {
                    totalOut.textContent = fmtLkr(total);
                }
            }

            var estimateUrl = estCard.getAttribute('data-estimate-url') || '';
            var csrfMeta = document.querySelector('meta[name="csrf-token"]');
            var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

            function renderServerEstimate(res) {
                if (baseOut) baseOut.textContent = fmtLkr(res.base_rate);
                var extraTrips = Math.max(0, Number(res.trips || 1) - 1);

                if (extraTripsRow) {
                    if (extraTrips > 0) {
                        extraTripsRow.classList.remove('hidden');
                        extraTripsRow.classList.add('flex');
                        if (res.extra_trips_cost != null) {
                            if (extraTripsLbl) extraTripsLbl.textContent = 'Additional trips (' + extraTrips + ' × configured fee)';
                            if (extraTripsVal) extraTripsVal.textContent = fmtLkr(res.extra_trips_cost);
                        } else {
                            if (extraTripsLbl) extraTripsLbl.textContent = 'Additional trips (' + extraTrips + ')';
                            if (extraTripsVal) extraTripsVal.textContent = 'Not configured';
                        }
                    } else {
                        extraTripsRow.classList.add('hidden');
                        extraTripsRow.classList.remove('flex');
                    }
                }

                var parts = [];
                if (res.fuel_surcharge != null) parts.push('Fuel ' + fmtLkr(res.fuel_surcharge));
                if (res.extra_distance_cost != null && Number(res.extra_distance_cost) > 0) parts.push('Distance ' + fmtLkr(res.extra_distance_cost));
                if (res.crew_charge != null && Number(res.crew_charge) > 0) parts.push('Crew ' + fmtLkr(res.crew_charge));

                if (addOut) {
                    if (parts.length > 0) {
                        addOut.textContent = parts.join(' + ');
                        addOut.className = 'text-right font-semibold text-ink';
                    } else {
                        addOut.textContent = 'Not configured';
                        addOut.className = 'text-right font-medium text-muted';
                    }
                }

                if (totalTitle) totalTitle.textContent = res.has_unconfigured ? 'Estimated base fee' : 'Estimated delivery total';
                if (footnote) {
                    footnote.textContent = res.has_unconfigured
                        ? 'Unconfigured charges may apply: ' + (res.unconfigured_labels || []).join(', ') + '.'
                        : 'Verified from configured database rates.';
                }
                if (totalOut) totalOut.textContent = fmtLkr(res.estimated_total);
            }

            async function verifyEstimateOnServer() {
                if (!estimateUrl || !zoneSel) return;
                try {
                    var resp = await fetch(estimateUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            zone_id: Number(zoneSel.value),
                            trips: Math.max(1, Number(tripsSel ? tripsSel.value : 1)),
                            extra_km: Math.max(0, Number(extraKmInp ? extraKmInp.value : 0)),
                            include_crew: crewCb ? Boolean(crewCb.checked) : true
                        })
                    });
                    if (resp.ok) {
                        renderServerEstimate(await resp.json());
                    }
                } catch (err) {}
            }

            function triggerEstimate() {
                recalcEstimate();
                verifyEstimateOnServer();
            }

            if (zoneSel) zoneSel.addEventListener('change', triggerEstimate);
            if (tripsSel) tripsSel.addEventListener('change', triggerEstimate);
            if (extraKmInp) extraKmInp.addEventListener('input', triggerEstimate);
            if (crewCb) crewCb.addEventListener('change', triggerEstimate);
            recalcEstimate();
        }
    })();
</script>
@endpush
