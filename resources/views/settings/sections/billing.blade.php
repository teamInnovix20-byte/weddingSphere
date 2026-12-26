{{-- ================================================================
     ESCROW BILLING & VAT (local billing details only — no gateway)
     ================================================================ --}}

@php
    $billingProfile = $billingProfile ?? app(\App\Services\AccountSettingsService::class)->billingProfile(auth()->user());
    $hasVat = $billingProfile->hasVatNumber();
@endphp

{{-- ---------- Current plan (honest state) ---------- --}}
<x-st-card>
    <div class="st-plan">
        <div class="st-plan-id">
            <span class="st-plan-ico"><x-pf-icon name="landmark" :size="20" /></span>
            <div>
                <p class="pp-label">Subscription &amp; Escrow Gateway</p>
                <h2 class="st-plan-name">Not connected yet</h2>
                <p class="st-plan-meta">
                    Billing plans and online payments are deferred until a payment gateway is integrated.
                </p>
            </div>
        </div>

        <div class="st-head-aside">
            <x-st-chip tone="gray">Coming later</x-st-chip>
        </div>
    </div>
</x-st-card>

{{-- ---------- Billing details (real local DB persistence) ---------- --}}
<x-st-card title="Billing Details" icon="id-card" tone="wine"
           desc="Save the name, address and VAT number to use on future invoices.">
    <x-slot:aside>
        <x-st-chip :tone="$hasVat ? 'gold' : 'gray'">{{ $hasVat ? 'VAT saved (unverified)' : 'No VAT number' }}</x-st-chip>
    </x-slot:aside>

    <form method="POST" action="{{ route('settings.billing.update') }}" class="pp-form-grid">
        @csrf
        <x-st-field id="billing_name" name="billing_name" label="Billing name" icon="user"
                    :value="old('billing_name', $billingProfile->billing_name)" autocomplete="name" />
@php
    $billingHolder = $wedding?->bride_name ?: ($user?->name ?? 'Account Holder');
    $billingEmail = $user?->email ?? '';
    $accountCode = 'WS-'.str_pad((string) ($user?->id ?? 1), 4, '0', STR_PAD_LEFT);
@endphp

    <form data-demo="Billing details saved (demo only - backend comes later)." class="pp-form-grid">
        <x-st-field id="b_name" label="Billing name" icon="user" :value="$billingHolder" autocomplete="name" />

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
        <x-st-field id="b_email" label="Invoice email" icon="mail" type="email"
                    :value="$billingEmail" autocomplete="email" />

        <div class="pp-full">
            <label for="invoice_notes">Note on invoices</label>
            <div class="pp-field pp-field--textarea">
                <x-pf-icon name="edit" :size="15" />
                <textarea id="invoice_notes" name="invoice_notes" rows="2"
                          placeholder="Optional note shown on future invoices">{{ old('invoice_notes', $billingProfile->invoice_notes) }}</textarea>
                <textarea id="b_notes" name="b_notes" rows="2"
                          placeholder="Note shown on every invoice">Account #{{ $accountCode }}. All amounts in LKR, including 18% VAT.</textarea>
            </div>
        </div>

        <div class="pp-full st-actions">
            <a href="{{ route('settings.billing.download') }}" class="pp-btn">
                <x-pf-icon name="download" :size="14" /> Download Billing Summary
            </a>
            <button type="submit" class="pp-btn pp-btn--primary">Save Billing Details</button>
        </div>
    </form>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Payment methods (deferred) ---------- --}}
    <x-st-card title="Payment Methods" icon="credit-card" tone="wine"
               desc="Saved cards and bank transfers require a live payment gateway.">
        <div class="pp-panel">
            <p class="pp-val">No payment methods stored</p>
            <p class="pp-note">Card, bank transfer and LankaPay integrations will be added in a later phase.</p>
               desc="Used to pay for your plan and vendor payments.">
        <x-slot:aside>
            <button type="button" class="pp-btn" data-toast="Adding a card is coming soon.">
                <x-pf-icon name="plus" :size="14" /> Add
            </button>
        </x-slot:aside>

        <div class="st-list">
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="credit-card" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Visa •••• 4242</b>
                    <p class="pp-note">Expires 09/28 • {{ $billingHolder }}</p>
                </div>
                <x-st-chip tone="green">Default</x-st-chip>
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="landmark" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Commercial Bank Transfer</b>
                    <p class="pp-note">Used for bank payments</p>
                </div>
                <x-st-chip tone="gray">Main</x-st-chip>
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="qr-code" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">LankaPay QR</b>
                    <p class="pp-note">Scan to add money to your account</p>
                </div>
                <x-st-chip tone="gray">Backup</x-st-chip>
            </div>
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
                    <x-st-chip :tone="$hasVat ? 'gold' : 'gray'">{{ $hasVat ? 'Unverified' : 'Missing' }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Currency</p>
                <p class="pp-val">LKR</p>
            </div>
        </div>

        <p class="st-note">
            Automatic VAT registry verification is not connected yet.
        </p>
    </x-st-card>
</div>

{{-- ---------- Invoice history (empty until real records exist) ---------- --}}
<x-st-card title="Invoice History" icon="download" tone="wine"
           desc="Only real invoices recorded by the platform will appear here.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="5" class="st-muted">No invoices have been issued yet.</td>
                </tr>
            </tbody>
        </table>
    </div>
</x-st-card>
