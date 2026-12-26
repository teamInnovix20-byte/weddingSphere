<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSessionPreferencesRequest;
use App\Models\AccountActivity;
use App\Models\User;
use App\Services\AccountActivityLogger;
use App\Services\AccountSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SessionController extends Controller
{
    public function __construct(
        private readonly AccountSettingsService $settings,
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Save idle timeout, payment re-authentication and login-alert preferences.
     */
    public function updatePreferences(UpdateSessionPreferencesRequest $request): RedirectResponse
    {
        $user = $this->user($request);
        $settings = $this->settings->securitySettings($user);
        $validated = $request->validated();

        $settings->idle_timeout_minutes = (int) $validated['idle_timeout_minutes'];
        $settings->require_password_for_payments = $request->boolean('require_password_for_payments');
        $settings->login_alerts_email = $request->boolean('login_alerts_email');
        $settings->login_alerts_whatsapp = $request->boolean('login_alerts_whatsapp');
        $settings->login_alerts_failed = $request->boolean('login_alerts_failed');
        $settings->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_SESSION_PREFERENCES_UPDATED,
            ['idle_timeout_minutes' => $settings->idle_timeout_minutes],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'sessions')
            ->with('status', 'Session settings saved.');
    }

    /**
     * Revoke a single database-backed session belonging to the signed-in user.
     */
    public function destroy(Request $request, string $sessionId): RedirectResponse
    {
        $user = $this->user($request);
        $currentSessionId = $request->session()->getId();

        if (hash_equals($currentSessionId, $sessionId)) {
            return redirect()
                ->route('settings.show', 'sessions')
                ->withErrors(['session' => 'Use Sign Out to end your current session.']);
        }

        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return redirect()
                ->route('settings.show', 'sessions')
                ->withErrors(['session' => 'Session storage is not available right now.']);
        }

        $deleted = DB::table($table)
            ->where('id', $sessionId)
            ->where('user_id', $user->getKey())
            ->delete();

        if ($deleted === 0) {
            return redirect()
                ->route('settings.show', 'sessions')
                ->withErrors(['session' => 'That session is no longer active.']);
        }

        $this->activity->log(
            $user,
            AccountActivity::EVENT_SESSION_REVOKED,
            ['session_id_hash' => substr(hash('sha256', $sessionId), 0, 12)],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'sessions')
            ->with('status', 'Device signed out.');
    }

    /**
     * Revoke every other database-backed session and rotate remember_token.
     */
    public function destroyOthers(Request $request): RedirectResponse
    {
        $user = $this->user($request);
        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return redirect()
                ->route('settings.show', 'sessions')
                ->withErrors(['session' => 'Session storage is not available right now.']);
        }

        $deleted = DB::table($table)
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $user->setRememberToken(Str::random(60));
        $user->save();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_SESSIONS_REVOKED,
            ['revoked_count' => $deleted],
            request: $request,
        );

        $message = $deleted === 1
            ? '1 other device signed out.'
            : ($deleted > 1 ? $deleted.' other devices signed out.' : 'No other active devices found.');

        return redirect()
            ->route('settings.show', 'sessions')
            ->with('status', $message);
    }

    /**
     * Stream the signed-in user's sign-in history as CSV.
     */
    public function exportHistory(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $entries = $user->accountActivities()
            ->whereIn('event', AccountSettingsService::SIGN_IN_EVENTS)
            ->latest('created_at')
            ->latest('id')
            ->limit(500)
            ->get();

        $filename = 'weddingsphere-signin-history-'.$user->id.'.csv';

        return response()->streamDownload(function () use ($entries): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Date (Asia/Colombo)', 'Event', 'Label', 'Status', 'Device', 'IP Address']);

            foreach ($entries as $entry) {
                fputcsv($out, [
                    $entry->created_at?->timezone('Asia/Colombo')->format('Y-m-d H:i:s') ?? '',
                    $entry->event,
                    $entry->eventLabel(),
                    $entry->status,
                    $entry->device_label ?? '',
                    $entry->ip_address ?? '',
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Download the signed-in user's sign-in history as JSON.
     */
    public function downloadHistory(Request $request): StreamedResponse
    {
        $user = $this->user($request);

        $entries = $user->accountActivities()
            ->whereIn('event', AccountSettingsService::SIGN_IN_EVENTS)
            ->latest('created_at')
            ->latest('id')
            ->limit(500)
            ->get()
            ->map(fn (AccountActivity $entry): array => [
                'id' => $entry->id,
                'event' => $entry->event,
                'label' => $entry->eventLabel(),
                'status' => $entry->status,
                'ip_address' => $entry->ip_address,
                'device_label' => $entry->device_label,
                'meta' => $entry->meta ?? [],
                'created_at' => $entry->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'account_id' => $user->id,
            'count' => count($entries),
            'sign_in_history' => $entries,
        ];

        $filename = 'weddingsphere-signin-history-'.$user->id.'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
