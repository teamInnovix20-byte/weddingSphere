<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePasswordRequest;
use App\Models\AccountActivity;
use App\Models\User;
use App\Services\AccountActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityController extends Controller
{
    public function __construct(
        private readonly AccountActivityLogger $activity,
    ) {}

    /**
     * Change the signed-in user's password, rotate remember token and log out other sessions.
     */
    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $this->user($request);

        $user->password = Hash::make((string) $request->validated('password'));
        $user->setRememberToken(Str::random(60));
        $user->save();

        $revokedOthers = $this->revokeOtherDatabaseSessions($user, $request);

        $request->session()->regenerate();

        $this->activity->log(
            $user,
            AccountActivity::EVENT_PASSWORD_CHANGED,
            ['revoked_other_sessions' => $revokedOthers],
            request: $request,
        );

        return redirect()
            ->route('settings.show', 'security')
            ->with('status', 'Password updated.');
    }

    /**
     * Stream the signed-in user's real account activity log as CSV.
     */
    public function exportActivityLog(Request $request): StreamedResponse
    {
        $user = $this->user($request);
        $entries = $user->accountActivities()
            ->latest('created_at')
            ->latest('id')
            ->limit(500)
            ->get();

        $filename = 'weddingsphere-activity-log-'.$user->id.'.csv';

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
     * Download the signed-in user's real account activity log as JSON.
     */
    public function downloadActivityLog(Request $request): StreamedResponse
    {
        $user = $this->user($request);

        $entries = $user->accountActivities()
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
            'activities' => $entries,
        ];

        $filename = 'weddingsphere-activity-log-'.$user->id.'.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }, $filename, ['Content-Type' => 'application/json']);
    }

    private function revokeOtherDatabaseSessions(User $user, Request $request): int
    {
        $table = (string) config('session.table', 'sessions');

        if (! Schema::hasTable($table)) {
            return 0;
        }

        return DB::table($table)
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();
    }

    private function user(Request $request): User
    {
        $user = $request->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
