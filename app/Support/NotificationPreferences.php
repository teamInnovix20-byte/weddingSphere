<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\WorkspaceNotification;
use Carbon\CarbonInterface;

/**
 * Per-user notification preferences stored in users.notification_preferences.
 *
 * Only the in-app ("App") channel is wired for delivery today. Email, text
 * and WhatsApp choices are persisted so the matrix is ready when those
 * channels are connected, but they do not claim to deliver anything yet.
 */
final class NotificationPreferences
{
    public const TIMEZONE = 'Asia/Colombo';

    public const CHANNELS = [
        'email' => 'Email',
        'text' => 'Text',
        'whatsapp' => 'WhatsApp',
        'app' => 'App',
    ];

    public const TOPICS = [
        'vendor_messages' => [
            'label' => 'Vendor messages',
            'note' => 'New replies, quotes and contract updates',
            'defaults' => ['email' => true, 'text' => false, 'whatsapp' => true, 'app' => true],
        ],
        'payments' => [
            'label' => 'Payments',
            'note' => 'Deposits, payments and approval requests',
            'defaults' => ['email' => true, 'text' => true, 'whatsapp' => true, 'app' => true],
        ],
        'checklist_reminders' => [
            'label' => 'Checklist reminders',
            'note' => 'Tasks that are due or overdue',
            'defaults' => ['email' => true, 'text' => false, 'whatsapp' => false, 'app' => true],
        ],
        'guest_replies' => [
            'label' => 'Guest replies',
            'note' => 'When a guest replies or changes their answer',
            'defaults' => ['email' => true, 'text' => false, 'whatsapp' => false, 'app' => true],
        ],
        'auspicious_time' => [
            'label' => 'Auspicious time reminders',
            'note' => 'Countdown to key ceremony times',
            'defaults' => ['email' => false, 'text' => true, 'whatsapp' => true, 'app' => true],
        ],
    ];

    /**
     * Notification categories that map onto a preference topic.
     * Categories not listed here (such as system alerts) are always delivered.
     *
     * @var array<string, string>
     */
    public const CATEGORY_TOPICS = [
        WorkspaceNotification::CATEGORY_GUESTS => 'guest_replies',
        WorkspaceNotification::CATEGORY_BOOKINGS => 'payments',
        WorkspaceNotification::CATEGORY_MESSAGES => 'vendor_messages',
        WorkspaceNotification::CATEGORY_INQUIRIES => 'vendor_messages',
        WorkspaceNotification::CATEGORY_APPLICATION => 'vendor_messages',
    ];

    /**
     * Topics that bypass quiet hours because they are time-critical.
     *
     * @var list<string>
     */
    public const QUIET_HOURS_URGENT_TOPICS = ['payments', 'auspicious_time'];

    /**
     * @return array{
     *     channels: array<string, array<string, bool>>,
     *     quiet_hours: array{enabled: bool, from: string, to: string},
     *     contact: array{email: string|null, phone: string|null, whatsapp: string|null, backup_email: string|null}
     * }
     */
    public static function defaults(?User $user = null): array
    {
        $channels = [];

        foreach (self::TOPICS as $topic => $definition) {
            $channels[$topic] = [];
            foreach (array_keys(self::CHANNELS) as $channel) {
                $channels[$topic][$channel] = (bool) ($definition['defaults'][$channel] ?? false);
            }
        }

        return [
            'channels' => $channels,
            'quiet_hours' => [
                'enabled' => false,
                'from' => '22:00',
                'to' => '07:00',
            ],
            'contact' => [
                'email' => $user?->email,
                'phone' => $user?->phone,
                'whatsapp' => $user?->phone,
                'backup_email' => null,
            ],
        ];
    }

    /**
     * Resolve the user's saved preferences merged over defaults.
     *
     * @return array{
     *     channels: array<string, array<string, bool>>,
     *     quiet_hours: array{enabled: bool, from: string, to: string},
     *     contact: array{email: string|null, phone: string|null, whatsapp: string|null, backup_email: string|null}
     * }
     */
    public static function forUser(User $user): array
    {
        $defaults = self::defaults($user);
        $saved = is_array($user->notification_preferences) ? $user->notification_preferences : [];

        $channels = $defaults['channels'];
        foreach ($defaults['channels'] as $topic => $channelDefaults) {
            foreach ($channelDefaults as $channel => $default) {
                if (isset($saved['channels'][$topic]) && is_array($saved['channels'][$topic]) && array_key_exists($channel, $saved['channels'][$topic])) {
                    $channels[$topic][$channel] = (bool) $saved['channels'][$topic][$channel];
                }
            }
        }

        $quiet = $defaults['quiet_hours'];
        if (isset($saved['quiet_hours']) && is_array($saved['quiet_hours'])) {
            $quiet['enabled'] = (bool) ($saved['quiet_hours']['enabled'] ?? $quiet['enabled']);
            if (self::validTime($saved['quiet_hours']['from'] ?? null)) {
                $quiet['from'] = (string) $saved['quiet_hours']['from'];
            }
            if (self::validTime($saved['quiet_hours']['to'] ?? null)) {
                $quiet['to'] = (string) $saved['quiet_hours']['to'];
            }
        }

        $contact = $defaults['contact'];
        if (isset($saved['contact']) && is_array($saved['contact'])) {
            foreach (array_keys($contact) as $field) {
                if (array_key_exists($field, $saved['contact'])) {
                    $value = $saved['contact'][$field];
                    $contact[$field] = is_string($value) && trim($value) !== '' ? trim($value) : null;
                }
            }
        }

        return [
            'channels' => $channels,
            'quiet_hours' => $quiet,
            'contact' => $contact,
        ];
    }

