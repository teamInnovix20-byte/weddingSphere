{{-- ================================================================
     ESCROW BILLING & VAT
     ================================================================ --}}

{{-- ---------- Current plan ---------- --}}
<x-st-card>
    <div class="st-plan">
        <div class="st-plan-id">
            <span class="st-plan-ico"><x-pf-icon name="landmark" :size="20" /></span>
            <div>
                <p class="pp-label">Current plan</p>
                <h2 class="st-plan-name">Premier Couple Suite</h2>
                <p class="st-plan-meta">
                    LKR 45,000 per event <i></i> renews 18 Dec 2026 <i></i> 2 people
                </p>
            </div>
        </div>

        <div class="st-head-aside">
            <button type="button" class="pp-btn pp-btn--primary" data-toast="Plan changes are coming soon.">
                <x-pf-icon name="swap" :size="14" /> Change Plan
            </button>
        </div>
    </div>

    <div class="st-plan-tags">
        <span>Unlimited invitations</span>
        <span>Two-person payment approval</span>
        <span>Contract storage</span>
        <span>Wedding timeline</span>
        <span>Priority support</span>
    </div>
</x-st-card>

{{-- ---------- Billing details ---------- --}}
<x-st-card title="Billing Details" icon="id-card" tone="wine"
           desc="These details appear on your invoices.">
    <x-slot:aside>
        <x-st-chip tone="green" icon="circle-check">VAT verified</x-st-chip>
    </x-slot:aside>

@php
    $billingHolder = $wedding?->bride_name ?: ($user?->name ?? 'Account Holder');
    $billingEmail = $user?->email ?? '';
    $accountCode = 'WS-'.str_pad((string) ($user?->id ?? 1), 4, '0', STR_PAD_LEFT);
@endphp

    <form data-demo="Billing details saved (demo only - backend comes later)." class="pp-form-grid">
        <x-st-field id="b_name" label="Billing name" icon="user" :value="$billingHolder" autocomplete="name" />

        <x-st-field id="b_vat" label="VAT number" icon="id-card" placeholder="e.g. 134567890-7000"
                    value="134567890-7000" />

        <div class="pp-full">
            <x-st-field id="b_addr" label="Billing address" icon="map-pin"
                        value="14/2 Alfred Place, Colombo 03, Western Province 00300" autocomplete="street-address" />
        </div>

        <x-st-field id="b_city" label="City" icon="map-pin" value="Colombo 03" />

        <x-st-field id="b_email" label="Invoice email" icon="mail" type="email"
                    :value="$billingEmail" autocomplete="email" />

        <div class="pp-full">
            <label for="b_notes">Note on invoices</label>
            <div class="pp-field pp-field--textarea">
                <x-pf-icon name="edit" :size="15" />
                <textarea id="b_notes" name="b_notes" rows="2"
                          placeholder="Note shown on every invoice">Account #{{ $accountCode }}. All amounts in LKR, including 18% VAT.</textarea>
            </div>
        </div>

        <div class="pp-full st-actions">
            <button type="button" class="pp-btn" data-toast="The VAT certificate download is coming soon.">
                <x-pf-icon name="download" :size="14" /> Download VAT Certificate
            </button>
            <button type="submit" class="pp-btn pp-btn--primary">Save Billing Details</button>
        </div>
    </form>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Payment methods ---------- --}}
    <x-st-card title="Payment Methods" icon="credit-card" tone="wine"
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
               desc="How your invoices are issued.">
        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">VAT number</p>
                <div class="st-row">
                    <p class="pp-val st-grow">134567890-7000</p>
                    <x-st-chip tone="green">Verified</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Currency</p>
                <p class="pp-val">LKR • 18% VAT included</p>
            </div>
        </div>

        <p class="st-note">
            Invoices are issued by SafeHaven Trust and kept for seven years.
        </p>
    </x-st-card>
</div>

{{-- ---------- Invoice history ---------- --}}
<x-st-card title="Invoice History" icon="download" tone="wine"
           desc="All invoices for your account.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Invoice</th>
                    <th>Date</th>
                    <th>Description</th>
                    <th>Amount (with VAT)</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['INV-2026-0412', '12 Oct 2026', 'Premier Couple Suite (yearly)',    'LKR 45,000', 'Paid',       'green'],
                    ['INV-2026-0377', '18 Sep 2026', 'Payment to Asiri Atelier',         'LKR 12,500', 'Paid',       'green'],
                    ['INV-2026-0301', '02 Aug 2026', 'Payment to Ceylon Florals',        'LKR 8,750',  'Paid',       'green'],
                    ['INV-2026-0288', '24 Jul 2026', 'Wedding timeline add-on',          'LKR 6,200',  'Paid',       'green'],
                    ['INV-2026-0511', '01 Dec 2026', 'Premier Couple Suite (renewal)',   'LKR 45,000', 'Due 18 Dec', 'gold'],
                ] as [$number, $date, $description, $amount, $status, $tone])
                    <tr>
                        <td class="st-strong st-nowrap">{{ $number }}</td>
                        <td class="st-muted st-nowrap">{{ $date }}</td>
                        <td class="st-muted">{{ $description }}</td>
                        <td class="st-strong st-nowrap">{{ $amount }}</td>
                        <td><x-st-chip :tone="$tone">{{ $status }}</x-st-chip></td>
                        <td>
                            <button type="button" class="st-icon-btn" data-toast="Downloading invoice {{ $number }} (demo only)."
                                    aria-label="Download invoice {{ $number }}">
                                <x-pf-icon name="download" :size="15" />
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-st-card>
