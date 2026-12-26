@extends('layouts.profile')

{{--
    Settings shell - one page frame shared by every Settings section.
    URL: /setting/{security|notifications|connected|billing|sessions}
--}}

@php
    $preferences = $preferences ?? \App\Support\NotificationPreferences::defaults();
    $quietOn = (bool) $preferences['quiet_hours']['enabled'];
    $appOn = collect($preferences['channels'])->contains(fn ($channelStates) => (bool) ($channelStates['app'] ?? false));
    $whatsappOn = collect($preferences['channels'])->contains(fn ($channelStates) => (bool) ($channelStates['whatsapp'] ?? false));
    $sessionCount = isset($sessions) ? count($sessions) : 0;
    $twoFactorOn = isset($security) && $security->hasTwoFactorEnabled();
    $idleMinutes = isset($security) ? (int) $security->idle_timeout_minutes : \App\Models\UserSecuritySetting::DEFAULT_IDLE_TIMEOUT_MINUTES;
    $idleLabel = \App\Models\UserSecuritySetting::IDLE_TIMEOUT_OPTIONS[$idleMinutes] ?? ($idleMinutes.' min');
    $hasVat = isset($billingProfile) && $billingProfile->hasVatNumber();
    $otherSessionCount = isset($sessions) ? collect($sessions)->where('is_current', false)->count() : 0;

    $sections = [
        'security' => [
            'label' => 'Security & Credentials',
            'title' => 'Security & Credentials',
            'lead'  => 'Manage your password and review recent account activity.',
            'chips' => [
                ['label' => $twoFactorOn ? 'Two-step on' : 'Two-step coming later', 'tone' => $twoFactorOn ? 'green' : 'gray', 'icon' => 'shield-check'],
                ['label' => $sessionCount.' '.($sessionCount === 1 ? 'active session' : 'active sessions'), 'tone' => 'gray', 'icon' => 'monitor'],
            ],
            'actions' => [
                ['label' => 'Download Activity Log', 'icon' => 'download', 'href' => route('settings.security.activity.download')],
            ],
        ],
        'notifications' => [
            'label' => 'Notification Preferences',
            'title' => 'Notification Preferences',
            'lead'  => 'Choose how you want to be notified about your wedding updates.',
            'chips' => [
                ['label' => $quietOn ? 'Quiet Hours On' : 'Quiet Hours Off', 'tone' => $quietOn ? 'gray' : 'green', 'icon' => 'clock'],
                ['label' => $appOn ? 'In-app alerts on' : 'In-app alerts off', 'tone' => $appOn ? 'green' : 'gray', 'icon' => 'bell'],
                ['label' => $whatsappOn ? 'WhatsApp saved' : 'WhatsApp off', 'tone' => 'gray', 'icon' => 'message'],
                ['label' => 'Colombo time', 'tone' => 'gold', 'icon' => 'sparkles'],
            ],
            'actions' => [
                ['label' => 'Send Test In-App Alert', 'icon' => 'bell', 'primary' => true, 'action' => route('settings.notifications.test')],
            ],
        ],
        'connected' => [
            'label' => 'Connected Accounts',
            'title' => 'Connected Accounts',
            'lead'  => 'External app integrations and calendar sync will be available in a future update.',
            'chips' => [
                ['label' => '0 apps connected', 'tone' => 'gray', 'icon' => 'link'],
                ['label' => 'Integrations deferred', 'tone' => 'gold', 'icon' => 'clock'],
            ],
            'actions' => [],
        ],
        'billing' => [
            'label' => 'Escrow Billing & VAT',
            'title' => 'Escrow Billing & VAT',
            'lead'  => 'Save your billing and VAT details for invoices. Online payments are not connected yet.',
            'chips' => [
                ['label' => $hasVat ? 'VAT Saved (unverified)' : 'No VAT saved', 'tone' => $hasVat ? 'gold' : 'gray', 'icon' => 'landmark'],
                ['label' => 'Gateway not connected', 'tone' => 'gray', 'icon' => 'credit-card'],
            ],
            'actions' => [
                ['label' => 'Download Billing Summary', 'icon' => 'download', 'href' => route('settings.billing.download')],
            ],
        ],
        'sessions' => [
            'label' => 'Session Management',
            'title' => 'Session Management',
            'lead'  => 'See where you are signed in and manage your active sessions.',
            'chips' => [
                ['label' => $sessionCount.' '.($sessionCount === 1 ? 'signed-in device' : 'signed-in devices'), 'tone' => 'gray', 'icon' => 'monitor'],
                ['label' => 'Locks after '.$idleLabel, 'tone' => 'green', 'icon' => 'lock'],
            ],
            'actions' => array_values(array_filter([
                ['label' => 'Download Sign-in History', 'icon' => 'download', 'href' => route('settings.sessions.history.download')],
                $otherSessionCount > 0
                    ? ['label' => 'Sign Out Other Devices', 'icon' => 'log-out', 'primary' => true, 'dialog' => 'signOutOthers']
                    : null,
            ])),
        ],
    ];

    $meta = $sections[$section];
    $lastActivityLabel = isset($lastActivity) && $lastActivity?->created_at
        ? $lastActivity->created_at->timezone('Asia/Colombo')->format('M j, g:i A')
        : 'No activity recorded yet';
