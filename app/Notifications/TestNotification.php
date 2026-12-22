<?php

namespace App\Notifications;

/**
 * Sent to a user from the Notification Preferences page to prove in-app
 * delivery works. Email, text and WhatsApp are not connected yet.
 */
class TestNotification extends WorkspaceNotification
{
    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => self::CATEGORY_SYSTEM,
            'tone' => 'green',
            'icon' => 'bell',
            'tag' => 'Test Alert',
            'title' => 'Your in-app notifications are working',
            'body' => 'This test alert was delivered to your notification bell. Email, text and WhatsApp delivery are not connected yet.',
            'reference' => 'Test alert',
            'action_label' => 'View notification center',
            'action_url' => route('settings.show', 'notifications'),
            'wedding_id' => null,
            'meta' => [
                'kind' => 'test',
            ],
        ];
    }
}
