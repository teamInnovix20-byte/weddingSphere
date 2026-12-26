{{-- ================================================================
     ESCROW BILLING & VAT (local billing ledger — no gateway)
     ================================================================ --}}

@php
    $billingProfile = $billingProfile ?? app(\App\Services\AccountSettingsService::class)->billingProfile(auth()->user());
    $billingPlans = $billingPlans ?? collect();
    $subscription = $subscription ?? null;
    $invoices = $invoices ?? collect();
    $hasVat = $billingProfile->hasVatNumber();
    $vatVerified = $billingProfile->hasVerifiedVat();
    $vatChipTone = $vatVerified ? 'green' : ($hasVat ? 'gold' : 'gray');
    $vatChipLabel = $vatVerified ? 'VAT verified' : ($hasVat ? 'Pending verification' : 'No VAT number');
@endphp

{{-- ---------- Current plan & local plan selection ---------- --}}
<x-st-card title="Platform Plan" icon="landmark" tone="wine"
           desc="Select a plan to create a local due invoice. Online payment processing is not connected yet.">
    @if ($subscription && $subscription->plan)
        <div class="pp-panel st-row" style="margin-bottom: 14px;">
            <span class="st-tile st-tile--green"><x-pf-icon name="landmark" :size="16" /></span>
            <div class="st-grow">
                <b class="st-strong">{{ $subscription->plan->name }}</b>
                <p class="pp-note">
                    {{ $subscription->plan->currency }} {{ number_format((float) $subscription->plan->amount, 2) }} / {{ $subscription->plan->interval }}
                    @if ($subscription->current_period_end)
                        • Period ends {{ $subscription->current_period_end->timezone('Asia/Colombo')->format('j M Y') }}
                    @endif
                </p>
            </div>
            <x-st-chip :tone="$subscription->status === 'active' ? 'green' : 'gold'">{{ ucfirst($subscription->status) }}</x-st-chip>
        </div>
    @endif

    @if ($billingPlans->isNotEmpty())
        <div class="st-list">
            @foreach ($billingPlans as $plan)
                <div class="pp-panel st-row">
                    <span class="st-tile"><x-pf-icon name="sparkles" :size="16" /></span>
                    <div class="st-grow">
                        <b class="st-strong">{{ $plan->name }}</b>
                        <p class="pp-note">
                            {{ $plan->currency }} {{ number_format((float) $plan->amount, 2) }} per {{ $plan->interval }} (+18% VAT)
                        </p>
                        @if (is_array($plan->features) && $plan->features !== [])
                            <div class="st-plan-tags" style="margin-top: 8px;">
                                @foreach ($plan->features as $feature)
                                    <span>{{ $feature }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <form method="POST" action="{{ route('settings.billing.change-plan') }}">
                        @csrf
                        <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                        <button type="submit" class="pp-btn pp-btn--primary">
                            {{ $subscription && (int) $subscription->plan_id === (int) $plan->id ? 'Issue New Due Invoice' : 'Select Plan' }}
                        </button>
                    </form>
                </div>
            @endforeach
        </div>
    @else
        <div class="pp-panel">
            <p class="pp-val">No billing plans configured yet</p>
            <p class="pp-note">Online payments and plan billing will appear here once plans are published.</p>
        </div>
    @endif
</x-st-card>

{{-- ---------- Billing details (real local DB persistence) ---------- --}}
<x-st-card title="Billing Details" icon="id-card" tone="wine"
           desc="Save the name, address and VAT number rendered on your invoices.">
    <x-slot:aside>
        <x-st-chip :tone="$vatChipTone">{{ $vatChipLabel }}</x-st-chip>
    </x-slot:aside>

    <form method="POST" action="{{ route('settings.billing.update') }}" class="pp-form-grid">
        @csrf
        @method('PATCH')
        <x-st-field id="billing_name" name="billing_name" label="Billing name" icon="user"
                    :value="old('billing_name', $billingProfile->billing_name)" autocomplete="name" />

        <x-st-field id="vat_number" name="vat_number" label="VAT number" icon="id-card"
                    placeholder="e.g. 134567890-7000"
                    :value="old('vat_number', $billingProfile->vat_number)" />

        <div class="pp-full">
            <x-st-field id="billing_address" name="address" label="Billing address" icon="map-pin"
                        :value="old('address', $billingProfile->address)" autocomplete="street-address" />
        </div>

        <x-st-field id="billing_city" name="city" label="City" icon="map-pin"
                    :value="old('city', $billingProfile->city)" />

        <x-st-field id="invoice_email" name="invoice_email" label="Invoice email" icon="mail" type="email"
                    :value="old('invoice_email', $billingProfile->invoice_email)" autocomplete="email" />

        <div class="pp-full">
            <label for="invoice_notes">Note on invoices</label>
            <div class="pp-field pp-field--textarea">
                <x-pf-icon name="edit" :size="15" />
                <textarea id="invoice_notes" name="invoice_notes" rows="2"
                          placeholder="Optional note shown on future invoices">{{ old('invoice_notes', $billingProfile->invoice_notes) }}</textarea>
            </div>
        </div>

        <div class="pp-full st-actions">
            <a href="{{ route('settings.billing.download') }}" class="pp-btn">
                <x-pf-icon name="download" :size="14" /> Download Summary (JSON)
            </a>
            <button type="submit" class="pp-btn pp-btn--primary">Save Billing Details</button>
        </div>
    </form>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Payment methods (deferred until gateway exists) ---------- --}}
    <x-st-card title="Payment Methods" icon="credit-card" tone="wine"
               desc="Saved cards and online payments require a live payment gateway.">
        <x-slot:aside>
            <button type="button" class="pp-btn" disabled aria-disabled="true">
                <x-pf-icon name="plus" :size="14" /> Add payment method
            </button>
        </x-slot:aside>

        <div class="pp-panel">
            <p class="pp-val">No payment methods stored</p>
            <p class="pp-note">No card numbers, CVV, or bank credentials are stored by WeddingSphere. Online payment options will unlock once a gateway is connected.</p>
        </div>

        <div class="st-actions" style="margin-top: 12px;">
            <button type="button" class="pp-btn pp-btn--primary" disabled aria-disabled="true">
                <x-pf-icon name="credit-card" :size="14" /> Make a Payment
            </button>
        </div>
    </x-st-card>

    {{-- ---------- Tax details ---------- --}}
    <x-st-card title="Tax Details" icon="gavel" tone="green"
               desc="Current locally saved tax settings.">
        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">VAT number</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $hasVat ? $billingProfile->vat_number : 'Not provided' }}</p>
                    <x-st-chip :tone="$vatChipTone">{{ $vatVerified ? 'Verified' : ($hasVat ? 'Pending' : 'Missing') }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Currency</p>
                <p class="pp-val">{{ $billingProfile->currency ?: 'LKR' }}</p>
            </div>
        </div>

        <p class="st-note">
            VAT verification is completed manually by an administrator. Changing your VAT number resets verification back to Pending.
        </p>
    </x-st-card>
</div>

{{-- ---------- Invoice history (real database records) ---------- --}}
<x-st-card title="Invoice History" icon="download" tone="wine"
           desc="Real local invoices recorded for your account.">
    <x-slot:aside>
        <a href="{{ route('settings.billing.statement') }}" class="pp-btn">
            <x-pf-icon name="download" :size="14" /> Statement (CSV)
        </a>
    </x-slot:aside>

    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Issued</th>
                    <th>Description</th>
                    <th>Total (with VAT)</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($invoices as $invoice)
                    <tr>
                        <td class="st-strong st-nowrap">{{ $invoice->number }}</td>
                        <td class="st-muted st-nowrap">{{ $invoice->issued_at?->timezone('Asia/Colombo')->format('j M Y') ?? '—' }}</td>
                        <td class="st-muted">{{ $invoice->description }}</td>
                        <td class="st-strong st-nowrap">{{ $invoice->currency }} {{ number_format((float) $invoice->total, 2) }}</td>
                        <td><x-st-chip :tone="$invoice->statusTone()">{{ $invoice->statusLabel() }}</x-st-chip></td>
                        <td>
                            <a href="{{ route('settings.billing.invoices.download', $invoice) }}" class="st-icon-btn"
                               aria-label="Download invoice {{ $invoice->number }}">
                                <x-pf-icon name="download" :size="15" />
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="st-muted">No invoices have been issued yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-st-card>