@endphp

@section('title', $meta['title'].' - WeddingSphere')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/settings-pages.css') }}">
@endpush

@section('account')

{{-- ============ Breadcrumb + status chips ============ --}}
<div class="pp-crumbs">
    <span>Settings</span><span>/</span><span class="pp-here">{{ $meta['label'] }}</span>
    <i class="pp-sep"></i>
    @foreach ($meta['chips'] as $chip)
        <span class="pp-chip pp-chip--{{ $chip['tone'] }}"><x-pf-icon :name="$chip['icon']" :size="10" /> {{ $chip['label'] }}</span>
    @endforeach
</div>

{{-- ============ Title + action buttons ============ --}}
<div class="pp-head">
    <div>
        <h1 class="pp-title">{{ $meta['title'] }}</h1>
        <p class="pp-lead">{{ $meta['lead'] }}</p>
    </div>

    <div class="pp-actions">
        @foreach ($meta['actions'] as $action)
            @if (! empty($action['action']))
                <form method="POST" action="{{ $action['action'] }}">
                    @csrf
                    <button type="submit" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}">
                        <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                    </button>
                </form>
            @elseif (! empty($action['dialog']))
                <button type="button" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}"
                        data-open-dialog="{{ $action['dialog'] }}">
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </button>
            @elseif (! empty($action['href']))
                <a href="{{ $action['href'] }}" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}">
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </a>
            @else
                <button type="button" class="pp-btn {{ ! empty($action['primary']) ? 'pp-btn--primary' : '' }}"
                        @isset($action['toast']) data-toast="{{ $action['toast'] }}" @endisset>
                    <x-pf-icon :name="$action['icon']" :size="14" /> {{ $action['label'] }}
                </button>
            @endif
        @endforeach
    </div>
</div>

@if (session('status'))
    <div class="pp-chip pp-chip--green" role="status" style="margin-top: 12px;">
        <x-pf-icon name="circle-check" :size="11" /> {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="pp-chip pp-chip--red" role="alert" style="margin-top: 12px;">
        <x-pf-icon name="circle-alert" :size="11" /> {{ $errors->first() }}
    </div>
@endif

{{-- ============ Section body ============ --}}
<div class="st-stack">
    @include('settings.sections.'.$section)
</div>

{{-- ============ Bottom info line ============ --}}
<div class="pp-bottom">
    <span><x-pf-icon name="circle-check" :size="13" /> Settings for account <strong>#{{ $user->id ?? auth()->id() }}</strong></span>
    <span>
        <span>Last activity: {{ $lastActivityLabel }}</span>
        <a href="{{ route('settings.show', 'security') }}">View activity log</a>
    </span>
</div>

@endsection

@push('scripts')
<script>
    (function () {
        // 1. show / hide password fields
        document.querySelectorAll('[data-reveal]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.dataset.reveal);
                if (!input) return;
                var hidden = input.type === 'password';
                input.type = hidden ? 'text' : 'password';
                btn.classList.toggle('is-on', hidden);
                btn.setAttribute('aria-label', hidden ? 'Hide password' : 'Show password');
            });
        });

        // 2. password strength meter (security page)
        var strength = document.querySelector('[data-strength]');
        var pwNew = document.getElementById('pw_new');
        if (strength && pwNew) {
            var bars = strength.querySelector('[data-strength-bars]');
            var barsList = strength.querySelectorAll('i');
            var text = strength.querySelector('[data-strength-text]');
            var labels = ['Waiting for input', 'Too short', 'Fair', 'Strong', 'Excellent'];

            pwNew.addEventListener('input', function () {
                var value = pwNew.value;
                var score = 0;
                if (value.length >= 8) score++;
                if (value.length >= 12) score++;
                if (/[0-9]/.test(value) && /[a-zA-Z]/.test(value)) score++;
                if (/[^a-zA-Z0-9]/.test(value)) score++;
                if (!value.length) score = 0;

                barsList.forEach(function (bar, index) {
                    bar.classList.toggle('is-on', index < score);
                });
                bars.dataset.score = String(score);
                text.textContent = 'Strength: ' + labels[score];
            });
        }

        // 3. dialogs (open / close + optional dynamic form action)
        document.querySelectorAll('[data-open-dialog]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dialog = document.getElementById(btn.dataset.openDialog);
                if (!dialog) return;

                if (btn.dataset.confirm) {
                    dialog.querySelectorAll('[data-confirm-name]').forEach(function (el) {
                        el.textContent = btn.dataset.confirm;
                    });
                }

                if (btn.dataset.formAction) {
                    var form = dialog.querySelector('form');
                    if (form) form.action = btn.dataset.formAction;
                }

                dialog.showModal();
            });
        });

        document.querySelectorAll('dialog.pp-dialog').forEach(function (dialog) {
            dialog.querySelectorAll('[data-close-dialog]').forEach(function (btn) {
                btn.addEventListener('click', function () { dialog.close(); });
            });
            dialog.addEventListener('click', function (e) {
                if (e.target === dialog) dialog.close();
            });
        });
    })();
</script>
@endpush
