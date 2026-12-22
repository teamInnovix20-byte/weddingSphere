<?php

namespace App\Http\Controllers\Concerns;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Shared JSON payload for the live notification bell polling endpoint.
 *
 * Each portal controller supplies its own route prefix so the refreshed
 * popover keeps the exact same action URLs, scoping and empty-state copy.
 */
trait BuildsNotificationBellResponse
{
    /**
     * @param  string  $routePrefix  e.g. workspace.notifications
     * @param  string  $indexRoute  e.g. workspace.notifications
     */
    protected function notificationBellResponse(
        Request $request,
        User $user,
        string $routePrefix,
        string $indexRoute,
        string $defaultEmptyTitle,
        string $defaultEmptyMessage,
        int $limit = 6,
    ): JsonResponse {
        $items = $user->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        $unread = max(0, $user->unreadNotifications()->count());

        $readRoute = $routePrefix.'.read';
        $readAllRoute = $routePrefix.'.read-all';
        $openRoute = $routePrefix.'.open';

        $html = view('components.ws.notification-popover', [
            'items' => $items,
            'unread' => $unread,
            'canRead' => Route::has($readRoute),
            'canReadAll' => Route::has($readAllRoute),
            'canOpen' => Route::has($openRoute),
            'readRoute' => $readRoute,
            'readAllRoute' => $readAllRoute,
            'openRoute' => $openRoute,
            'indexUrl' => Route::has($indexRoute) ? route($indexRoute) : null,
            'emptyTitle' => $this->notificationBellText($request->query('empty_title'), $defaultEmptyTitle),
            'emptyMessage' => $this->notificationBellText($request->query('empty_message'), $defaultEmptyMessage),
        ])->render();

        return response()
            ->json([
                'unread' => $unread,
                'count_label' => $unread > 99 ? '99+' : (string) $unread,
                'popover_html' => $html,
            ])
            ->header('Cache-Control', 'no-store');
    }

    private function notificationBellText(mixed $value, string $fallback): string
    {
        if (! is_string($value)) {
            return $fallback;
        }

        $value = trim($value);

        return $value === '' ? $fallback : Str::limit($value, 120, '');
    }
}
