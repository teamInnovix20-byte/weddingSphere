@extends('layouts.dashboard')

@section('title', 'New Booking Request — WeddingSphere')
@section('nav', 'My Bookings')

@section('content')
@php
    $vendorData = $vendors->map(function ($v) {
        return [
            'id' => $v->id,
            'name' => $v->business_name,
            'category' => $v->category_label,
            'location' => $v->location_label,
            'starting_price' => (float) ($v->starting_price ?? 0),
            'packages' => $v->packages->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'summary' => $p->short_summary,
            ])->values()->all(),
        ];
    })->values()->all();
    $initialVendorId = (int) old('vendor_id', $selectedVendorId);
    $initialPackageId = (int) old('vendor_package_id', $selectedPackageId);
    $selectedAddons = (array) old('addons', []);
@endphp

<div class="mx-auto max-w-[1200px] space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="mb-1.5 flex items-center gap-1.5 text-[10.5px] text-muted-2">
                <a href="{{ route('workspace.bookings.index') }}" class="hover:text-wine">My Bookings</a>
                <span>/</span>
                <span class="font-semibold text-wine">New Booking Request</span>
            </p>
            <h1 class="font-serif text-[30px] font-semibold leading-tight text-wine-dark sm:text-[34px]">New Booking Request</h1>
            <p class="mt-1 max-w-2xl text-[12.5px] text-muted">
                Send a booking request to an approved vendor. <strong>No payment is taken at this stage</strong> — deposit payment opens only after the vendor accepts your request.
            </p>
        </div>
        <x-ws.btn variant="outline" icon="chevron-left" :href="route('workspace.bookings.index')">Back to My Bookings</x-ws.btn>
    </div>

    @if ($errors->any())
        <div role="alert" class="rounded-xl border border-[#f2c6c9] bg-[#fdeef0] px-4 py-3 text-[12px] font-medium text-[#9c2b2e]">
            {{ $errors->first() }}
        </div>
    @endif

    @if ($vendors->isEmpty())
        <x-ws.card class="px-6 py-12 text-center">
            <h2 class="font-serif text-[22px] font-semibold text-wine-dark">No Approved Vendors Available</h2>
            <p class="mx-auto mt-2 max-w-md text-[12.5px] text-muted">Once vendors are approved in the directory, you will be able to submit booking requests here.</p>
            <div class="mt-5">
                <x-ws.btn variant="primary" :href="route('vendors.explore')">Explore Vendors</x-ws.btn>
            </div>
        </x-ws.card>
    @else
        <form method="POST" action="{{ route('workspace.bookings.store') }}" id="booking-request-form" class="grid items-start gap-6 lg:grid-cols-[1.55fr_1fr]">
            @csrf

            <div class="space-y-5">
                {{-- Vendor & Package --}}
                <x-ws.card class="p-5 sm:p-6 space-y-4">
                    <x-ws.section-title title="1. Vendor & Package" sub="Choose an approved vendor and package from our live directory" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Vendor *</span>
                            <select name="vendor_id" id="br-vendor" required class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                                <option value="">Select a vendor…</option>
                                @foreach ($vendors as $vendor)
                                    <option value="{{ $vendor->id }}" @selected($initialVendorId === $vendor->id)>
                                        {{ $vendor->business_name }} ({{ $vendor->category_label }})
                                    </option>
                                @endforeach
                            </select>
                            @error('vendor_id') <span class="mt-1 block text-[11px] text-[#b3262f]">{{ $message }}</span> @enderror
                        </label>

                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Package</span>
                            <select name="vendor_package_id" id="br-package" class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                                <option value="">Standard Vendor Package</option>
                            </select>
                            @error('vendor_package_id') <span class="mt-1 block text-[11px] text-[#b3262f]">{{ $message }}</span> @enderror
                        </label>
                    </div>

                    <p id="br-package-summary" class="hidden rounded-lg bg-[#fbf3f1] px-3 py-2 text-[11.5px] text-muted"></p>
                </x-ws.card>

                {{-- Event Details --}}
                <x-ws.card class="p-5 sm:p-6 space-y-4">
                    <x-ws.section-title title="2. Event Details" sub="Tell the vendor when and where the celebration takes place" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Event Date *</span>
                            <input type="date" name="event_date" required min="{{ today()->toDateString() }}"
                                   value="{{ old('event_date', $defaultDate) }}"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                            @error('event_date') <span class="mt-1 block text-[11px] text-[#b3262f]">{{ $message }}</span> @enderror
                        </label>

                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Event Name *</span>
                            <input type="text" name="event_name" required maxlength="160"
                                   value="{{ old('event_name', $wedding?->title ?: 'Wedding Ceremony & Reception') }}"
                                   placeholder="e.g. Poruwa Ceremony & Reception"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>

                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Venue *</span>
                            <input type="text" name="venue_name" required maxlength="180"
                                   value="{{ old('venue_name', $defaultVenue) }}"
                                   placeholder="Hotel / Ballroom / Garden"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>

                        <div class="grid grid-cols-2 gap-3">
                            <label class="block text-[12px]">
                                <span class="mb-1 block font-semibold text-ink">Event Time</span>
                                <input type="text" name="event_time" maxlength="64"
                                       value="{{ old('event_time', $wedding?->nekath_time ?? '') }}"
                                       placeholder="e.g. 9:00 AM"
                                       class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                            </label>
                            <label class="block text-[12px]">
                                <span class="mb-1 block font-semibold text-ink">Guest Count</span>
                                <input type="number" name="guest_count" min="1" max="5000"
                                       value="{{ old('guest_count', $defaultGuests) }}"
                                       placeholder="e.g. 200"
                                       class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                            </label>
                        </div>
                    </div>
                </x-ws.card>

                {{-- Customer Details --}}
                <x-ws.card class="p-5 sm:p-6 space-y-4">
                    <x-ws.section-title title="3. Contact Details" sub="How the vendor can reach you about this request" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Full Name *</span>
                            <input type="text" name="customer_name" required maxlength="160"
                                   value="{{ old('customer_name', $user->name) }}"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                        <label class="block text-[12px]">
                            <span class="mb-1 block font-semibold text-ink">Email *</span>
                            <input type="email" name="customer_email" required maxlength="190"
                                   value="{{ old('customer_email', $user->email) }}"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                        <label class="block text-[12px] sm:col-span-2">
                            <span class="mb-1 block font-semibold text-ink">Phone Number *</span>
                            <input type="tel" name="customer_phone" required maxlength="40"
                                   value="{{ old('customer_phone', $user->phone ?? '') }}"
                                   placeholder="+94 77 123 4567"
                                   class="h-11 w-full rounded-lg border border-line/70 bg-field px-3 outline-none focus:border-wine/40 focus:bg-white">
                        </label>
                        <label class="block text-[12px] sm:col-span-2">
                            <span class="mb-1 block font-semibold text-ink">Notes for the Vendor</span>
                            <textarea name="notes" rows="3" maxlength="1500"
                                      placeholder="Share ceremony details, themes, or special requests..."
                                      class="w-full rounded-lg border border-line/70 bg-field px-3 py-2.5 outline-none focus:border-wine/40 focus:bg-white">{{ old('notes') }}</textarea>
                        </label>
                    </div>
                </x-ws.card>

                {{-- Optional Add-ons --}}
                <x-ws.card class="p-5 sm:p-6 space-y-3">
                    <x-ws.section-title title="4. Optional Add-Ons" sub="Server-verified prices included in your estimate" />
                    <div class="space-y-2.5">
                        @foreach ($addons as $addon)
                            <label class="flex cursor-pointer items-start justify-between gap-3 rounded-xl border border-line/70 bg-[#fbf3f1]/60 p-3.5 transition hover:border-wine/30">
                                <span class="flex items-start gap-2.5">
                                    <input type="checkbox" name="addons[]" value="{{ $addon['key'] }}"
                                           data-addon-price="{{ $addon['price'] }}"
                                           @checked(in_array($addon['key'], $selectedAddons, true))
                                           class="mt-0.5 size-4 accent-wine-dark">
                                    <span>
                                        <span class="block text-[12.5px] font-semibold text-ink">{{ $addon['name'] }}</span>
                                        <span class="block text-[11px] text-muted">{{ $addon['desc'] }}</span>
                                    </span>
                                </span>
                                <span class="shrink-0 text-[12px] font-bold text-wine-dark">+ LKR {{ number_format($addon['price']) }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-ws.card>
            </div>

            {{-- Live Estimate Summary --}}
            <div class="space-y-4 lg:sticky lg:top-6">
                <x-ws.card class="p-5 sm:p-6">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Request Summary</h2>
                        <x-ws.badge tone="gold" class="normal-case">Pending Approval</x-ws.badge>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-[12px]">
                        <div class="flex justify-between gap-3"><dt class="text-muted">Package rate</dt><dd class="font-semibold text-ink" id="sum-package">LKR 0</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-muted">Add-ons total</dt><dd class="font-semibold text-ink" id="sum-addons">LKR 0</dd></div>
                        <div class="flex justify-between gap-3 border-t border-line pt-2.5"><dt class="font-semibold text-ink">Estimated total</dt><dd class="font-serif text-[20px] font-semibold text-wine-dark" id="sum-total">LKR 0</dd></div>
                        <div class="flex justify-between gap-3 rounded-lg bg-[#fbf3f1] px-3 py-2">
                            <dt class="text-[11px] font-semibold text-wine-dark">20% Deposit (after approval)</dt>
                            <dd class="text-[12px] font-bold text-wine-dark" id="sum-deposit">LKR 0</dd>
                        </div>
                        <div class="flex justify-between gap-3 text-[11px]"><dt class="text-muted">Remaining balance (80%)</dt><dd class="font-medium text-ink" id="sum-balance">LKR 0</dd></div>
                        @if (isset($budgetSummary) && (float) ($budgetSummary['total_budget'] ?? 0) > 0)
                            <div class="flex justify-between gap-3 border-t border-line/70 pt-2.5 text-[11.5px] {{ $budgetSummary['remaining_budget'] < 0 ? 'text-[#9c2b2e]' : 'text-ink' }}">
                                <dt class="text-muted">Remaining wedding budget</dt>
                                <dd class="font-bold" id="br-remaining-budget">
                                    {{ $budgetSummary['remaining_budget'] < 0 ? '-LKR '.number_format(abs($budgetSummary['remaining_budget'])) : 'LKR '.number_format($budgetSummary['remaining_budget']) }}
                                </dd>
                            </div>
                        @endif
                    </dl>

                    @if (isset($budgetSummary) && (float) ($budgetSummary['total_budget'] ?? 0) > 0)
                        <div id="br-budget-warning" role="alert" hidden
                             class="mt-3 flex items-start gap-2 rounded-xl border border-[#f0c78b] bg-[#fdf5e6] p-3 text-[11px] leading-relaxed text-[#7a4b10]">
                            <x-ws.icon name="circle-alert" :size="14" class="mt-0.5 shrink-0 text-[#9b6114]" />
                            <div>
                                <p class="font-semibold text-[#6e420b]">Exceeds Remaining Wedding Budget</p>
                                <p id="br-budget-warning-text" class="mt-0.5"></p>
                            </div>
                        </div>
                    @endif

                    <div class="mt-4 flex items-start gap-2.5 rounded-xl bg-[#fdf1d6] p-3.5 text-[11px] leading-relaxed text-[#7a5a14]">
                        <x-ws.icon name="info" :size="14" class="mt-0.5 shrink-0" />
                        <span><b>No payment is taken now.</b> After submitting, this request goes to the vendor as <i>Pending Approval</i>. Final amounts are recalculated safely by the server.</span>
                    </div>

                    <button type="submit" id="br-submit"
                            class="mt-4 flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-wine-dark px-4 text-[13px] font-semibold text-white transition hover:bg-wine-hover disabled:opacity-60 cursor-pointer">
                        <x-ws.icon name="send" :size="14" />
                        <span id="br-submit-label">Submit Booking Request</span>
                    </button>
                </x-ws.card>
            </div>
        </form>
    @endif
</div>
@endsection

@push('scripts')
<script>
(() => {
    const vendors = @json($vendorData);
    const vendorSelect = document.getElementById('br-vendor');
    const packageSelect = document.getElementById('br-package');
    const packageSummary = document.getElementById('br-package-summary');
    const initialPackageId = @json($initialPackageId);
    const hasBudgetLimit = @json(isset($budgetSummary) && (float) ($budgetSummary['total_budget'] ?? 0) > 0);
    const remainingBudget = @json((float) ($budgetSummary['remaining_budget'] ?? 0));
    const budgetWarningEl = document.getElementById('br-budget-warning');
    const budgetWarningTextEl = document.getElementById('br-budget-warning-text');
    const lkr = (n) => 'LKR ' + Math.round(Number(n || 0)).toLocaleString('en-US');

    function selectedVendor() {
        const id = Number(vendorSelect?.value || 0);
        return vendors.find(v => v.id === id) || null;
    }

    function populatePackages(preserveId = 0) {
        const vendor = selectedVendor();
        if (!packageSelect) return;
        packageSelect.innerHTML = '';

        if (!vendor) {
            packageSelect.innerHTML = '<option value="">Select a vendor first…</option>';
            packageSummary?.classList.add('hidden');
            updateTotals();
            return;
        }

        const std = document.createElement('option');
        std.value = '';
        std.textContent = `Standard ${vendor.category} Package — ${lkr(vendor.starting_price)}`;
        std.dataset.price = String(vendor.starting_price || 0);
        packageSelect.appendChild(std);

        vendor.packages.forEach(p => {
            const opt = document.createElement('option');
            opt.value = String(p.id);
            opt.textContent = `${p.name} — ${lkr(p.price)}`;
            opt.dataset.price = String(p.price || 0);
            opt.dataset.summary = p.summary || '';
            if (preserveId && p.id === preserveId) opt.selected = true;
            packageSelect.appendChild(opt);
        });

        if (!preserveId && vendor.packages.length > 0) {
            packageSelect.selectedIndex = 1;
        }
        updateTotals();
    }

    function updateTotals() {
        const selectedOpt = packageSelect?.selectedOptions[0];
        const pkgPrice = Number(selectedOpt?.dataset?.price || 0);
        const summary = selectedOpt?.dataset?.summary || '';
        if (packageSummary) {
            packageSummary.textContent = summary;
            packageSummary.classList.toggle('hidden', !summary);
        }

        let addons = 0;
        document.querySelectorAll('input[name="addons[]"]:checked').forEach(cb => {
            addons += Number(cb.dataset.addonPrice || 0);
        });

        const total = pkgPrice + addons;
        const deposit = Math.round(total * 0.20);
        const balance = total - deposit;

        document.getElementById('sum-package').textContent = lkr(pkgPrice);
        document.getElementById('sum-addons').textContent = lkr(addons);
        document.getElementById('sum-total').textContent = lkr(total);
        document.getElementById('sum-deposit').textContent = lkr(deposit);
        document.getElementById('sum-balance').textContent = lkr(balance);

        if (budgetWarningEl && hasBudgetLimit) {
            const isOver = total > remainingBudget;
            budgetWarningEl.hidden = !isOver;
            if (isOver && budgetWarningTextEl) {
                const overBy = Math.max(0, total - remainingBudget);
                const remText = remainingBudget < 0 ? '-' + lkr(Math.abs(remainingBudget)) : lkr(remainingBudget);
                budgetWarningTextEl.innerHTML = `This booking estimate (${lkr(total)}) exceeds your remaining budget (${remText}) by <strong>${lkr(overBy)}</strong>. You can still submit the request or <a href="{{ route('workspace.weddings') }}" class="font-semibold underline">update your limit</a>.`;
            }
        }
    }

    vendorSelect?.addEventListener('change', () => populatePackages(0));
    packageSelect?.addEventListener('change', updateTotals);
    document.querySelectorAll('input[name="addons[]"]').forEach(cb => cb.addEventListener('change', updateTotals));
    document.getElementById('booking-request-form')?.addEventListener('submit', () => {
        const btn = document.getElementById('br-submit');
        const label = document.getElementById('br-submit-label');
        if (btn) btn.disabled = true;
        if (label) label.textContent = 'Submitting Request…';
    });

    populatePackages(initialPackageId);
})();
</script>
@endpush
