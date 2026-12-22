<?php

namespace App\Notifications;

use App\Models\Vendor;

/**
 * System-level alerts delivered to every administrator.
 *
 * Variants:
 *  - audit_chain_failed       hash-chain verification reported a broken record
 *  - audit_verification_error verification could not complete (database error)
 *  - vendor_activated         an approved vendor became publicly live
 */
class SystemAlert extends WorkspaceNotification
{
    public const AUDIT_CHAIN_FAILED = 'audit_chain_failed';

    public const AUDIT_VERIFICATION_ERROR = 'audit_verification_error';

    public const VENDOR_ACTIVATED = 'vendor_activated';

    private function __construct(
        private readonly string $variant,
        private readonly ?int $applicationId,
        private readonly ?int $vendorId,
        private readonly ?int $firstBrokenId,
        private readonly int $checked,
        private readonly ?string $reason,
        private readonly string $businessName = '',
        private readonly string $actorName = '',
    ) {}

    /**
     * @param  array{valid: bool, checked: int, first_broken_id: int|null, reason: string|null}  $result
     */
    public static function auditChainFailed(array $result): self
    {
        return new self(
            variant: self::AUDIT_CHAIN_FAILED,
            applicationId: null,
            vendorId: null,
            firstBrokenId: $result['first_broken_id'] !== null ? (int) $result['first_broken_id'] : null,
            checked: max(0, (int) $result['checked']),
            reason: $result['reason'] !== null ? (string) $result['reason'] : null,
        );
    }

    public static function auditVerificationError(): self
    {
        return new self(
            variant: self::AUDIT_VERIFICATION_ERROR,
            applicationId: null,
            vendorId: null,
            firstBrokenId: null,
            checked: 0,
            reason: 'verification_error',
        );
    }

    public static function vendorActivated(Vendor $vendor, ?int $applicationId = null, ?string $actorName = null): self
    {
        $businessName = trim((string) $vendor->business_name) ?: 'An unnamed vendor';

        return new self(
            variant: self::VENDOR_ACTIVATED,
            applicationId: $applicationId,
            vendorId: (int) $vendor->getKey(),
            firstBrokenId: null,
            checked: 0,
            reason: null,
            businessName: $businessName,
            actorName: trim((string) $actorName),
        );
    }

    /**
     * Stable dedupe key for unread alerts so repeated verification runs do not
     * fill the notification center with identical failures.
     */
    public function fingerprint(): string
    {
        return implode('|', array_filter([
            $this->variant,
            $this->firstBrokenId !== null ? (string) $this->firstBrokenId : null,
            $this->reason,
        ], fn (?string $part) => $part !== null));
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        [$tag, $tone, $icon, $title, $body, $reference, $actionLabel, $actionUrl] = match ($this->variant) {
            self::AUDIT_CHAIN_FAILED => [
                'Security Alert',
                'red',
                'shield',
                'Audit ledger integrity check failed',
                sprintf(
                    'Hash-chain verification failed%s while checking %d %s (%s). Review the ledger before taking further action.',
                    $this->firstBrokenId !== null ? ' at record #'.$this->firstBrokenId : '',
                    $this->checked,
                    $this->checked === 1 ? 'record' : 'records',
                    str_replace('_', ' ', $this->reason ?: 'unknown reason'),
                ),
                'Audit ledger',
                'Open audit ledger',
                route('admin.audit'),
            ],
            self::AUDIT_VERIFICATION_ERROR => [
                'System Alert',
                'red',
                'triangle-alert',
                'Audit ledger could not be verified',
                'The integrity check did not complete because of a database error. Try again and check the application logs if it keeps failing.',
                'Audit ledger',
                'Open audit ledger',
                route('admin.audit'),
            ],
            default => [
                'Vendor Live',
                'green',
                'store',
                "Vendor storefront went live: {$this->businessName}",
                $this->actorName !== ''
                    ? "{$this->actorName} activated {$this->businessName}. The storefront is now visible to couples in the directory."
                    : "{$this->businessName} passed activation checks and is now visible to couples in the directory.",
                $this->applicationId !== null ? 'Application #'.$this->applicationId : 'Vendor #'.$this->vendorId,
                $this->applicationId !== null ? 'Review application' : 'Open applications',
                $this->applicationId !== null
                    ? route('admin.vendor-applications.show', $this->applicationId)
                    : route('admin.vendor-applications'),
            ],
        };

        return [
            'category' => self::CATEGORY_SYSTEM,
            'tone' => $tone,
            'icon' => $icon,
            'tag' => $tag,
            'title' => $title,
            'body' => $body,
            'reference' => $reference,
            'action_label' => $actionLabel,
            'action_url' => $actionUrl,
            'wedding_id' => null,
            'meta' => [
                'alert' => $this->variant,
                'fingerprint' => $this->fingerprint(),
                'first_broken_id' => $this->firstBrokenId,
                'checked' => $this->checked,
                'reason' => $this->reason,
                'application_id' => $this->applicationId,
                'vendor_id' => $this->vendorId,
            ],
        ];
    }
}
