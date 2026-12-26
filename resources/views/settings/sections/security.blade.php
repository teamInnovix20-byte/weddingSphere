{{-- ================================================================
     SECURITY & CREDENTIALS
     ================================================================ --}}

<div class="st-split">

    {{-- ---------- Change password ---------- --}}
    <x-st-card title="Change Password" icon="lock-keyhole" tone="wine"
               desc="Use at least 8 characters with letters, numbers and symbols.">
        <form method="POST" action="{{ route('settings.security.password') }}" class="pp-form-grid">
            @csrf

            <div class="pp-full">
                <x-st-field id="pw_current" name="current_password" label="Current password" icon="lock" type="password"
                            placeholder="Enter current password" autocomplete="current-password" required reveal />
                @error('current_password')
                    <p class="st-note" style="color: #b3262f;">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-st-field id="pw_new" name="password" label="New password" icon="lock" type="password"
                            placeholder="Enter new password" autocomplete="new-password" required reveal />
                @error('password')
                    <p class="st-note" style="color: #b3262f;">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-st-field id="pw_confirm" name="password_confirmation" label="Confirm new password" icon="lock" type="password"
                            placeholder="Re-enter new password" autocomplete="new-password" required reveal />
            </div>

            <div class="pp-full">
                <div class="st-strength" data-strength>
                    <div class="st-strength-bars" data-strength-bars aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                    <p data-strength-text>Strength: waiting for input</p>
                </div>
            </div>

            <div class="pp-full st-actions">
                <button type="button" class="pp-btn" data-suggest-password>
                    <x-pf-icon name="key" :size="14" /> Suggest a Password
                </button>
                <button type="submit" class="pp-btn pp-btn--primary">
                    <x-pf-icon name="lock" :size="14" /> Update Password
                </button>
            </div>
        </form>
    </x-st-card>

    {{-- ---------- Security status ---------- --}}
    <x-st-card title="Your Security Status" desc="How your account is protected right now" icon="shield-check" tone="green">
        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">Password</p>
                <div class="st-row">
                    <p class="pp-val st-grow">Changed 12 Aug 2026</p>
                    <x-st-chip tone="green">Good</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Two-step verification</p>
                <div class="st-row">
                    <p class="pp-val st-grow">Authenticator + SMS</p>
                    <x-st-chip tone="green">On</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Recovery codes</p>
                <div class="st-row">
                    <p class="pp-val st-grow">4 of 10 unused</p>
                    <x-st-chip tone="gold">Replace soon</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Last sign-in</p>
                <p class="pp-val">Today, 10:14 AM</p>
                <p class="pp-note">Colombo, Sri Lanka • MacBook Pro</p>
            </div>
        </div>
    </x-st-card>
</div>

{{-- ---------- Two-step verification ---------- --}}
<x-st-card title="Two-Step Verification" icon="shield-check" tone="green"
           desc="An extra code when someone signs in or approves a payment.">
    <div class="st-list">
        @foreach ([
            ['smartphone', 'Authenticator App',  'Codes from an authenticator app', true,  'Primary'],
            ['message',    'Text Message Code',  'Sent to +94 77 123 4567',         true,  'Backup'],
            ['mail',       'Email Code',         'Sent to your email',              false, 'Off'],
        ] as [$icon, $name, $note, $on, $state])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip :tone="$on ? 'green' : 'gray'">{{ $state }}</x-st-chip>
                <x-st-toggle :label="$name" :checked="$on" />
            </div>
        @endforeach
    </div>

    <div class="st-dialog-box">
        <x-pf-icon name="gavel" :size="13" /> Payments over <b>LKR 500,000</b> need two-step verification from both of you.
    </div>
</x-st-card>

{{-- ---------- Recovery codes ---------- --}}
<x-st-card title="Recovery Codes" icon="lock-keyhole" tone="wine"
           desc="Use these if you cannot sign in.">
    <x-slot:aside>
        <button type="button" class="pp-btn" data-toast="Recovery codes copied (demo only).">
            <x-pf-icon name="download" :size="14" /> Download
        </button>
    </x-slot:aside>

    <div class="st-codes">
        @foreach (['4F2A-91C7', '8B03-D5E1', '7C64-A20F', '1E9D-63B8', '5A72-CC04', '9D18-7E3A'] as $code)
            <code class="st-code">{{ $code }}</code>
        @endforeach
    </div>

    <div class="st-actions st-actions--split">
        <p class="st-note">4 unused codes • updated 12 Aug 2026</p>
        <button type="button" class="st-link-btn" data-open-dialog="regenerateCodes">
            <x-pf-icon name="swap" :size="13" /> Create New Codes
        </button>
    </div>
</x-st-card>

{{-- ---------- Recent account activity ---------- --}}
<x-st-card title="Recent Account Activity" icon="clock" tone="wine"
           desc="Recent sign-ins and account changes.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity</th>
                    <th>Device &amp; Location</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['10 Dec, 10:14 AM', 'Signed in',                'MacBook Pro • Safari, Colombo',   'Success', 'green'],
                    ['09 Dec, 8:42 PM',  'Payment approved (LKR 1.2M)', 'iPhone 15 • App, Colombo',    'Success', 'green'],
                    ['08 Dec, 2:11 AM',  'Failed sign-in',           'Windows PC • Chrome, Kandy',      'Blocked', 'red'],
                    ['02 Dec, 9:05 AM',  'Password changed',         'MacBook Pro • Safari, Colombo',   'Success', 'green'],
                ] as [$when, $what, $where, $status, $tone])
                    <tr>
                        <td class="st-muted st-nowrap">{{ $when }}</td>
                        <td class="st-strong">{{ $what }}</td>
                        <td class="st-muted">{{ $where }}</td>
                        <td><x-st-chip :tone="$tone">{{ $status }}</x-st-chip></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-st-card>

{{-- ============ pop-up windows ============ --}}
<dialog id="regenerateCodes" class="pp-dialog">
    <form data-demo="New recovery codes created (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Create new recovery codes?</h2>
                <p>All 10 old codes will stop working.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            Keep the new codes somewhere safe. Each code works only once.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Old Codes</button>
            <button type="submit" class="pp-btn pp-btn--primary">Create New Codes</button>
        </div>
    </form>
</dialog>
