@extends('layouts.admin')

@section('title', 'Platform Settings & Fee Rules - WeddingSphere Admin')

@section('content')
<div>
    <x-admin.page-header
        crumb="Platform Settings & Fee Rules"
        title="Platform Settings &amp; Fee Rules"
        description="Configure global WeddingSphere commission rates, reservation deposit rules, per-category overrides, and individual vendor settlement terms.">
        <a href="{{ route('admin.platform-settings.export') }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            <x-admin.icon name="download" :size="14" class="text-muted" /> Export Fee Rules CSV
        </a>
        <a href="{{ route('admin.invoices-payouts', ['tab' => 'payouts']) }}"
           class="inline-flex h-9 items-center gap-2 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:-translate-y-0.5 hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="wallet" :size="14" /> Payouts Ledger
        </a>
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- ============ KPI Cards ============ --}}
    <section class="mt-5 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Platform fee metrics">
        <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-chip"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Total Platform Fees</p>
            <p class="mt-3 font-serif text-[28px] font-semibold leading-none text-wine-dark">LKR {{ number_format($kpis['platform_fees_total'], 0) }}</p>
            <p class="mt-2.5 text-[10px] text-muted">
                Settled: LKR {{ number_format($kpis['platform_fees_settled'], 0) }} &middot; Processing: LKR {{ number_format($kpis['platform_fees_processing'], 0) }}
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-chip text-wine"><x-admin.icon name="banknote" :size="16" /></span>
        </article>

        <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-3 right-0 h-11 w-28 rounded-tl-[70px] bg-bg-soft"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Default Commission</p>
            <p class="mt-3 font-serif text-[34px] font-semibold leading-none text-ink">{{ number_format($kpis['default_commission_rate'], 2) }}%</p>
            <p class="mt-2.5 text-[10px] text-muted">Standard platform fee deducted on vendor payouts</p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-bg-soft text-wine"><x-admin.icon name="percent" :size="16" /></span>
        </article>

        <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-[#e4ece6]"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Deposit Hold Rule</p>
            <p class="mt-3 font-serif text-[34px] font-semibold leading-none text-[#2f7544]">{{ number_format($kpis['deposit_percentage'], 0) }}%</p>
            <p class="mt-2.5 text-[10px] text-muted">VAT Rate: {{ number_format($kpis['vat_rate'], 2) }}%</p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-[#e4efe6] text-[#2f7544]"><x-admin.icon name="shield-check" :size="16" /></span>
        </article>

        <article class="relative min-h-[116px] overflow-hidden rounded-xl bg-white p-4 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <span class="pointer-events-none absolute -bottom-10 right-1 size-[110px] rounded-full bg-gold-bg/70"></span>
            <p class="text-[9.5px] font-semibold uppercase tracking-[.08em] text-muted">Custom Fee Overrides</p>
            <p class="mt-3 font-serif text-[34px] font-semibold leading-none text-[#735a22]">{{ $kpis['custom_vendor_count'] }}</p>
            <p class="mt-2.5 text-[10px] text-muted">
                Vendors on custom rates &middot; {{ $kpis['category_override_count'] }} category overrides
            </p>
            <span class="absolute right-4 top-5 inline-flex size-9 items-center justify-center rounded-full bg-gold-bg text-gold-ink"><x-admin.icon name="sliders" :size="16" /></span>
        </article>
    </section>

    {{-- ============ Global Rules + Live Fee Simulator ============ --}}
    <div class="mt-5 grid gap-5 lg:grid-cols-[1.45fr_1fr]">
        <section class="rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-line/60 pb-3.5">
                <div>
                    <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Global Fee &amp; Escrow Policy</h2>
                    <p class="mt-0.5 text-[11px] text-muted">Controls default commission fallback, escrow advance deposit rule, and minimum payout threshold.</p>
                </div>
                @if ($setting->updatedBy)
                    <span class="rounded-full bg-chip px-2.5 py-1 text-[10px] font-medium text-muted">
                        Last updated by {{ $setting->updatedBy->name }} &middot; {{ $setting->updated_at?->diffForHumans() }}
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('admin.platform-settings.global.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block text-[11.5px]">
                        <span class="mb-1 block font-semibold text-ink">Default Commission Rate (%) *</span>
                        <input type="number" step="0.01" min="0" max="50" name="default_commission_rate" id="sim-commission-input"
                               value="{{ old('default_commission_rate', number_format((float) $setting->default_commission_rate, 2, '.', '')) }}"
                               required
                               class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12.5px] font-medium text-ink outline-none focus:border-wine focus:bg-white">
                    </label>

                    <label class="block text-[11.5px]">
                        <span class="mb-1 block font-semibold text-ink">Reservation Deposit (%) *</span>
                        <input type="number" step="0.01" min="5" max="100" name="deposit_percentage" id="sim-deposit-input"
                               value="{{ old('deposit_percentage', number_format((float) $setting->deposit_percentage, 2, '.', '')) }}"
                               required
                               class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12.5px] font-medium text-ink outline-none focus:border-wine focus:bg-white">
                    </label>

                    <label class="block text-[11.5px]">
                        <span class="mb-1 block font-semibold text-ink">Platform VAT Rate (%) *</span>
                        <input type="number" step="0.01" min="0" max="30" name="vat_rate"
                               value="{{ old('vat_rate', number_format((float) $setting->vat_rate, 2, '.', '')) }}"
                               required
                               class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12.5px] font-medium text-ink outline-none focus:border-wine focus:bg-white">
                    </label>

                    <label class="block text-[11.5px]">
                        <span class="mb-1 block font-semibold text-ink">Minimum Payout Threshold (LKR) *</span>
                        <input type="number" step="100" min="0" max="1000000" name="min_payout_amount"
                               value="{{ old('min_payout_amount', number_format((float) $setting->min_payout_amount, 2, '.', '')) }}"
                               required
                               class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12.5px] font-medium text-ink outline-none focus:border-wine focus:bg-white">
                    </label>
                </div>

                <label class="block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Default Escrow Release Schedule *</span>
                    <input type="text" name="escrow_release_schedule" maxlength="220" required
                           value="{{ old('escrow_release_schedule', $setting->escrow_release_schedule) }}"
                           class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                </label>

                <label class="flex items-start gap-2.5 rounded-xl border border-line/70 bg-bg-soft/70 p-3 text-[11.5px] cursor-pointer">
                    <input type="checkbox" name="sync_matching_accounts" value="1" class="mt-0.5 size-4 accent-wine-dark">
                    <span>
                        <strong class="block font-semibold text-ink">Sync vendor payout accounts currently on the previous default rate</strong>
                        <span class="block text-[10.5px] text-muted">Vendors with negotiated custom overrides remain untouched.</span>
                    </span>
                </label>

                <div class="flex justify-end pt-1">
                    <button type="submit"
                            class="inline-flex h-10 cursor-pointer items-center gap-2 rounded-lg bg-wine-dark px-5 text-[12px] font-semibold text-white transition hover:bg-wine">
                        <x-admin.icon name="save" :size="14" /> Save Global Fee Rules
                    </button>
                </div>
            </form>
        </section>

        {{-- Live Fee Calculator & Audit Trail --}}
        <div class="space-y-5">
            <section class="rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Live Fee &amp; Payout Simulator</h2>
                <p class="mt-0.5 text-[11px] text-muted">Preview settlement math using the commission &amp; deposit percentages on the left.</p>

                <label class="mt-3 block text-[11.5px]">
                    <span class="mb-1 block font-semibold text-ink">Sample Booking Package Amount (LKR)</span>
                    <input type="number" id="sim-gross-input" value="250000" min="0" step="1000"
                           class="h-10 w-full rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[12.5px] font-semibold text-ink outline-none focus:border-wine focus:bg-white">
                </label>

                <dl class="mt-4 space-y-2 rounded-xl bg-[#fbf8f6] p-3.5 text-[11.5px]">
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Couple Deposit Hold</dt>
                        <dd id="sim-deposit-out" class="font-semibold text-ink">LKR 50,000</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-muted">Platform Fee Retained</dt>
                        <dd id="sim-fee-out" class="font-semibold text-wine-dark">LKR 12,500</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-t border-line/70 pt-2">
                        <dt class="font-semibold text-ink">Net Vendor Payout</dt>
                        <dd id="sim-net-out" class="font-serif text-[18px] font-bold text-[#2f7544]">LKR 237,500</dd>
                    </div>
                </dl>
            </section>

            <section class="rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-serif text-[18px] font-semibold text-wine-dark">Recent Fee Audits</h2>
                    <a href="{{ route('admin.audit', ['domain' => 'cfg']) }}" class="text-[11px] font-semibold text-wine hover:underline">Full Ledger</a>
                </div>
                <ul class="mt-3 space-y-2.5 text-[11px]">
                    @forelse ($recentLogs as $log)
                        <li class="rounded-lg border border-line/60 bg-[#fbf8f6] px-3 py-2">
                            <p class="font-semibold text-ink">{{ $log->title }}</p>
                            <p class="mt-0.5 text-muted">{{ $log->summary }}</p>
                            <p class="mt-1 text-[10px] text-muted-2">{{ $log->actor_name }} &middot; {{ $log->occurred_at?->diffForHumans() }}</p>
                        </li>
                    @empty
                        <li class="rounded-lg bg-[#fbf8f6] px-3 py-3 text-muted">No platform fee rule changes logged yet.</li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>

    {{-- ============ Category-Level Commission Overrides ============ --}}
    <section class="mt-5 rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 pb-3.5">
            <div>
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Category Commission Overrides</h2>
                <p class="mt-0.5 text-[11px] text-muted">Leave blank to inherit the {{ number_format($kpis['default_commission_rate'], 2) }}% global rate, or set a category-specific commission %.</p>
            </div>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[680px] border-collapse text-left text-[12px]">
                <thead>
                    <tr class="border-b border-line/80 text-[10px] font-semibold uppercase tracking-[.08em] text-muted">
                        <th class="py-2.5 pr-4">Category</th>
                        <th class="py-2.5 pr-4">Classification</th>
                        <th class="py-2.5 pr-4">Effective Rate</th>
                        <th class="py-2.5 text-right">Override Commission (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/50">
                    @foreach ($categories as $category)
                        @php
                            $hasCatOverride = $category->commission_rate !== null;
                            $effectiveCatRate = $hasCatOverride ? (float) $category->commission_rate : $kpis['default_commission_rate'];
                        @endphp
                        <tr class="hover:bg-[#fbf8f6]/70">
                            <td class="py-2.5 pr-4 font-semibold text-ink">
                                {{ $category->name }}
                                <span class="block font-mono text-[10px] font-normal text-muted-2">{{ $category->slug }}</span>
                            </td>
                            <td class="py-2.5 pr-4">
                                <span class="inline-flex rounded-full bg-chip px-2 py-0.5 text-[10px] font-semibold text-wine-dark capitalize">
                                    {{ $category->classification }}
                                </span>
                            </td>
                            <td class="py-2.5 pr-4">
                                <span class="font-semibold {{ $hasCatOverride ? 'text-wine-dark' : 'text-ink' }}">
                                    {{ number_format($effectiveCatRate, 2) }}%
                                </span>
                                <span class="ml-1 text-[10px] text-muted">
                                    ({{ $hasCatOverride ? 'Category override' : 'Global default' }})
                                </span>
                            </td>
                            <td class="py-2.5 text-right">
                                <form method="POST" action="{{ route('admin.platform-settings.categories.update', $category) }}" class="inline-flex items-center justify-end gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <input type="number" step="0.01" min="0" max="50" name="commission_rate"
                                           value="{{ $category->commission_rate !== null ? number_format((float) $category->commission_rate, 2, '.', '') : '' }}"
                                           placeholder="{{ number_format($kpis['default_commission_rate'], 2) }}"
                                           aria-label="Commission rate for {{ $category->name }}"
                                           class="h-8 w-24 rounded-lg border border-line/80 bg-[#fbf8f6] px-2 text-right text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                                    <button type="submit" class="h-8 cursor-pointer rounded-lg bg-[#f2ede5] px-3 text-[11px] font-semibold text-ink transition hover:bg-chip hover:text-wine-dark">
                                        Save
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- ============ Per-Vendor Commission Overrides ============ --}}
    <section class="mt-5 rounded-xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line/60 pb-3.5">
            <div>
                <h2 class="font-serif text-[20px] font-semibold text-wine-dark">Vendor Commission &amp; Settlement Rules</h2>
                <p class="mt-0.5 text-[11px] text-muted">Override commission rates or escrow release schedules for individual partner storefronts.</p>
            </div>

            <form method="GET" action="{{ route('admin.platform-settings') }}" class="flex flex-wrap items-center gap-2">
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search vendor or category..."
                       class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-3 text-[11.5px] outline-none focus:border-wine focus:bg-white">
                <select name="override" onchange="this.form.submit()" class="h-9 rounded-lg border border-line/80 bg-[#fbf8f6] px-2.5 text-[11.5px] outline-none">
                    <option value="all" @selected($filters['override'] === 'all')>All Vendors</option>
                    <option value="custom" @selected($filters['override'] === 'custom')>Custom Overrides Only</option>
                    <option value="default" @selected($filters['override'] === 'default')>Default Rate Only</option>
                </select>
                <button type="submit" class="h-9 cursor-pointer rounded-lg bg-wine-dark px-3.5 text-[11.5px] font-semibold text-white hover:bg-wine">Filter</button>
            </form>
        </div>

        <div class="mt-4 overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse text-left text-[12px]">
                <thead>
                    <tr class="border-b border-line/80 text-[10px] font-semibold uppercase tracking-[.08em] text-muted">
                        <th class="py-2.5 pr-4">Vendor Storefront</th>
                        <th class="py-2.5 pr-4">Category</th>
                        <th class="py-2.5 pr-4">Effective Rate</th>
                        <th class="py-2.5 pr-4">Lifetime Fees</th>
                        <th class="py-2.5 text-right">Update Commission / Schedule</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line/50">
                    @forelse ($vendors as $vendor)
                        @php
                            $account = $vendor->payoutAccount;
                            $effectiveRate = \App\Models\PlatformSetting::effectiveCommissionRateForVendor($vendor);
                            $isCustom = $account && (float) $account->commission_rate !== $kpis['default_commission_rate'];
                        @endphp
                        <tr class="hover:bg-[#fbf8f6]/70">
                            <td class="py-3 pr-4">
                                <span class="block font-semibold text-ink">{{ $vendor->business_name }}</span>
                                <span class="block text-[10.5px] text-muted">{{ $vendor->user?->email ?? $vendor->contact_email }}</span>
                            </td>
                            <td class="py-3 pr-4 text-muted">{{ $vendor->category_label ?? ucfirst(str_replace('-', ' ', (string) $vendor->category)) }}</td>
                            <td class="py-3 pr-4">
                                <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10.5px] font-bold {{ $isCustom ? 'bg-gold-bg text-gold-ink' : 'bg-[#e4efe6] text-[#2f7544]' }}">
                                    {{ number_format($effectiveRate, 2) }}%
                                    &middot; {{ $isCustom ? 'Custom' : 'Default' }}
                                </span>
                            </td>
                            <td class="py-3 pr-4">
                                <span class="font-semibold text-ink">LKR {{ number_format((float) ($vendor->platform_fees_sum ?? 0), 0) }}</span>
                                <span class="block text-[10px] text-muted">{{ (int) ($vendor->payouts_count ?? 0) }} transfers</span>
                            </td>
                            <td class="py-3 text-right">
                                <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                    <form method="POST" action="{{ route('admin.platform-settings.vendors.update', $vendor) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="mode" value="custom">
                                        <input type="number" step="0.01" min="0" max="50" name="commission_rate"
                                               value="{{ number_format($effectiveRate, 2, '.', '') }}"
                                               aria-label="Commission rate for {{ $vendor->business_name }}"
                                               class="h-8 w-20 rounded-lg border border-line/80 bg-[#fbf8f6] px-2 text-right text-[11.5px] outline-none focus:border-wine focus:bg-white">
                                        <input type="text" name="release_schedule"
                                               value="{{ $account?->release_schedule ?? $setting->escrow_release_schedule }}"
                                               aria-label="Release schedule for {{ $vendor->business_name }}"
                                               class="h-8 w-44 rounded-lg border border-line/80 bg-[#fbf8f6] px-2 text-[11px] outline-none focus:border-wine focus:bg-white">
                                        <button type="submit" class="h-8 cursor-pointer rounded-lg bg-wine-dark px-2.5 text-[11px] font-semibold text-white hover:bg-wine">
                                            Save
                                        </button>
                                    </form>
                                    @if ($isCustom)
                                        <form method="POST" action="{{ route('admin.platform-settings.vendors.update', $vendor) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="mode" value="reset">
                                            <button type="submit" class="h-8 cursor-pointer rounded-lg bg-[#f2ede5] px-2.5 text-[11px] font-semibold text-ink hover:bg-chip">
                                                Reset
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-[12px] text-muted">No vendors matched your search filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($vendors->hasPages())
            <div class="mt-4 border-t border-line/60 pt-3">
                {{ $vendors->links() }}
            </div>
        @endif
    </section>
</div>

<script>
(() => {
    const grossEl = document.getElementById('sim-gross-input');
    const commEl = document.getElementById('sim-commission-input');
    const depEl = document.getElementById('sim-deposit-input');
    const depOut = document.getElementById('sim-deposit-out');
    const feeOut = document.getElementById('sim-fee-out');
    const netOut = document.getElementById('sim-net-out');

    const lkr = (n) => 'LKR ' + Math.round(n).toLocaleString('en-US');

    function updateSim() {
        const gross = Math.max(0, Number(grossEl?.value || 0));
        const comm = Math.max(0, Math.min(50, Number(commEl?.value || 0)));
        const dep = Math.max(0, Math.min(100, Number(depEl?.value || 0)));
        const deposit = gross * (dep / 100);
        const fee = gross * (comm / 100);
        const net = Math.max(0, gross - fee);

        if (depOut) depOut.textContent = lkr(deposit);
        if (feeOut) feeOut.textContent = lkr(fee);
        if (netOut) netOut.textContent = lkr(net);
    }

    [grossEl, commEl, depEl].forEach((el) => el?.addEventListener('input', updateSim));
    updateSim();
})();
</script>
@endsection
