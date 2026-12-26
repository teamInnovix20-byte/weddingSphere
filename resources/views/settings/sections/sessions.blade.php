{{-- ================================================================
     SESSION MANAGEMENT (database-backed sessions & preferences)
     ================================================================ --}}

@php
    $sessions = $sessions ?? [];
    $signInHistory = $signInHistory ?? collect();
    $security = $security ?? app(\App\Services\AccountSettingsService::class)->securitySettings(auth()->user());
    $otherCount = collect($sessions)->where('is_current', false)->count();
    $idleOptions = \App\Models\UserSecuritySetting::IDLE_TIMEOUT_OPTIONS;
@endphp

{{-- ---------- Signed-in devices ---------- --}}
<x-st-card title="Signed-in Devices" icon="monitor" tone="wine"
           desc="Active browser sessions stored in the database. Sign out any device you do not recognise.">
    <x-slot:aside>
        <x-st-chip tone="gray">{{ count($sessions) }} {{ count($sessions) === 1 ? 'session' : 'sessions' }}</x-st-chip>
    </x-slot:aside>

    <div class="st-list">
        @forelse ($sessions as $item)
            <div class="pp-panel st-row {{ $item['is_current'] ? 'st-current' : '' }}">
                <span class="st-tile {{ $item['is_current'] ? 'st-tile--green' : '' }}"><x-pf-icon :name="$item['icon']" :size="16" /></span>
                <div class="st-grow">
                    <div class="st-device-name">
                        <b>{{ $item['label'] }}</b>
                        @if ($item['is_current'])
                            <x-st-chip tone="green">This device</x-st-chip>
                        @endif
                    </div>
                    <p class="pp-note">
                        {{ $item['ip_address'] }} •
                        {{ $item['is_current'] ? 'Active now' : ($item['last_activity'] ? $item['last_activity']->diffForHumans() : 'Last active unknown') }}
                    </p>
                </div>

                @unless ($item['is_current'])
                    <button type="button" class="st-danger-btn"
                            data-open-dialog="signOutDevice"
                            data-confirm="{{ $item['label'] }}"
                            data-form-action="{{ route('settings.sessions.destroy', $item['id']) }}">Sign out</button>
                @endunless
            </div>
        @empty
            <div class="pp-panel">
                <p class="pp-note">No database-backed sessions were found for this account.</p>
            </div>
        @endforelse
    </div>

    <div class="st-actions st-actions--split">
        <p class="st-note">Sessions automatically expire after {{ $idleOptions[(int) $security->idle_timeout_minutes] ?? ($security->idle_timeout_minutes.' min') }} of inactivity.</p>
    </div>
</x-st-card>

