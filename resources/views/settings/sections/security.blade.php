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
            @method('PATCH')
            <div class="pp-full">
                <x-st-field id="pw_current" name="current_password" label="Current password" icon="lock" type="password"
                            placeholder="••••••••••••" autocomplete="current-password" reveal required />
                @error('current_password')
                    <p class="st-note" style="color: #b3262f;">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-st-field id="pw_new" name="password" label="New password" icon="lock" type="password"
                            placeholder="••••••••••••" autocomplete="new-password" reveal required />
                @error('password')
                    <p class="st-note" style="color: #b3262f;">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-st-field id="pw_confirm" name="password_confirmation" label="Confirm new password" icon="lock" type="password"
                            placeholder="••••••••••••" autocomplete="new-password" reveal required />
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
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Two-step verification</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $twoFactorOn ? 'Authenticator App enabled' : ($twoFactorSetup ? 'Setup awaiting confirmation' : 'Not enabled') }}</p>
                    <x-st-chip :tone="$twoFactorOn ? 'green' : ($twoFactorSetup ? 'gold' : 'gray')">{{ $twoFactorOn ? 'On' : ($twoFactorSetup ? 'Pending' : 'Off') }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Recovery codes</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $twoFactorOn ? $unusedRecovery.' of 10 unused' : 'Unavailable until 2FA is enabled' }}</p>
                    <x-st-chip :tone="$twoFactorOn ? ($unusedRecovery > 3 ? 'green' : 'gold') : 'gray'">{{ $twoFactorOn ? ($unusedRecovery > 3 ? 'Ready' : 'Low') : 'Off' }}</x-st-chip>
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
        </div>
    @endif
</x-st-card>

{{-- ---------- Recent account activity ---------- --}}
<x-st-card title="Recent Account Activity" icon="clock" tone="wine"
           desc="Recorded sign-ins, password changes, 2FA updates and settings changes.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Activity</th>
                    <th>Device &amp; IP</th>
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
