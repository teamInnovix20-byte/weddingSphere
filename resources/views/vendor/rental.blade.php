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
            @else
                <x-ws.btn variant="outline" size="md" icon="edit" data-open-modal="additionalChargesModal">
                    Edit charges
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

        // ---------- View Equipment Details ----------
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
                openModal('viewEquipmentModal');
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

        function resetReservationFormForCreate() {
            if (!resForm) return;
            resForm.reset();
            resForm.setAttribute('action', storeResUrl);
            if (resMethod) resMethod.value = 'POST';
            if (resTitle) resTitle.textContent = 'Reserve equipment';
            if (resSubmit) resSubmit.textContent = 'Save reservation';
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
                var r = JSON.parse(btn.getAttribute('data-edit-reservation') || '{}');
                if (!resForm || !r.update_url) return;

                resForm.setAttribute('action', r.update_url);
                if (resMethod) resMethod.value = 'PUT';
                if (resTitle) resTitle.textContent = 'Edit reservation';
                if (resSubmit) resSubmit.textContent = 'Update reservation';

                var map = {
                    'res-event-name': r.event_name,
                    'res-client-name': r.client_name,
                    'res-venue': r.venue,
                    'res-inquiry-select': r.vendor_inquiry_id || '',
                    'res-modal-start': r.start_date,
                    'res-modal-end': r.end_date,
                    'res-modal-status': r.status,
                    'res-hold-expires': r.hold_expires_at || '',
                    'res-notes': r.notes
                };
                Object.keys(map).forEach(function (id) {
                    var input = document.getElementById(id);
                    if (input) input.value = map[id] != null ? map[id] : '';
                });

                populateRepeaterRows('reserveItemRows', 'data-reserve-row', r.items || []);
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
