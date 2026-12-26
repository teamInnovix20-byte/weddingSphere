{{-- ================================================================
     SECURITY & CREDENTIALS (core backend + local TOTP 2FA)
     ================================================================ --}}

@php
    $security = $security ?? null;
    $twoFactorSetup = $twoFactorSetup ?? null;
    $activities = $activities ?? collect();
    $twoFactorOn = $security ? $security->hasTwoFactorEnabled() : false;
    $unusedRecovery = $security ? $security->unusedRecoveryCodeCount() : 0;
    $freshRecoveryCodes = session('two_factor_recovery_codes');
@endphp

<div class="st-split">

    {{-- ---------- Change password ---------- --}}
    <x-st-card title="Change Password" icon="lock-keyhole" tone="wine"
               desc="Use at least 12 characters with letters, numbers and symbols. Changing your password signs out other active devices.">
        <form method="POST" action="{{ route('settings.security.password') }}" class="pp-form-grid">
            @csrf
            <div class="pp-full">
                <x-st-field id="pw_current" name="current_password" label="Current password" icon="lock" type="password"
                            placeholder="••••••••••••" autocomplete="current-password" reveal required />
            </div>

            <x-st-field id="pw_new" name="password" label="New password" icon="lock" type="password"
                        placeholder="••••••••••••" autocomplete="new-password" reveal required />

            <x-st-field id="pw_confirm" name="password_confirmation" label="Confirm new password" icon="lock" type="password"
                        placeholder="••••••••••••" autocomplete="new-password" reveal required />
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
    <x-st-card title="Your Security Status" desc="Live status for your account" icon="shield-check" tone="green">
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
                    <p class="pp-val st-grow">
                        @if ($lastPasswordChange?->created_at)
                            Changed {{ $lastPasswordChange->created_at->timezone('Asia/Colombo')->format('j M Y, g:i A') }}
                        @else
                            No password change recorded
                        @endif
                    </p>
                    <x-st-chip :tone="$lastPasswordChange ? 'green' : 'gray'">{{ $lastPasswordChange ? 'Updated' : 'Active' }}</x-st-chip>
                    <p class="pp-val st-grow">{{ $passwordChangedLabel }}</p>
                    <x-st-chip tone="green">Good</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Two-step verification</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $twoFactorOn ? 'Authenticator App enabled' : ($twoFactorSetup ? 'Setup awaiting confirmation' : 'Not enabled') }}</p>
                    <x-st-chip :tone="$twoFactorOn ? 'green' : ($twoFactorSetup ? 'gold' : 'gray')">{{ $twoFactorOn ? 'On' : ($twoFactorSetup ? 'Pending' : 'Off') }}</x-st-chip>
                    <p class="pp-val st-grow">{{ \App\Support\SecuritySettings::twoFactorSummary($twoFactor) }}</p>
                    <x-st-chip :tone="$twoFactorActive ? 'green' : 'gray'">{{ $twoFactorActive ? 'On' : 'Off' }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Recovery codes</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $twoFactorOn ? $unusedRecovery.' of 10 unused' : 'Unavailable until 2FA is enabled' }}</p>
                    <x-st-chip :tone="$twoFactorOn ? ($unusedRecovery > 3 ? 'green' : 'gold') : 'gray'">{{ $twoFactorOn ? ($unusedRecovery > 3 ? 'Ready' : 'Low') : 'Off' }}</x-st-chip>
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
                @if ($lastSignIn?->created_at)
                    <p class="pp-val">{{ $lastSignIn->created_at->timezone('Asia/Colombo')->format('j M Y, g:i A') }}</p>
                    <p class="pp-note">{{ $lastSignIn->device_label ?: 'Unknown device' }} • {{ $lastSignIn->ip_address ?: 'IP unavailable' }}</p>
                @else
                    <p class="pp-val">No sign-in recorded yet</p>
                    <p class="pp-note">Future sign-ins will appear here automatically</p>
                @endif
                <p class="pp-val">{{ $lastSignInTime }}</p>
                <p class="pp-note">{{ $lastSignInDevice }}</p>
            </div>
        </div>
    </x-st-card>
</div>

{{-- ---------- Fresh one-time recovery codes (shown once) ---------- --}}
@if (is_array($freshRecoveryCodes) && $freshRecoveryCodes !== [])
    <x-st-card title="Save Your Recovery Codes" icon="key" tone="wine"
               desc="Each code works once if you lose access to your authenticator app. Store them safely — they will not be shown again.">
        <x-slot:aside>
            <x-st-chip tone="gold">Shown once</x-st-chip>
        </x-slot:aside>

        <div class="st-codes">
            @foreach ($freshRecoveryCodes as $code)
                <code class="st-code">{{ $code }}</code>
            @endforeach
        </div>
    </x-st-card>
