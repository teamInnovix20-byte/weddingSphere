{{-- ================================================================
     SESSION MANAGEMENT
     ================================================================ --}}

{{-- ---------- Signed-in devices ---------- --}}
<x-st-card title="Signed-in Devices" icon="monitor" tone="wine"
           desc="If you see a device you do not know, sign it out and change your password.">
    <x-slot:aside>
        <x-st-chip tone="gray">3 of 5 devices</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @foreach ([
            ['laptop',     "Julian's MacBook Pro • Safari",          'Colombo • Active now',   true],
            ['smartphone', "Claire's iPhone 15 • App",               'Colombo • 2 hours ago',  false],
            ['laptop',     'Windows PC • Chrome',                    'Kandy • 3 days ago',     false],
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
        <p class="st-note">Devices sign out automatically after 30 days of no activity.</p>
    </div>
</x-st-card>

<div class="st-cols-2">

    {{-- ---------- Session security ---------- --}}
    <x-st-card title="Session Security" icon="lock" tone="green"
               desc="Set how long you stay signed in.">
        <form data-demo="Session settings saved (demo only - backend comes later)." class="pp-form-grid">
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
                        <b class="st-strong">Ask for password for payments</b>
                        <p class="pp-note">Even on this device</p>
                    </div>
                    <x-st-toggle label="Ask for password for payments" :checked="true" />
                </div>
            </div>

            <div class="pp-full st-actions">
                <button type="submit" class="pp-btn pp-btn--primary">Save Settings</button>
            </div>
        </form>
    </x-st-card>

    {{-- ---------- Login alerts ---------- --}}
    <x-st-card title="Login Alerts" icon="bell" tone="wine"
               desc="Get a message when a new device signs in.">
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
                    <b class="st-strong">Failed sign-in warnings</b>
                    <p class="pp-note">After 3 wrong passwords</p>
                </div>
                <x-st-toggle label="Failed sign-in warnings" :checked="true" />
            </div>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="headset" :size="13" /> Something wrong? Call support on <b>+94 11 750 9900</b> (24/7).
        </div>
    </x-st-card>
</div>

{{-- ---------- Sign-in history ---------- --}}
<x-st-card title="Sign-in History" icon="list-checks" tone="wine"
           desc="Recent sign-ins to your account.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Device</th>
                    <th>Location</th>
                    <th>Sign-in method</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ([
                    ['10 Dec, 10:14 AM', 'MacBook Pro • Safari',  'Colombo, LK', 'Saved device',  'Success', 'green'],
                    ['10 Dec, 7:58 AM',  'iPhone 15 • App',       'Colombo, LK', 'Security code', 'Success', 'green'],
                    ['09 Dec, 8:42 PM',  'iPhone 15 • App',       'Colombo, LK', 'Fingerprint',   'Success', 'green'],
                    ['08 Dec, 2:11 AM',  'Windows PC • Chrome',   'Kandy, LK',   'Password',      'Blocked', 'red'],
                    ['05 Dec, 6:30 PM',  'MacBook Pro • Safari',  'Colombo, LK', 'Saved device',  'Success', 'green'],
                    ['02 Dec, 9:05 AM',  'MacBook Pro • Safari',  'Colombo, LK', 'Password',      'Success', 'green'],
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
    <form data-demo="Every other device was signed out (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Sign out all other devices?</h2>
                <p>Only this browser will stay signed in.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="monitor" :size="13" /> 2 other devices will be signed out.
        </div>

        <p class="st-dialog-text">
            They will need your password and a two-step code to sign in again.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Cancel</button>
            <button type="submit" class="pp-btn st-danger">Sign Out Other Devices</button>
        </div>
    </form>
</dialog>

<dialog id="signOutDevice" class="pp-dialog">
    <form data-demo="That device was signed out (demo only).">
        <div class="pp-dialog-head">
            <div>
                <h2>Sign out this device?</h2>
                <p>It will be signed out right away.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <p class="st-dialog-text">
            <b data-confirm-name>This device</b> will be signed out of your account.
        </p>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Signed In</button>
            <button type="submit" class="pp-btn st-danger">Sign Out</button>
        </div>
    </form>
</dialog>
