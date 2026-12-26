<?php

namespace App\Notifications;

/**
 * In-app security notification for new-device sign-ins or repeated failed attempts.
 */
class LoginAlert extends WorkspaceNotification
{
    public function __construct(
        private readonly string $variant,
        private readonly string $deviceLabel,
        private readonly string $ipAddress,
        private readonly int $failureCount = 0,
    ) {}

    public static function newDevice(string $deviceLabel, string $ipAddress): self
    {
        return new self('new_device', $deviceLabel, $ipAddress);
    }

    public static function failedAttempts(int $failureCount, string $deviceLabel, string $ipAddress): self
    {
        return new self('failed_attempts', $deviceLabel, $ipAddress, $failureCount);
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        if ($this->variant === 'failed_attempts') {
            return [
                'category' => self::CATEGORY_SYSTEM,
                'tone' => 'red',
                'icon' => 'shield-check',
                'tag' => 'Security Alert',
                'title' => $this->failureCount.' failed sign-in attempts detected',
                'body' => 'Recent failed attempts came from '.$this->deviceLabel.' ('.$this->ipAddress.'). If this was not you, change your password immediately.',
                'reference' => 'Failed Sign-in',
                'action_label' => 'Review Security',
                'action_url' => route('settings.show', 'security'),
                'wedding_id' => null,
                'meta' => [
                    'variant' => $this->variant,
                    'failure_count' => $this->failureCount,
                    'ip_address' => $this->ipAddress,
                ],
            ];
        }

        return [
            'category' => self::CATEGORY_SYSTEM,
            'tone' => 'gold',
            'icon' => 'monitor',
            'tag' => 'New Device',
            'title' => 'New device signed in to your account',
            'body' => 'A sign-in was recorded from '.$this->deviceLabel.' ('.$this->ipAddress.'). Review your active sessions if you do not recognise it.',
            'reference' => 'Sign-in Alert',
            'action_label' => 'Manage Sessions',
            'action_url' => route('settings.show', 'sessions'),
            'wedding_id' => null,
            'meta' => [
                'variant' => $this->variant,
                'ip_address' => $this->ipAddress,
            ],
        ];
    }
}
