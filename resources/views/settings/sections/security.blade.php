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
    @php
        $security = $security ?? \App\Support\SecuritySettings::defaults($user ?? null);
        $twoFactor = $security['two_factor'] ?? [];
        $twoFactorActive = in_array(true, $twoFactor, true);
        $codes = $security['recovery_codes'] ?? [];
        $unusedCodesCount = collect($codes)->where('used', false)->count();
        $passwordChangedLabel = ! empty($security['password_changed_at'])
            ? 'Changed '.\App\Support\SecuritySettings::formatColomboDate($security['password_changed_at'])
            : 'Initial account password';
        $lastSignInTime = isset($lastSignIn) && $lastSignIn?->occurred_at
            ? $lastSignIn->occurred_at->copy()->timezone(\App\Support\SecuritySettings::TIMEZONE)->format('d M Y, g:i A')
            : 'Current active session';
        $lastSignInDevice = isset($lastSignIn) && $lastSignIn?->device
            ? $lastSignIn->device
            : \App\Models\AccountActivityLog::describeDevice(request()->userAgent(), request()->ip());
    @endphp
    <x-st-card title="Your Security Status" desc="How your account is protected right now" icon="shield-check" tone="green">
        <div class="st-list">
            <div class="pp-panel">
                <p class="pp-label">Password</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $passwordChangedLabel }}</p>
                    <x-st-chip tone="green">Good</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Two-step verification</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ \App\Support\SecuritySettings::twoFactorSummary($twoFactor) }}</p>
                    <x-st-chip :tone="$twoFactorActive ? 'green' : 'gray'">{{ $twoFactorActive ? 'On' : 'Off' }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Recovery codes</p>
                <div class="st-row">
                    @if (count($codes) > 0)
                        <p class="pp-val st-grow">{{ $unusedCodesCount }} of {{ count($codes) }} unused</p>
                        <x-st-chip :tone="$unusedCodesCount <= 3 ? 'gold' : 'green'">{{ $unusedCodesCount <= 3 ? 'Replace soon' : 'Ready' }}</x-st-chip>
                    @else
                        <p class="pp-val st-grow">Not generated yet</p>
                        <x-st-chip tone="gold">Generate</x-st-chip>
                    @endif
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Last sign-in</p>
                <p class="pp-val">{{ $lastSignInTime }}</p>
                <p class="pp-note">{{ $lastSignInDevice }}</p>
            </div>
        </div>
    </x-st-card>
</div>

{{-- ---------- Two-step verification ---------- --}}
@php
    $userPhone = $user?->phone;
    $userEmail = $user?->email;
    $twoFactorRows = [
        [
            'key' => 'authenticator',
            'field' => 'two_factor_authenticator',
            'icon' => 'smartphone',
            'name' => 'Authenticator App',
            'note' => 'Time-based verification codes from an authenticator app',
            'on' => (bool) ($twoFactor['authenticator'] ?? false),
            'state' => ! empty($twoFactor['authenticator']) ? 'Primary' : 'Off',
        ],
        [
            'key' => 'sms',
            'field' => 'two_factor_sms',
            'icon' => 'message',
            'name' => 'Text Message Code',
            'note' => $userPhone ? 'Sent to '.$userPhone : 'Add a mobile number on Profile to enable SMS codes',
            'on' => (bool) ($twoFactor['sms'] ?? false),
            'state' => ! empty($twoFactor['sms']) ? 'Active' : 'Off',
        ],
        [
            'key' => 'email',
            'field' => 'two_factor_email',
            'icon' => 'mail',
            'name' => 'Email Code',
            'note' => $userEmail ? 'Sent to '.$userEmail : 'Sent to your primary account email',
            'on' => (bool) ($twoFactor['email'] ?? false),
            'state' => ! empty($twoFactor['email']) ? 'Active' : 'Off',
        ],
    ];
@endphp
<x-st-card title="Two-Step Verification" icon="shield-check" tone="green"
           desc="Choose which verification channels protect your sign-ins and sensitive updates.">
    <form method="POST" action="{{ route('settings.security.two-factor') }}">
        @csrf

        <div class="st-list">
            @foreach ($twoFactorRows as $row)
                <div class="pp-panel st-row">
                    <span class="st-tile"><x-pf-icon :name="$row['icon']" :size="16" /></span>
                    <div class="st-grow">
                        <b class="st-strong">{{ $row['name'] }}</b>
                        <p class="pp-note">{{ $row['note'] }}</p>
                    </div>
                    <x-st-chip :tone="$row['on'] ? 'green' : 'gray'">{{ $row['state'] }}</x-st-chip>
                    <x-st-toggle :name="$row['field']" :label="$row['name']" :checked="$row['on']" value="1" />
                </div>
            @endforeach
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="shield-check" :size="13" /> Keep at least one backup channel active so you never lose access to your {{ $user?->role === 'vendor' ? 'vendor portal' : 'account' }}.
        </div>

        <div class="st-actions">
            <button type="submit" class="pp-btn pp-btn--primary">
                <x-pf-icon name="check" :size="14" /> Save Two-Step Settings
            </button>
        </div>
    </form>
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
