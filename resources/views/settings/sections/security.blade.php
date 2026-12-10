{{-- ================================================================
     SECURITY & CREDENTIALS
     ================================================================ --}}

<div class="st-split">

    {{-- ---------- Change master password ---------- --}}
    <x-st-card title="Change Master Password" icon="lock-keyhole" tone="wine"
               desc="Use at least 12 characters with a mix of letters, numbers and symbols.">
        <form data-demo="Master password updated (demo only - backend comes later)." class="pp-form-grid">
            <div class="pp-full">
                <x-st-field id="pw_current" label="Current password" icon="lock" type="password"
                            placeholder="••••••••••••" autocomplete="current-password" reveal />
            </div>

            <x-st-field id="pw_new" label="New password" icon="lock" type="password"
                        placeholder="••••••••••••" autocomplete="new-password" reveal />

            <x-st-field id="pw_confirm" label="Confirm new password" icon="lock" type="password"
                        placeholder="••••••••••••" autocomplete="new-password" reveal />

            <div class="pp-full">
                <div class="st-strength" data-strength>
                    <div class="st-strength-bars" data-strength-bars aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                    <p data-strength-text>Strength: waiting for input</p>
                </div>
            </div>

            <div class="pp-full st-actions">
                <button type="button" class="pp-btn" data-toast="A 24-character passphrase was suggested (demo only).">
                    <x-pf-icon name="key" :size="14" /> Generate Strong Password
                </button>
                <button type="submit" class="pp-btn pp-btn--primary">
                    <x-pf-icon name="lock" :size="14" /> Update Password
                </button>
            </div>
        </form>
    </x-st-card>

    {{-- ---------- Security summary ---------- --}}
    <x-st-card title="Security Summary" desc="Where your dossier stands right now" icon="shield-check" tone="green">
        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">Master password</p>
                <div class="st-row">
                    <p class="pp-val st-grow">Changed 12 Aug 2026</p>
                    <x-st-chip tone="green">Healthy</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Two-step verification</p>
                <div class="st-row">
                    <p class="pp-val st-grow">Authenticator + SMS</p>
                    <x-st-chip tone="green">Enforced</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Passkeys enrolled</p>
                <div class="st-row">
                    <p class="pp-val st-grow">2 devices</p>
                    <x-st-chip tone="green">Active</x-st-chip>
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
           desc="A second check whenever someone signs in or approves an escrow payment.">
    <div class="st-list">
        @foreach ([
            ['smartphone', 'Authenticator App',  'Time-based codes from Google Authenticator or a similar app', true,  'Primary'],
            ['message',    'SMS One-Time Code',  'Sent to +94 77 123 4567 via Dialog Axiata',                   true,  'Backup'],
            ['mail',       'Email Verification', 'Recovery code sent to claire.s@luxuryweddings.lk',            false, 'Off'],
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
        <x-pf-icon name="gavel" :size="13" /> Escrow releases above <b>LKR 500,000</b> always require two-step verification from both signatories.
    </div>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Passkeys ---------- --}}
    <x-st-card title="Passkeys & Biometrics" icon="fingerprint" tone="wine"
               desc="Sign contracts and approve payments without typing a password.">
        <x-slot:aside>
            <button type="button" class="pp-btn" data-open-dialog="addPasskey">
                <x-pf-icon name="plus" :size="14" /> Add Passkey
            </button>
        </x-slot:aside>

        <div class="st-list">
            <div class="pp-panel st-row">
                <span class="st-tile st-tile--green"><x-pf-icon name="key" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Digital Letterpress Passkey</b>
                    <p class="pp-note">Claire's iPhone &amp; Julian's MacBook Pro • added 12 Aug</p>
                </div>
                <x-st-chip tone="green">Active</x-st-chip>
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="fingerprint" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Biometric Seal</b>
                    <p class="pp-note">Fingerprint unlock on registered phones</p>
                </div>
                <x-st-chip tone="green">Active</x-st-chip>
            </div>
        </div>

        <p class="st-note">
            Passkeys use FIDO2 WebAuthn. The private key never leaves your device - WeddingSphere only stores the public half.
        </p>
    </x-st-card>

    {{-- ---------- Recovery codes ---------- --}}
    <x-st-card title="Recovery & Backup Codes" icon="lock-keyhole" tone="wine"
               desc="One-time codes to get back in if you lose every passkey.">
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
            <p class="st-note">4 unused codes • regenerated 12 Aug 2026</p>
            <button type="button" class="st-link-btn" data-open-dialog="regenerateCodes">
                <x-pf-icon name="swap" :size="13" /> Regenerate
            </button>
        </div>
    </x-st-card>
</div>

{{-- ---------- Recent security activity ---------- --}}
<x-st-card title="Recent Security Activity" icon="clock" tone="wine"
           desc="Every sign-in, passkey change and escrow approval on this dossier.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Activity</th>
                    <th>Device &amp; Location</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['10 Dec, 10:14 AM', 'Signed in to the couple workspace',  'MacBook Pro • Safari, Colombo',   'Success', 'green'],
                    ['09 Dec, 8:42 PM',  'Escrow release approved (LKR 1.2M)',  'iPhone 15 • App, Colombo',        'Success', 'green'],
                    ['08 Dec, 2:11 AM',  'Failed sign-in attempt',              'Windows PC • Chrome, Kandy',      'Blocked', 'red'],
                    ['05 Dec, 6:30 PM',  'New passkey enrolled',                'MacBook Pro • Touch ID, Colombo', 'Success', 'green'],
                    ['02 Dec, 9:05 AM',  'Master password changed',             'MacBook Pro • Safari, Colombo',   'Success', 'green'],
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
<dialog id="addPasskey" class="pp-dialog">
    <form data-demo="Passkey enrolled (demo only - backend comes later).">
        <div class="pp-dialog-head">
            <div>
                <h2>Add a Passkey</h2>
                <p>Register this device so you can sign contracts with a fingerprint or face scan.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="pp-form-grid">
            <div class="pp-full">
                <x-st-field id="passkey_name" label="Passkey name" icon="key" placeholder="e.g. Julian's MacBook Pro" />
            </div>
            <div class="pp-full">
                <x-st-field id="passkey_owner" label="Owner" icon="user" value="Claire Senanayake" />
            </div>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="fingerprint" :size="13" /> Your browser will ask for Touch ID, Windows Hello or your device PIN.
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Cancel</button>
            <button type="submit" class="pp-btn pp-btn--primary">Enrol Passkey</button>
        </div>
    </form>
</dialog>

<dialog id="regenerateCodes" class="pp-dialog">
    <form data-demo="New recovery codes generated (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Regenerate recovery codes?</h2>
                <p>All 10 existing codes stop working straight away.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            Store the new list somewhere safe - printed in the couple dossier or in your password manager. Each code can only be used once.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Current Codes</button>
            <button type="submit" class="pp-btn pp-btn--primary">Regenerate Codes</button>
        </div>
    </form>
</dialog>
