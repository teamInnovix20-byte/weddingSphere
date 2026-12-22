<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsNotificationBellResponse;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

/**
 * The signed-in couple's in-app notification center.
 *
 * Every query is scoped to $request->user()->notifications(), so another
 * account's notification ID returns 404.
 */
class NotificationController extends Controller
{
    use BuildsNotificationBellResponse;

    public const CATEGORY_LABELS = [
        'all' => 'All',
        'guests' => 'RSVP Replies',
        'bookings' => 'Bookings',
        'messages' => 'Messages',
        'system' => 'System',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();

        $category = (string) $request->query('category', 'all');
        if (! array_key_exists($category, self::CATEGORY_LABELS)) {
            $category = 'all';
        }
        $unreadOnly = $request->query('unread') === '1';

        $counts = $this->counts($user);

        $visibleCategories = ['all', 'guests'];
        foreach (['bookings', 'messages', 'system'] as $extra) {
            if ($counts[$extra]['total'] > 0) {
                $visibleCategories[] = $extra;
            }
        }

        if (! in_array($category, $visibleCategories, true)) {
            $category = 'all';
        }

        $query = $user->notifications()->orderByDesc('created_at')->orderByDesc('id');

        if ($category !== 'all') {
            $query->where('data->category', $category);
        }

        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        $notifications = $query->paginate(8)->withQueryString();

        $wedding = $this->activeWedding();
        $coupleName = $wedding
            ? trim(($wedding->bride_name ?? '').' & '.($wedding->groom_name ?? ''), ' &')
            : '';
        if ($coupleName === '') {
            $coupleName = $user->name;
        }

        $awaitingReply = $wedding
            ? $wedding->guests()->where('rsvp_status', 'pending')->count()
            : 0;

        return view('workspace.notifications', [
            'notifications' => $notifications,
            'category' => $category,
            'unreadOnly' => $unreadOnly,
            'categoryLabels' => self::CATEGORY_LABELS,
            'visibleCategories' => $visibleCategories,
            'counts' => $counts,
            'coupleName' => $coupleName,
            'awaitingReply' => $awaitingReply,
        ]);
    }

    /**
     * Lightweight polling payload for the topbar bell.
     */
    public function live(Request $request): JsonResponse
    {
        return $this->notificationBellResponse(
            $request,
            $request->user(),
            'workspace.notifications',
            'workspace.notifications',
            "You're all caught up.",
            'New guest RSVP replies will show up here.',
        );
    }

    /**
     * Mark one of the user's notifications as read.
     */
    public function read(Request $request, string $notification): RedirectResponse
    {
        $this->findNotification($request, $notification)->markAsRead();

        return back()->with('status', 'Notification marked as read.');
    }

    /**
     * Mark every unread notification as read.
     */
    public function readAll(Request $request): RedirectResponse
    {
        $updated = $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', $updated > 0 ? 'All notifications marked as read.' : 'Nothing left unread.');
    }

    /**
     * Mark as read, then send the user to the notification's stored destination.
     */
    public function open(Request $request, string $notification): RedirectResponse
    {
        $record = $this->findNotification($request, $notification);
        $record->markAsRead();

        $url = $record->data['action_url'] ?? null;

        return redirect()->to(
            is_string($url) && $this->isLocalUrl($url) ? $url : route('workspace.notifications')
        );
    }

    private function findNotification(Request $request, string $id): DatabaseNotification
    {
        return $request->user()->notifications()->whereKey($id)->firstOrFail();
    }

    /**
     * Only allow redirects back to this application.
     */
    private function isLocalUrl(string $url): bool
    {
        $base = parse_url(url('/'));
        $target = parse_url($url);

        return is_array($base)
            && is_array($target)
            && ($target['scheme'] ?? null) === ($base['scheme'] ?? null)
            && ($target['host'] ?? null) === ($base['host'] ?? null);
    }

    /**
     * @return array<string, array{total: int, unread: int}>
     */
    private function counts(User $user): array
    {
        $counts = [];

        foreach (array_keys(self::CATEGORY_LABELS) as $key) {
            $query = $user->notifications();

            if ($key !== 'all') {
                $query->where('data->category', $key);
            }

            $counts[$key] = [
                'total' => (clone $query)->count(),
                'unread' => (clone $query)->whereNull('read_at')->count(),
            ];
        }

        return $counts;
    }
}