@endif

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
           desc="Require a 6-digit code from an authenticator app when you sign in.">
    <div class="st-list">
        {{-- Authenticator App (local TOTP) --}}
        <div class="pp-panel st-row">
            <span class="st-tile {{ $twoFactorOn ? 'st-tile--green' : '' }}"><x-pf-icon name="smartphone" :size="16" /></span>
            <div class="st-grow">
                <b class="st-strong">Authenticator App (TOTP)</b>
                <p class="pp-note">
                    @if ($twoFactorOn)
                        Active since {{ $security->two_factor_confirmed_at->timezone('Asia/Colombo')->format('j M Y, g:i A') }} • {{ $unusedRecovery }} recovery {{ $unusedRecovery === 1 ? 'code' : 'codes' }} left
                    @elseif ($twoFactorSetup)
                        Enter the setup key below into your authenticator app and confirm with a 6-digit code.
                    @else
                        Works offline with Google Authenticator, Authy, 1Password, or Apple Passwords.
                    @endif
                </p>
            </div>
            <x-st-chip :tone="$twoFactorOn ? 'green' : ($twoFactorSetup ? 'gold' : 'gray')">{{ $twoFactorOn ? 'On' : ($twoFactorSetup ? 'Pending' : 'Off') }}</x-st-chip>

            @if ($twoFactorOn)
                <button type="button" class="st-danger-btn" data-open-dialog="disableTwoFactor">Disable</button>
            @elseif (! $twoFactorSetup)
                <form method="POST" action="{{ route('settings.security.two-factor.setup') }}">
                    @csrf
                    <button type="submit" class="pp-btn pp-btn--primary">Enable</button>
                </form>
            @endif
        </div>

        {{-- Pending setup key + confirmation form --}}
        @if ($twoFactorSetup && ! $twoFactorOn)
            <div class="pp-panel" style="display: grid; gap: 12px;">
                <div>
                    <p class="pp-label">Manual Setup Key</p>
                    <code class="st-code" style="display: inline-block; margin-top: 6px; font-size: 15px; letter-spacing: 0.08em;">{{ $twoFactorSetup['formatted_secret'] }}</code>
                    <p class="pp-note" style="margin-top: 6px;">
                        Add this key in your authenticator app (Time-based, 6 digits, 30 seconds).
                        You can also open the standard <code>otpauth://</code> URI directly on a device with an authenticator app.
                    </p>
                    <p class="pp-note" style="margin-top: 4px; word-break: break-all;">
                        <a href="{{ $twoFactorSetup['uri'] }}" class="st-link-btn">{{ $twoFactorSetup['uri'] }}</a>
                    </p>
                    <p class="pp-note" style="margin-top: 4px;">
                        QR image rendering is unavailable in this environment (no QR/image extension installed); use the manual key above.
                    </p>
                </div>

                <form method="POST" action="{{ route('settings.security.two-factor.confirm') }}" class="pp-form-grid">
                    @csrf
                    <div class="pp-full">
                        <x-st-field id="two_factor_code" name="code" label="6-digit verification code" icon="key"
                                    placeholder="123456" autocomplete="one-time-code" inputmode="numeric" required />
                    </div>
                    <div class="pp-full st-actions">
                        <button type="submit" class="pp-btn pp-btn--primary">Confirm &amp; Enable 2FA</button>
                    </div>
                </form>

                <form method="POST" action="{{ route('settings.security.two-factor.cancel') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="st-link-btn">Cancel setup</button>
                </form>
            </div>
        @endif

        {{-- External delivery methods stay disabled --}}
        @foreach ([
            ['message', 'Text Message Code', 'SMS delivery service is not available yet'],
            ['mail',    'Email Code',        'Email delivery service is not available yet'],
        ] as [$icon, $name, $note])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip tone="gray">Not available yet</x-st-chip>
                <x-st-toggle :label="$name" :checked="false" disabled />
            </div>
        @endforeach
    </div>

    @if ($twoFactorOn)
        <div class="st-actions st-actions--split" style="margin-top: 14px;">
            <p class="st-note">{{ $unusedRecovery }} of 10 recovery codes unused.</p>
            <button type="button" class="st-link-btn" data-open-dialog="regenerateCodes">
                <x-pf-icon name="swap" :size="13" /> Regenerate Recovery Codes
            </button>
        </div>
    @else
        <div class="st-dialog-box">
            <x-pf-icon name="gavel" :size="13" /> Enable the Authenticator App above to protect your account with a second verification step at sign-in.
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
           desc="Use these single-use codes if you cannot access your primary verification channel.">
    @if (count($codes) > 0)
        <x-slot:aside>
            <a href="{{ route('settings.security.recovery-codes.download') }}" class="pp-btn">
                <x-pf-icon name="download" :size="14" /> Download
            </a>
        </x-slot:aside>

        <div class="st-codes">
            @foreach ($codes as $entry)
                <code class="st-code" @if (! empty($entry['used'])) style="opacity: .45; text-decoration: line-through;" @endif>{{ $entry['code'] }}</code>
            @endforeach
        </div>

        <div class="st-actions st-actions--split">
            <p class="st-note">
                {{ $unusedCodesCount }} unused {{ \Illuminate\Support\Str::plural('code', $unusedCodesCount) }} • updated {{ \App\Support\SecuritySettings::formatColomboDate($security['recovery_codes_generated_at'] ?? null, 'recently') }}
            </p>
            <button type="button" class="st-link-btn" data-open-dialog="regenerateCodes">
                <x-pf-icon name="swap" :size="13" /> Create New Codes
            </button>
        </div>
    @else
        <div class="pp-panel" style="margin-top: 14px;">
            <p class="pp-val">No recovery codes generated yet</p>
            <p class="pp-note" style="margin-top: 4px;">Generate 10 one-time backup codes so you can recover access if you lose your phone or authenticator app.</p>
        </div>

        <div class="st-actions">
            <form method="POST" action="{{ route('settings.security.recovery-codes.regenerate') }}">
                @csrf
                <button type="submit" class="pp-btn pp-btn--primary">
                    <x-pf-icon name="key" :size="14" /> Generate 10 Recovery Codes
                </button>
            </form>
        </div>
    @endif
