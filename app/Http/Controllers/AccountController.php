<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\TestNotification;
use App\Support\NotificationPreferences;
use App\Support\SecuritySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Profile & Identity Overview page.
     * Frontend only for now - every value on the page is sample data written in the Blade file.
     */
    public function profile(): View
    {
        return view('profile.show');
    }

    /**
     * Settings pages: security | notifications | connected | billing | sessions
     * (the allowed names are checked in routes/web.php).
     */
    public function settings(Request $request, string $section): View
    {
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
