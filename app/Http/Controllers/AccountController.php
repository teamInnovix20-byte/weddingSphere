<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Settings\ProfileController;
use App\Models\AccountActivity;
use App\Models\User;
use App\Notifications\TestNotification;
use App\Services\AccountSettingsService;
use App\Services\TotpService;
use App\Support\NotificationPreferences;
use App\Support\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
    ) {}

    /**
     * Profile & Identity Overview page (delegated to ProfileController).
     */
    public function profile(Request $request): View
    {
        return app(ProfileController::class)->show($request);
    }

    /**
     * Settings pages: security | notifications | connected | billing | sessions
     * (the allowed names are checked in routes/settings.php).
     */
    public function settings(Request $request, string $section): View
    {
        $user = $this->user($request);
        $security = $this->settings->securitySettings($user);
        $currentSessionId = $request->hasSession() ? $request->session()->getId() : null;
        $sessions = $this->settings->activeSessionsFor($user, $currentSessionId);

        $twoFactorSetup = null;

        if ($section === 'security'
            && ! $security->hasTwoFactorEnabled()
            && is_string($security->two_factor_secret)
            && $security->two_factor_secret !== '') {
            $totp = app(TotpService::class);
            $twoFactorSetup = [
                'secret' => $security->two_factor_secret,
                'formatted_secret' => $totp->formatSecret($security->two_factor_secret),
                'uri' => $totp->provisioningUri($security->two_factor_secret, (string) $user->email),
            ];
        }
        $user = $request->user();
        $activityLogs = $user instanceof User
            ? $user->accountActivityLogs()->limit(15)->get()
            : collect();
        $lastSignIn = $user instanceof User
            ? $user->accountActivityLogs()->where('event', 'signed_in')->first()
            : null;

        return view('settings.index', [
            'section' => $section,
            'user' => $user,
            'wedding' => $this->settings->activeWeddingFor($user),
            'preferences' => NotificationPreferences::forUser($user),
            'security' => $security,
            'twoFactorSetup' => $twoFactorSetup,
            'activities' => $this->settings->recentActivitiesFor($user),
            'lastPasswordChange' => $this->settings->lastEventFor($user, AccountActivity::EVENT_PASSWORD_CHANGED),
            'lastSignIn' => $this->settings->lastEventFor($user, AccountActivity::EVENT_LOGIN_SUCCESS),
            'lastActivity' => $this->settings->lastActivityFor($user),
            'sessions' => $sessions,
            'signInHistory' => $this->settings->signInHistoryFor($user),
            'billingProfile' => $this->settings->billingProfile($user),
            'wedding' => $user instanceof User ? $user->weddings()->latest('wedding_date')->first() : null,
            'preferences' => $user instanceof User
                ? NotificationPreferences::forUser($user)
                : NotificationPreferences::defaults(),
            'security' => $user instanceof User
                ? SecuritySettings::forUser($user)
                : SecuritySettings::defaults(),
            'activityLogs' => $activityLogs,
            'lastSignIn' => $lastSignIn,
        ]);
    }

    /**
     * Save the notification channel matrix (topic x channel).
     */
    public function updateNotificationChannels(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $channels = $request->input('channels');

        NotificationPreferences::saveChannels($user, is_array($channels) ? $channels : []);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Notification preferences saved.');
    }

    /**
     * Save quiet-hours settings (Colombo time).
     */
    public function updateQuietHours(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate([
            'quiet_from' => ['required', 'date_format:H:i'],
            'quiet_to' => ['required', 'date_format:H:i', 'different:quiet_from'],
        ], [
            'quiet_to.different' => 'Quiet hours need different start and end times.',
        ]);

        NotificationPreferences::saveQuietHours(
            $user,
            $request->boolean('quiet_hours_enabled'),
            (string) $validated['quiet_from'],
            (string) $validated['quiet_to'],
        );

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Quiet hours saved.');
    }

    /**
     * Save the notification contact details.
     */
    public function updateNotificationContact(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $validated = $request->validate([
            'notify_email' => ['nullable', 'email', 'max:255'],
            'notify_phone' => ['nullable', 'string', 'max:30'],
            'notify_whatsapp' => ['nullable', 'string', 'max:30'],
            'notify_backup_email' => ['nullable', 'email', 'max:255'],
        ]);

        NotificationPreferences::saveContact($user, [
            'email' => $validated['notify_email'] ?? null,
            'phone' => $validated['notify_phone'] ?? null,
            'whatsapp' => $validated['notify_whatsapp'] ?? null,
            'backup_email' => $validated['notify_backup_email'] ?? null,
        ]);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Notification contact details saved.');
    }

    /**
     * Send the signed-in user a real in-app test alert.
     */
    public function sendTestNotification(Request $request): RedirectResponse
    {
        $user = $this->user($request);

        $user->notify(new TestNotification);

        return redirect()
            ->route('settings.show', 'notifications')
            ->with('status', 'Test alert sent to your notification bell.');
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
