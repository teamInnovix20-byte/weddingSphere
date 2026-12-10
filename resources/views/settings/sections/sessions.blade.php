{{-- ================================================================
     SESSION MANAGEMENT
     ================================================================ --}}

{{-- ---------- Signed-in devices ---------- --}}
<x-st-card title="Signed-in Devices" icon="monitor" tone="wine"
           desc="If you do not recognise a device, sign it out and change your master password.">
    <x-slot:aside>
        <x-st-chip tone="gray">3 of 5 slots used</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @foreach ([
            ['laptop',     "Julian's MacBook Pro • Safari",              'Colombo, Sri Lanka • Active now',   true],
            ['smartphone', "Claire's iPhone 15 • WeddingSphere app",     'Colombo, Sri Lanka • 2 hours ago',  false],
            ['laptop',     'Windows PC • Chrome',                        'Kandy, Sri Lanka • 3 days ago',     false],
        ] as [$icon, $device, $where, $current])
            <div class="pp-panel st-row {{ $current ? 'st-current' : '' }}">
                <span class="st-tile {{ $current ? 'st-tile--green' : '' }}"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <div class="st-device-name">
                        <b>{{ $device }}</b>
                        @if ($current)
                            <x-st-chip tone="green">This device</x-st-chip>
                        @endif
                    </div>
                    <p class="pp-note">{{ $where }}</p>
                </div>

                @unless ($current)
                    <button type="button" class="st-danger-btn"
                            data-open-dialog="signOutDevice" data-confirm="{{ $device }}">Sign out</button>
                @endunless
            </div>
        @endforeach
    </div>

    <div class="st-actions st-actions--split">
        <p class="st-note">Sessions expire automatically after 30 days of inactivity.</p>
    </div>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Session security ---------- --}}
    <x-st-card title="Session Security" icon="lock" tone="green"
               desc="How long a device may stay signed in.">
        <form data-demo="Session security saved (demo only - backend comes later)." class="pp-form-grid">
            <div class="pp-full">
                <label for="session_idle">Sign out after inactivity</label>
                <div class="pp-field">
                    <x-pf-icon name="clock" :size="15" />
                    <select id="session_idle" name="session_idle">
                        <option>15 minutes</option>
                        <option selected>30 minutes</option>
                        <option>1 hour</option>
                        <option>4 hours</option>
                    </select>
                </div>
            </div>

            <div class="pp-full st-list">
                <div class="pp-panel st-row">
                    <div class="st-grow">
                        <b class="st-strong">Require password for escrow approvals</b>
                        <p class="pp-note">Even on a trusted device</p>
                    </div>
                    <x-st-toggle label="Require password for escrow approvals" :checked="true" />
                </div>

                <div class="pp-panel st-row">
                    <div class="st-grow">
                        <b class="st-strong">Bind sessions to this country</b>
                        <p class="pp-note">Sign out automatically from outside Sri Lanka</p>
                    </div>
                    <x-st-toggle label="Bind sessions to this country" :checked="false" />
                </div>
            </div>

            <div class="pp-full st-actions">
                <button type="submit" class="pp-btn pp-btn--primary">Save Session Rules</button>
            </div>
        </form>
    </x-st-card>

    {{-- ---------- Login alerts ---------- --}}
    <x-st-card title="Login Alerts" icon="bell" tone="wine"
               desc="Be told the moment a new device signs in.">
        <div class="st-list">
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="mail" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Email alert</b>
                    <p class="pp-note">claire.s@luxuryweddings.lk</p>
                </div>
                <x-st-toggle label="Email login alerts" :checked="true" />
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="message" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">WhatsApp alert</b>
                    <p class="pp-note">+94 77 123 4567</p>
                </div>
                <x-st-toggle label="WhatsApp login alerts" :checked="true" />
            </div>

            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon name="shield-check" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">Failed attempt warnings</b>
                    <p class="pp-note">After three wrong passwords in a row</p>
                </div>
                <x-st-toggle label="Failed attempt warnings" :checked="true" />
            </div>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="headset" :size="13" /> Suspicious activity? Call the nuptial concierge on <b>+94 11 750 9900</b> - 24/7.
        </div>
    </x-st-card>
</div>

{{-- ---------- Login history ---------- --}}
<x-st-card title="Login History" icon="list-checks" tone="wine"
           desc="The last sign-ins recorded against this joint dossier.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>When</th>
                    <th>Device</th>
                    <th>Location</th>
                    <th>Method</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['10 Dec, 10:14 AM', 'MacBook Pro • Safari',  'Colombo, LK', 'Passkey',  'Success', 'green'],
                    ['10 Dec, 7:58 AM',  'iPhone 15 • App',       'Colombo, LK', '2FA code', 'Success', 'green'],
                    ['09 Dec, 8:42 PM',  'iPhone 15 • App',       'Colombo, LK', 'Biometric','Success', 'green'],
                    ['08 Dec, 2:11 AM',  'Windows PC • Chrome',   'Kandy, LK',   'Password', 'Blocked', 'red'],
                    ['05 Dec, 6:30 PM',  'MacBook Pro • Safari',  'Colombo, LK', 'Passkey',  'Success', 'green'],
                    ['02 Dec, 9:05 AM',  'MacBook Pro • Safari',  'Colombo, LK', 'Password', 'Success', 'green'],
                ] as [$when, $device, $location, $method, $status, $tone])
                    <tr>
                        <td class="st-muted st-nowrap">{{ $when }}</td>
                        <td class="st-strong">{{ $device }}</td>
                        <td class="st-muted">{{ $location }}</td>
                        <td class="st-muted">{{ $method }}</td>
                        <td><x-st-chip :tone="$tone">{{ $status }}</x-st-chip></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-st-card>

{{-- ============ pop-up windows ============ --}}
<dialog id="signOutOthers" class="pp-dialog">
    <form data-demo="Every other device would be signed out (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Sign out all other devices?</h2>
                <p>Only this browser stays signed in to the dossier.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="monitor" :size="13" /> 2 other sessions will end: <b>Claire's iPhone 15</b> and the <b>Windows PC</b> in Kandy.
        </div>

        <p class="st-dialog-text">
            Anyone using those devices will need the master password and a two-step code to get back in.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Cancel</button>
            <button type="submit" class="pp-btn st-danger">Sign Out All Others</button>
        </div>
    </form>
</dialog>

<dialog id="signOutDevice" class="pp-dialog">
    <form data-demo="That device would be signed out (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Sign out this device?</h2>
                <p>The session ends immediately.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            <b data-confirm-name>This device</b> will be signed out of the couple dossier.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Signed In</button>
            <button type="submit" class="pp-btn st-danger">Sign Out</button>
        </div>
    </form>
</dialog>
