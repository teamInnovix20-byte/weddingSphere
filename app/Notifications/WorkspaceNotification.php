<?php

namespace App\Notifications;

use App\Models\User;
use App\Support\NotificationPreferences;
use Illuminate\Notifications\Notification;

/**
 * Base class for every in-app notification shown in the couple workspace,
 * vendor portal and admin notification center / topbar bell.
 *
 * The payload shape is deliberately plain:
 *   category    guests | bookings | messages | system | inquiries | application
 *   tone        green | red | wine | gold
 *   icon        name understood by <x-ws.icon>
 *   tag         short status label on the card
 *   title/body  plain text only (escaped by the view)
 *   reference   small meta line beside the tag
 *   action_label / action_url  the notification's main button
 *   wedding_id  owning wedding (for future scoping)
 *   meta        event-specific data (party_id, signature, ...)
 */
abstract class WorkspaceNotification extends Notification
{
    public const CATEGORY_GUESTS = 'guests';

    public const CATEGORY_BOOKINGS = 'bookings';

    public const CATEGORY_MESSAGES = 'messages';

    public const CATEGORY_SYSTEM = 'system';

    public const CATEGORY_INQUIRIES = 'inquiries';

    public const CATEGORY_APPLICATION = 'application';

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        if ($notifiable instanceof User) {
            $category = $this->payload()['category'] ?? null;

            if (is_string($category)
                && ! NotificationPreferences::allowsInApp($notifiable, $category)) {
                return [];
            }
        }

        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->payload();
    }

    /**
     * @return array<string, mixed>
     */
    abstract protected function payload(): array;
}