<form method="POST" action="{{ route('settings.sessions.preferences') }}">
    @csrf
    @method('PATCH')
    <div class="st-cols-2">

        {{-- ---------- Session security ---------- --}}
        <x-st-card title="Session Security" icon="lock" tone="green"
                   desc="Set how long your account stays signed in when idle.">
            <div class="pp-form-grid">
                <div class="pp-full">
                    <label for="idle_timeout_minutes">Sign out after inactivity</label>
                    <div class="pp-field">
                        <x-pf-icon name="clock" :size="15" />
                        <select id="idle_timeout_minutes" name="idle_timeout_minutes">
                            @foreach ($idleOptions as $minutes => $label)
                                <option value="{{ $minutes }}" @selected((int) old('idle_timeout_minutes', $security->idle_timeout_minutes) === $minutes)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pp-full st-list">
                    <div class="pp-panel st-row">
                        <div class="st-grow">
                            <b class="st-strong">Ask for password for payments</b>
                            <p class="pp-note">Saved for when the payment gateway is enabled</p>
                        </div>
                        <x-st-toggle name="require_password_for_payments" value="1"
                                     label="Ask for password for payments"
                                     :checked="(bool) $security->require_password_for_payments" />
                    </div>
                </div>

                <div class="pp-full st-actions">
                    <button type="submit" class="pp-btn pp-btn--primary">Save Settings</button>
                </div>
            </div>
        </x-st-card>

        {{-- ---------- Login alerts ---------- --}}
        <x-st-card title="Login Alerts" icon="bell" tone="wine"
                   desc="Preferences are saved now. External email and WhatsApp delivery are not connected yet.">
            <div class="st-list">
                <div class="pp-panel st-row">
                    <span class="st-tile"><x-pf-icon name="mail" :size="16" /></span>
                    <div class="st-grow">
                        <b class="st-strong">Email alert</b>
                        <p class="pp-note">{{ $user->email ?? auth()->user()->email }} • delivery coming later</p>
                    </div>
                    <x-st-toggle name="login_alerts_email" value="1"
                                 label="Email login alerts"
                                 :checked="(bool) $security->login_alerts_email" />
                </div>

                <div class="pp-panel st-row">
                    <span class="st-tile"><x-pf-icon name="message" :size="16" /></span>
                    <div class="st-grow">
                        <b class="st-strong">WhatsApp alert</b>
                        <p class="pp-note">Delivery not connected yet</p>
                    </div>
                    <x-st-toggle name="login_alerts_whatsapp" value="1"
                                 label="WhatsApp login alerts"
                                 :checked="(bool) $security->login_alerts_whatsapp" />
                </div>

                <div class="pp-panel st-row">
                    <span class="st-tile"><x-pf-icon name="shield-check" :size="16" /></span>
                    <div class="st-grow">
                        <b class="st-strong">Failed sign-in warnings</b>
                        <p class="pp-note">Saved for future alert delivery</p>
                    </div>
                    <x-st-toggle name="login_alerts_failed" value="1"
                                 label="Failed sign-in warnings"
                                 :checked="(bool) $security->login_alerts_failed" />
                </div>
            </div>

            <div class="st-actions" style="margin-top: 12px;">
                <button type="submit" class="pp-btn">Save Alert Preferences</button>
            </div>
        </x-st-card>
    </div>
</form>

{{-- ---------- Sign-in history ---------- --}}
<x-st-card title="Sign-in History" icon="list-checks" tone="wine"
           desc="Recent sign-in and session events recorded for your account.">
    <div class="st-table-wrap">
        <table class="st-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Event</th>
                    <th>Device</th>
                    <th>IP Address</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($signInHistory as $entry)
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
                        <td class="st-muted">{{ $entry->device_label ?: 'Unknown device' }}</td>
                        <td class="st-muted">{{ $entry->ip_address ?: 'IP unavailable' }}</td>
                        <td><x-st-chip :tone="$tone">{{ ucfirst($entry->status) }}</x-st-chip></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="st-muted">No sign-in history recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-st-card>

{{-- ============ pop-up windows ============ --}}
<dialog id="signOutOthers" class="pp-dialog">
    <form method="POST" action="{{ route('settings.sessions.others.destroy') }}">
        @csrf
        @method('DELETE')
        <div class="pp-dialog-head">
            <div>
                <h2>Sign out all other devices?</h2>
                <p>Only this browser will stay signed in.</p>
            </div>
            <button type="button" class="pp-x" data-close-dialog aria-label="Close"><x-pf-icon name="x" :size="16" /></button>
        </div>

        <div class="st-dialog-box">
            <x-pf-icon name="monitor" :size="13" /> {{ $otherCount }} other {{ $otherCount === 1 ? 'session' : 'sessions' }} will be signed out.
        </div>

        <div class="pp-dialog-actions">
            <button type="button" class="pp-btn" data-close-dialog>Cancel</button>
            <button type="submit" class="pp-btn st-danger">Sign Out Other Devices</button>
        </div>
    </form>
</dialog>

<dialog id="signOutDevice" class="pp-dialog">
    <form method="POST" action="">
        @csrf
        @method('DELETE')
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