</x-st-card>

{{-- ---------- Recent account activity ---------- --}}
<x-st-card title="Recent Account Activity" icon="clock" tone="wine"
           desc="Recorded sign-ins, password changes, 2FA updates and settings changes.">
           desc="Recent sign-ins and security changes on your account.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity</th>
                    <th>Device &amp; IP</th>
                    <th>Device &amp; Session</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activities as $entry)
                    @php
                        $tone = match ($entry->status) {
                            \App\Models\AccountActivity::STATUS_SUCCESS => 'green',
                            \App\Models\AccountActivity::STATUS_BLOCKED => 'red',
                            \App\Models\AccountActivity::STATUS_FAILED => 'red',
                            default => 'gray',
                        };
                    @endphp
                    <tr>
                        <td class="st-muted st-nowrap">{{ $entry->created_at?->timezone('Asia/Colombo')->format('j M, g:i A') ?? '—' }}</td>
                        <td class="st-strong">{{ $entry->eventLabel() }}</td>
                        <td class="st-muted">{{ $entry->device_label ?: 'Unknown device' }} • {{ $entry->ip_address ?: 'IP unavailable' }}</td>
                        <td><x-st-chip :tone="$tone">{{ ucfirst($entry->status) }}</x-st-chip></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="st-muted">No account activity has been recorded yet.</td>
                @forelse ($activityLogs ?? collect() as $log)
                    <tr>
                        <td class="st-muted st-nowrap">
                            {{ $log->occurred_at?->copy()->timezone(\App\Support\SecuritySettings::TIMEZONE)->format('d M, g:i A') ?? 'Recently' }}
                        </td>
                        <td class="st-strong">{{ $log->title }}</td>
                        <td class="st-muted">{{ $log->device }}</td>
                        <td><x-st-chip :tone="$log->tone">{{ $log->status }}</x-st-chip></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="st-muted">
                            No recent security events recorded yet. Sign-ins, password updates, and 2FA changes will appear here.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-st-card>

{{-- ============ pop-up dialogs ============ --}}
@if ($twoFactorOn)
<dialog id="regenerateCodes" class="pp-dialog">
    <form method="POST" action="{{ route('settings.security.recovery-codes.regenerate') }}">
        @csrf
        <div class="pp-dialog-head">
            <div>
                <h2>Create new recovery codes?</h2>
                <p>All previous recovery codes will stop working right away.</p>
                <p>All previous recovery codes will stop working immediately.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="pp-form-grid">
            <div class="pp-full">
                <x-st-field id="regen_current_password" name="current_password" label="Current password" icon="lock"
                            type="password" autocomplete="current-password" reveal required />
            </div>
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Keep Old Codes</button>
            <button type="submit" class="pp-btn pp-btn--primary">Create New Codes</button>
        </div>
    </form>
</dialog>

<dialog id="disableTwoFactor" class="pp-dialog">
    <form method="POST" action="{{ route('settings.security.two-factor.destroy') }}">
        @csrf
        @method('DELETE')
        <div class="pp-dialog-head">
            <div>
                <h2>Disable two-step verification?</h2>
                <p>Your account will only require your password to sign in.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="pp-form-grid">
            <div class="pp-full">
                <x-st-field id="disable_current_password" name="current_password" label="Current password" icon="lock"
                            type="password" autocomplete="current-password" reveal required />
            </div>
            <div class="pp-full">
                <x-st-field id="disable_totp_code" name="code" label="Authenticator code (optional)" icon="key"
                            placeholder="123456" autocomplete="one-time-code" inputmode="numeric" />
            </div>
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Cancel</button>
            <button type="submit" class="pp-btn st-danger">Disable 2FA</button>
        </div>
    </form>
</dialog>
@endif
