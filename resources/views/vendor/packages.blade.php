@extends('layouts.vendor-dashboard')

@section('title', 'Packages & Pricing — '.$vendor->business_name.' | WeddingSphere')
@section('nav', 'Packages & Pricing')

@section('content')
@php
    $isEditMode = $editingPackage !== null;
    $formAction = $isEditMode
        ? route('vendor.packages.update', $editingPackage)
        : route('vendor.packages.store');

    $oldDeliverables = old('deliverables');
    if (is_array($oldDeliverables) && count($oldDeliverables) > 0) {
        $initialDeliverables = array_values(array_map('strval', $oldDeliverables));
    } elseif ($isEditMode && is_array($editingPackage->deliverables) && count($editingPackage->deliverables) > 0) {
        $initialDeliverables = array_values(array_map('strval', $editingPackage->deliverables));
    } else {
        $initialDeliverables = [''];
    }
@endphp

<div class="mx-auto max-w-[1400px] space-y-6" id="vendor-packages-app">

    @if (session('status'))
        <div role="status" data-auto-dismiss="5000"
             class="flex items-center justify-between gap-3 rounded-2xl border border-success-ink/20 bg-success-bg px-5 py-3.5 text-[12.5px] font-semibold text-success-ink">
            <span class="flex items-center gap-2">
                <x-ws.icon name="check" :size="16" /> {{ session('status') }}
            </span>
            <button type="button" data-dismiss-banner class="rounded-lg p-1 text-success-ink/70 hover:bg-white/60 hover:text-success-ink cursor-pointer" aria-label="Dismiss notification">
                <x-ws.icon name="x" :size="14" />
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-[#f5c2c7] bg-[#fde3e3] px-5 py-3.5 text-[12px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ================================================================
         1. HEADER CARD
         ================================================================ --}}
    <x-ws.card class="p-6">
        <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
            <div class="max-w-[600px]">
                <x-ws.badge tone="gold" icon="tag">Storefront Pricing Studio</x-ws.badge>
                <h1 class="mt-3 font-serif text-[30px] font-bold leading-tight text-ink sm:text-[34px]">
                    Packages &amp; Pricing
                </h1>
                <p class="mt-1.5 text-[12.5px] leading-relaxed text-muted">
                    Define transparent packages, pricing units, advance booking deposits, and exact deliverables for <strong>{{ $vendor->business_name }}</strong>. Active packages appear directly on your public storefront.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-ws.btn variant="outline" size="md" href="{{ $isPubliclyVisible ? route('vendors.show', $vendor) : route('vendors.explore') }}" icon="eye">
                    Preview Storefront
                </x-ws.btn>
                <x-ws.btn variant="primary" size="md" id="resetPackageBuilderBtn" icon="plus">
                    New Package
                </x-ws.btn>
            </div>
        </div>
    </x-ws.card>

    {{-- ================================================================
         2. PRICING OVERVIEW KPI CARDS
         ================================================================ --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-ws.stat-card label="Catalog" value="{{ str_pad((string) $stats['total'], 2, '0', STR_PAD_LEFT) }}" icon="package" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Saved Packages</p>
            <p class="mt-0.5 text-[10.5px] text-muted">{{ $categoryLabel }} offerings</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Public Visibility" value="{{ str_pad((string) $stats['active'], 2, '0', STR_PAD_LEFT) }}" icon="circle-check" iconTone="green">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Active On Storefront</p>
            <p class="mt-0.5 text-[10.5px] text-muted">{{ $stats['total'] - $stats['active'] }} paused</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Entry Rate" value="LKR {{ number_format($stats['lowest_price']) }}" icon="wallet" iconTone="rose">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Lowest Package Price</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Base directory anchor: LKR {{ number_format((float) $vendor->starting_price) }}</p>
        </x-ws.stat-card>

        <x-ws.stat-card label="Booking Lock" value="{{ $stats['avg_advance_pct'] }}%" icon="lock" iconTone="gold">
            <p class="mt-1 text-[11.5px] font-semibold text-ink">Average Advance Amount</p>
            <p class="mt-0.5 text-[10.5px] text-muted">Escrow deposit ratio across tiers</p>
        </x-ws.stat-card>
    </div>

    {{-- ================================================================
         3. MAIN 2-COLUMN WORKSPACE (SAVED PACKAGES | PACKAGE BUILDER FORM)
         ================================================================ --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">

        {{-- LEFT COLUMN: SAVED PACKAGES LIST --}}
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-serif text-[21px] font-bold text-ink">Your Packages</h2>
                <span class="text-[11.5px] font-medium text-muted">{{ $packages->count() }} {{ $packages->count() === 1 ? 'package' : 'packages' }} configured</span>
            </div>

            @forelse ($packages as $package)
                @php
                    $advancePct = (float) $package->price > 0
                        ? round(((float) $package->advance_amount / (float) $package->price) * 100)
                        : 0;
                    $deliverables = is_array($package->deliverables) ? $package->deliverables : [];
                    $editPayload = [
                        'id' => $package->id,
                        'action' => route('vendor.packages.update', $package),
                        'name' => $package->name,
                        'price' => (float) $package->price,
                        'short_summary' => $package->short_summary,
                        'pricing_unit' => $package->pricing_unit,
                        'advance_amount' => (float) $package->advance_amount,
                        'deliverables' => array_values($deliverables),
                    ];
                @endphp
                <x-ws.card class="p-5 transition hover:border-wine/35" data-package-card="{{ $package->id }}">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="font-serif text-[20px] font-bold text-ink">{{ $package->name }}</h3>
                                <x-ws.badge :tone="$package->is_active ? 'green' : 'gray'">
                                    {{ $package->is_active ? 'Active' : 'Paused' }}
                                </x-ws.badge>
                                <x-ws.badge tone="gold">{{ $package->pricingUnitLabel() }}</x-ws.badge>
                            </div>
                            <p class="mt-2 text-[12.5px] leading-relaxed text-muted">{{ $package->short_summary }}</p>
                        </div>

                        <div class="shrink-0 rounded-xl border border-line/70 bg-bg-soft/75 px-4 py-3 sm:min-w-[190px] sm:text-right">
                            <span class="block text-[9.5px] font-bold uppercase tracking-[.08em] text-muted-2">Package Rate</span>
                            <p class="mt-0.5 font-serif text-[22px] font-bold leading-none text-wine-dark">
                                LKR {{ number_format((float) $package->price) }}
                            </p>
                            <span class="mt-1 block text-[10.5px] font-semibold text-muted">{{ $package->pricingUnitLabel() }}</span>
                            <div class="mt-2 border-t border-line/60 pt-2 text-[11px] font-semibold text-ink">
                                Advance: LKR {{ number_format((float) $package->advance_amount) }}
                                <span class="text-[10px] font-normal text-muted">({{ $advancePct }}%)</span>
                            </div>
                        </div>
                    </div>

                    @if (count($deliverables) > 0)
                        <div class="mt-4 border-t border-line/60 pt-4">
                            <span class="block text-[10px] font-bold uppercase tracking-[.08em] text-muted-2">
                                Included Services / Deliverables
                            </span>
                            <ul class="mt-2.5 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach ($deliverables as $bullet)
                                    <li class="flex items-start gap-2 text-[12px] text-ink">
                                        <x-ws.icon name="circle-check" :size="14" class="mt-0.5 shrink-0 text-[#2f7544]" />
                                        <span>{{ $bullet }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-line/60 pt-3.5">
                        <span class="text-[10.5px] text-muted-2">
                            Updated {{ $package->updated_at?->diffForHumans() ?? 'recently' }}
                        </span>

                        <div class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('vendor.packages', ['edit' => $package->id]) }}"
                               data-edit-package='@json($editPayload)'
                               class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line bg-white px-3 text-[11.5px] font-semibold text-ink transition hover:border-wine/40 hover:text-wine-dark">
                                <x-ws.icon name="edit" :size="12" /> Edit
                            </a>

                            <form method="POST" action="{{ route('vendor.packages.toggle', $package) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-line bg-bg-soft px-3 text-[11.5px] font-semibold text-ink transition hover:bg-chip cursor-pointer">
                                    {{ $package->is_active ? 'Pause' : 'Activate' }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('vendor.packages.destroy', $package) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-[#f5c2c7] bg-[#fde3e3]/60 px-3 text-[11.5px] font-semibold text-[#b3303f] transition hover:bg-[#fde3e3] cursor-pointer">
                                    <x-ws.icon name="trash" :size="12" /> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </x-ws.card>
            @empty
                <x-ws.card class="border-dashed p-10 text-center">
                    <span class="mx-auto inline-flex size-12 items-center justify-center rounded-full bg-chip text-wine">
                        <x-ws.icon name="tag" :size="20" />
                    </span>
                    <h3 class="mt-3 font-serif text-[20px] font-bold text-ink">No packages created yet</h3>
                    <p class="mx-auto mt-1.5 max-w-[420px] text-[12.5px] leading-relaxed text-muted">
                        Use the Package Builder form on the right to add your first wedding package with pricing unit, advance booking deposit, and itemized deliverables.
                    </p>
                </x-ws.card>
            @endforelse
        </div>

        {{-- RIGHT COLUMN: STICKY PACKAGE BUILDER FORM --}}
        <aside class="xl:sticky xl:top-20">
            <x-ws.card class="p-6" id="packageBuilderCard">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <span class="text-[9.5px] font-bold uppercase tracking-[.08em] text-wine-dark/80" id="builderModeEyebrow">
                            {{ $isEditMode ? 'Editing Existing Tier' : 'Create Pricing Tier' }}
                        </span>
                        <h2 class="mt-0.5 font-serif text-[20px] font-bold text-ink" id="builderHeading">
                            {{ $isEditMode ? 'Edit Package' : 'Add New Package' }}
                        </h2>
                    </div>

                    <a href="{{ route('vendor.packages') }}"
                       id="cancelEditLink"
                       class="{{ $isEditMode ? 'inline-flex' : 'hidden' }} h-8 items-center rounded-lg border border-line bg-bg-soft px-3 text-[11px] font-semibold text-muted hover:text-ink">
                        Cancel Edit
                    </a>
                </div>

                <form method="POST" action="{{ $formAction }}" id="packageBuilderForm" class="mt-5 space-y-4">
                    @csrf
                    <input type="hidden" name="_method" id="packageFormMethod" value="{{ $isEditMode ? 'PATCH' : 'POST' }}" @if (! $isEditMode) disabled @endif>

                    {{-- Package Name --}}
                    <div>
                        <label for="packageNameInput" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                            Package Name <span class="text-[#b3303f]">*</span>
                        </label>
                        <input id="packageNameInput"
                               name="name"
                               type="text"
                               required
                               maxlength="120"
                               value="{{ old('name', $editingPackage?->name) }}"
                               placeholder="e.g. Royal Kandyan Poruwa & Reception"
                               class="mt-1.5 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] font-medium text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white">
                        @error('name')
                            <p class="mt-1 text-[11px] text-[#b3303f]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Price & Pricing Unit --}}
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="packagePriceInput" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Price (LKR) <span class="text-[#b3303f]">*</span>
                            </label>
                            <input id="packagePriceInput"
                                   name="price"
                                   type="number"
                                   required
                                   min="0"
                                   step="100"
                                   value="{{ old('price', $editingPackage ? (float) $editingPackage->price : '') }}"
                                   placeholder="185000"
                                   class="mt-1.5 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] font-semibold text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white">
                            @error('price')
                                <p class="mt-1 text-[11px] text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="packageUnitSelect" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Pricing Unit <span class="text-[#b3303f]">*</span>
                            </label>
                            @php
                                $selectedUnit = old('pricing_unit', $editingPackage?->pricing_unit ?? 'per_event');
                            @endphp
                            <select id="packageUnitSelect"
                                    name="pricing_unit"
                                    required
                                    class="mt-1.5 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] font-medium text-ink outline-none transition focus:border-wine focus:bg-white">
                                @foreach ($pricingUnits as $unitKey => $unitLabel)
                                    <option value="{{ $unitKey }}" @selected($selectedUnit === $unitKey)>{{ $unitLabel }}</option>
                                @endforeach
                            </select>
                            @error('pricing_unit')
                                <p class="mt-1 text-[11px] text-[#b3303f]">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Advance Amount --}}
                    <div>
                        <div class="flex items-center justify-between">
                            <label for="packageAdvanceInput" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Advance Amount (LKR) <span class="text-[#b3303f]">*</span>
                            </label>
                            <span id="advanceRatioHint" class="text-[10.5px] font-semibold text-wine-dark"></span>
                        </div>
                        <input id="packageAdvanceInput"
                               name="advance_amount"
                               type="number"
                               required
                               min="0"
                               step="100"
                               value="{{ old('advance_amount', $editingPackage ? (float) $editingPackage->advance_amount : '') }}"
                               placeholder="37000"
                               class="mt-1.5 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] font-semibold text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white">
                        <p class="mt-1 text-[10.5px] text-muted">Deposit payable by couples to confirm and lock their date.</p>
                        @error('advance_amount')
                            <p class="mt-1 text-[11px] text-[#b3303f]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Short Summary --}}
                    <div>
                        <label for="packageSummaryInput" class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                            Short Summary <span class="text-[#b3303f]">*</span>
                        </label>
                        <textarea id="packageSummaryInput"
                                  name="short_summary"
                                  rows="3"
                                  required
                                  maxlength="280"
                                  placeholder="Brief overview of what this package covers for couples..."
                                  class="mt-1.5 block w-full rounded-lg border border-line bg-field px-3 py-2 text-[12.5px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white">{{ old('short_summary', $editingPackage?->short_summary) }}</textarea>
                        @error('short_summary')
                            <p class="mt-1 text-[11px] text-[#b3303f]">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Included Services / Deliverables Dynamic Bullet List --}}
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-[10.5px] font-bold uppercase tracking-[.06em] text-muted-2">
                                Included Services / Deliverables <span class="text-[#b3303f]">*</span>
                            </label>
                            <button type="button"
                                    id="addDeliverableBtn"
                                    class="inline-flex h-7 items-center gap-1 rounded-full bg-chip px-3 text-[11px] font-bold text-wine-dark transition hover:bg-wine hover:text-white cursor-pointer">
                                + Add Item
                            </button>
                        </div>

                        <div id="deliverablesList" class="mt-2 space-y-2">
                            @foreach ($initialDeliverables as $bulletValue)
                                <div class="flex items-center gap-2" data-deliverable-row>
                                    <span class="inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-success-bg text-success-ink">
                                        <x-ws.icon name="check" :size="12" />
                                    </span>
                                    <input type="text"
                                           name="deliverables[]"
                                           required
                                           maxlength="180"
                                           value="{{ $bulletValue }}"
                                           placeholder="e.g. Full-day Poruwa & reception photography"
                                           class="h-9 min-w-0 flex-1 rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white">
                                    <button type="button"
                                            data-remove-deliverable
                                            class="inline-flex size-8 shrink-0 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f] cursor-pointer"
                                            title="Remove deliverable item"
                                            aria-label="Remove deliverable item">
                                        <x-ws.icon name="x" :size="13" />
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        @if ($errors->has('deliverables') || $errors->has('deliverables.*'))
                            <p class="mt-1.5 text-[11px] text-[#b3303f]">
                                {{ $errors->first('deliverables') ?: $errors->first('deliverables.*') }}
                            </p>
                        @endif
                    </div>

                    <button type="submit"
                            id="packageSubmitBtn"
                            class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-wine-dark px-5 text-[13px] font-semibold text-white shadow-xs transition hover:bg-wine cursor-pointer">
                        <x-ws.icon name="check" :size="15" />
                        <span id="packageSubmitLabel">{{ $isEditMode ? 'Save Package Changes' : 'Save Package' }}</span>
                    </button>
                </form>
            </x-ws.card>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('packageBuilderForm');
        var methodInput = document.getElementById('packageFormMethod');
        var eyebrow = document.getElementById('builderModeEyebrow');
        var heading = document.getElementById('builderHeading');
        var submitLabel = document.getElementById('packageSubmitLabel');
        var cancelEditLink = document.getElementById('cancelEditLink');

        var nameInput = document.getElementById('packageNameInput');
        var priceInput = document.getElementById('packagePriceInput');
        var unitSelect = document.getElementById('packageUnitSelect');
        var advanceInput = document.getElementById('packageAdvanceInput');
        var summaryInput = document.getElementById('packageSummaryInput');
        var advanceRatioHint = document.getElementById('advanceRatioHint');

        var deliverablesList = document.getElementById('deliverablesList');
        var addDeliverableBtn = document.getElementById('addDeliverableBtn');
        var resetBtn = document.getElementById('resetPackageBuilderBtn');

        var storeUrl = @json(route('vendor.packages.store'));

        function syncAdvanceHint() {
            if (!advanceRatioHint || !priceInput || !advanceInput) return;
            var price = parseFloat(priceInput.value);
            var advance = parseFloat(advanceInput.value);
            if (!isNaN(price) && price > 0 && !isNaN(advance) && advance >= 0) {
                var pct = Math.round((advance / price) * 100);
                advanceRatioHint.textContent = pct + '% of price';
            } else {
                advanceRatioHint.textContent = '';
            }
        }

        if (priceInput) priceInput.addEventListener('input', syncAdvanceHint);
        if (advanceInput) advanceInput.addEventListener('input', syncAdvanceHint);
        syncAdvanceHint();

        function createDeliverableRow(value) {
            var row = document.createElement('div');
            row.className = 'flex items-center gap-2';
            row.setAttribute('data-deliverable-row', '');

            var iconWrap = document.createElement('span');
            iconWrap.className = 'inline-flex size-6 shrink-0 items-center justify-center rounded-full bg-success-bg text-success-ink';
            iconWrap.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>';

            var input = document.createElement('input');
            input.type = 'text';
            input.name = 'deliverables[]';
            input.required = true;
            input.maxLength = 180;
            input.value = value || '';
            input.placeholder = 'e.g. Pre-event consultation & timeline planning';
            input.className = 'h-9 min-w-0 flex-1 rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white';

            var removeBtn = document.createElement('button');
            removeBtn.type = 'button';
            removeBtn.setAttribute('data-remove-deliverable', '');
            removeBtn.className = 'inline-flex size-8 shrink-0 items-center justify-center rounded-lg border border-line bg-white text-muted transition hover:border-[#b3303f]/40 hover:text-[#b3303f] cursor-pointer';
            removeBtn.title = 'Remove deliverable item';
            removeBtn.setAttribute('aria-label', 'Remove deliverable item');
            removeBtn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>';

            row.appendChild(iconWrap);
            row.appendChild(input);
            row.appendChild(removeBtn);

            return { row: row, input: input };
        }

        function setDeliverables(items) {
            if (!deliverablesList) return;
            deliverablesList.innerHTML = '';
            var list = Array.isArray(items) && items.length > 0 ? items : [''];
            list.forEach(function (val) {
                var built = createDeliverableRow(val);
                deliverablesList.appendChild(built.row);
            });
        }

        if (addDeliverableBtn && deliverablesList) {
            addDeliverableBtn.addEventListener('click', function () {
                var rows = deliverablesList.querySelectorAll('[data-deliverable-row]');
                if (rows.length >= 20) return;
                var built = createDeliverableRow('');
                deliverablesList.appendChild(built.row);
                built.input.focus();
            });

            deliverablesList.addEventListener('click', function (e) {
                var btn = e.target.closest('[data-remove-deliverable]');
                if (!btn) return;
                var rows = deliverablesList.querySelectorAll('[data-deliverable-row]');
                var row = btn.closest('[data-deliverable-row]');
                if (!row) return;
                if (rows.length <= 1) {
                    var onlyInput = row.querySelector('input');
                    if (onlyInput) {
                        onlyInput.value = '';
                        onlyInput.focus();
                    }
                    return;
                }
                row.remove();
            });
        }

        function resetToCreateMode() {
            if (!form) return;
            form.action = storeUrl;
            if (methodInput) {
                methodInput.value = 'POST';
                methodInput.disabled = true;
            }
            if (eyebrow) eyebrow.textContent = 'Create Pricing Tier';
            if (heading) heading.textContent = 'Add New Package';
            if (submitLabel) submitLabel.textContent = 'Save Package';
            if (cancelEditLink) cancelEditLink.classList.add('hidden');
            if (nameInput) nameInput.value = '';
            if (priceInput) priceInput.value = '';
            if (unitSelect) unitSelect.value = 'per_event';
            if (advanceInput) advanceInput.value = '';
            if (summaryInput) summaryInput.value = '';
            setDeliverables(['']);
            syncAdvanceHint();
            if (nameInput) nameInput.focus();
        }

        if (resetBtn) {
            resetBtn.addEventListener('click', function () {
                resetToCreateMode();
            });
        }

        document.querySelectorAll('[data-edit-package]').forEach(function (link) {
            link.addEventListener('click', function (e) {
                e.preventDefault();
                var data = JSON.parse(link.getAttribute('data-edit-package') || '{}');
                if (!form || !data.action) return;

                form.action = data.action;
                if (methodInput) {
                    methodInput.value = 'PATCH';
                    methodInput.disabled = false;
                }
                if (eyebrow) eyebrow.textContent = 'Editing Existing Tier';
                if (heading) heading.textContent = 'Edit Package';
                if (submitLabel) submitLabel.textContent = 'Save Package Changes';
                if (cancelEditLink) cancelEditLink.classList.remove('hidden');

                if (nameInput) nameInput.value = data.name || '';
                if (priceInput) priceInput.value = data.price != null ? String(data.price) : '';
                if (unitSelect) unitSelect.value = data.pricing_unit || 'per_event';
                if (advanceInput) advanceInput.value = data.advance_amount != null ? String(data.advance_amount) : '';
                if (summaryInput) summaryInput.value = data.short_summary || '';
                setDeliverables(data.deliverables || []);
                syncAdvanceHint();

                if (nameInput) nameInput.focus();
            });
        });
    })();
</script>
@endpush