    /**
     * Whether an in-app database notification for the category should be stored.
     */
    public static function allowsInApp(User $user, string $category, ?CarbonInterface $now = null): bool
    {
        $topic = self::CATEGORY_TOPICS[$category] ?? null;

        if ($topic === null) {
            return true;
        }

        $preferences = self::forUser($user);

        if (! ($preferences['channels'][$topic]['app'] ?? true)) {
            return false;
        }

        if (self::isQuietNow($preferences, $now)
            && ! in_array($topic, self::QUIET_HOURS_URGENT_TOPICS, true)) {
            return false;
        }

        return true;
    }

    /**
     * @param  array{quiet_hours: array{enabled: bool, from: string, to: string}}  $preferences
     */
    public static function isQuietNow(array $preferences, ?CarbonInterface $now = null): bool
    {
        $quiet = $preferences['quiet_hours'] ?? ['enabled' => false, 'from' => '22:00', 'to' => '07:00'];

        if (! $quiet['enabled']) {
            return false;
        }

        $from = self::minutes((string) $quiet['from']);
        $to = self::minutes((string) $quiet['to']);

        if ($from === null || $to === null || $from === $to) {
            return false;
        }

        $local = $now !== null
            ? $now->copy()->setTimezone(self::TIMEZONE)
            : now(self::TIMEZONE);

        $current = ($local->hour * 60) + $local->minute;

        return $from < $to
            ? ($current >= $from && $current < $to)
            : ($current >= $from || $current < $to);
    }

    /**
     * @param  array<string, mixed>  $channels
     */
    public static function saveChannels(User $user, array $channels): void
    {
        $preferences = self::forUser($user);
        $normalized = [];

        foreach (array_keys(self::TOPICS) as $topic) {
            $normalized[$topic] = [];
            $topicInput = $channels[$topic] ?? null;
            $topicInput = is_array($topicInput) ? $topicInput : [];

            foreach (array_keys(self::CHANNELS) as $channel) {
                $value = $topicInput[$channel] ?? false;

                $normalized[$topic][$channel] = is_scalar($value)
                    && filter_var($value, FILTER_VALIDATE_BOOLEAN);
            }
        }

        $preferences['channels'] = $normalized;
        self::persist($user, $preferences);
    }

    public static function saveQuietHours(User $user, bool $enabled, string $from, string $to): void
    {
        $preferences = self::forUser($user);
        $preferences['quiet_hours'] = [
            'enabled' => $enabled,
            'from' => $from,
            'to' => $to,
        ];

        self::persist($user, $preferences);
    }

    /**
     * @param  array{email?: string|null, phone?: string|null, whatsapp?: string|null, backup_email?: string|null}  $contact
     */
    public static function saveContact(User $user, array $contact): void
    {
        $preferences = self::forUser($user);
        $preferences['contact'] = [
            'email' => self::nullableString($contact['email'] ?? null),
            'phone' => self::nullableString($contact['phone'] ?? null),
            'whatsapp' => self::nullableString($contact['whatsapp'] ?? null),
            'backup_email' => self::nullableString($contact['backup_email'] ?? null),
        ];

        self::persist($user, $preferences);
    }

    /**
     * @param  array<string, mixed>  $preferences
     */
    private static function persist(User $user, array $preferences): void
    {
        $user->forceFill(['notification_preferences' => $preferences])->save();
    }

    private static function nullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    private static function validTime(mixed $value): bool
    {
        return is_string($value) && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value) === 1;
    }

    private static function minutes(string $time): ?int
    {
        if (! self::validTime($time)) {
            return null;
        }

        [$hours, $minutes] = array_map('intval', explode(':', $time));

        return ($hours * 60) + $minutes;
    }
}
