{{-- ================================================================
     SECURITY & CREDENTIALS (core backend)
     ================================================================ --}}

@php
    $security = $security ?? null;
    $activities = $activities ?? collect();
    $twoFactorOn = $security ? $security->hasTwoFactorEnabled() : false;
    $unusedRecovery = $security ? $security->unusedRecoveryCodeCount() : 0;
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

            <div class="pp-full">
                <div class="st-strength" data-strength>
                    <div class="st-strength-bars" data-strength-bars aria-hidden="true"><i></i><i></i><i></i><i></i></div>
                    <p data-strength-text>Strength: waiting for input</p>
                </div>
            </div>

            <div class="pp-full st-actions">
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
                    <p class="pp-val st-grow">{{ $twoFactorOn ? 'Enabled' : 'Not enabled yet' }}</p>
                    <x-st-chip :tone="$twoFactorOn ? 'green' : 'gray'">{{ $twoFactorOn ? 'On' : 'Coming later' }}</x-st-chip>
                </div>
            </div>

            <div class="pp-panel">
                <p class="pp-label">Recovery codes</p>
                <div class="st-row">
                    <p class="pp-val st-grow">{{ $twoFactorOn ? $unusedRecovery.' unused' : 'Unavailable until 2FA is enabled' }}</p>
                    <x-st-chip tone="gray">{{ $twoFactorOn ? 'Ready' : 'Off' }}</x-st-chip>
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

{{-- ---------- Two-step verification (deferred) ---------- --}}
<x-st-card title="Two-Step Verification" icon="shield-check" tone="green"
           desc="External SMS/email codes and authenticator setup are deferred for a future phase.">
    <div class="st-list">
        @foreach ([
            ['smartphone', 'Authenticator App', 'TOTP authenticator enrollment is coming later'],
            ['message',    'Text Message Code', 'SMS delivery service is not connected yet'],
            ['mail',       'Email Code',        'Email delivery service is not connected yet'],
        ] as [$icon, $name, $note])
            <div class="pp-panel st-row">
                <span class="st-tile"><x-pf-icon :name="$icon" :size="16" /></span>
                <div class="st-grow">
                    <b class="st-strong">{{ $name }}</b>
                    <p class="pp-note">{{ $note }}</p>
                </div>
                <x-st-chip tone="gray">Coming later</x-st-chip>
                <x-st-toggle :label="$name" :checked="false" disabled />
            </div>
        @endforeach
    </div>

    <div class="st-dialog-box">
        <x-pf-icon name="gavel" :size="13" /> Two-step verification is not active yet. Keep a strong, unique password and review your active sessions regularly.
    </div>
</x-st-card>

{{-- ---------- Recent account activity ---------- --}}
<x-st-card title="Recent Account Activity" icon="clock" tone="wine"
           desc="Recorded sign-ins, password changes and settings updates.">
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
