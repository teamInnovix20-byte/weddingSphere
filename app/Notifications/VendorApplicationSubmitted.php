<?php

namespace App\Notifications;

use App\Models\VendorApplication;

/**
 * Sent to every administrator when a vendor submits a new application
 * through vendor registration.
 */
class VendorApplicationSubmitted extends WorkspaceNotification
{
    private function __construct(
        private readonly int $applicationId,
        private readonly int $vendorId,
        private readonly ?int $ownerId,
        private readonly string $businessName,
        private readonly string $ownerName,
        private readonly string $categoryLabel,
        private readonly string $locationLabel,
        private readonly bool $documentAttached,
    ) {}

    public static function fromApplication(VendorApplication $application): self
    {
        $application->loadMissing(['vendor', 'user']);

        $businessName = trim((string) ($application->business_name ?: $application->vendor?->business_name ?: ''));
        $ownerName = trim((string) ($application->owner_name ?: $application->user?->name ?: ''));

        return new self(
            applicationId: (int) $application->getKey(),
            vendorId: (int) $application->vendor_id,
            ownerId: $application->user_id !== null ? (int) $application->user_id : null,
            businessName: $businessName !== '' ? $businessName : 'an unnamed vendor',
            ownerName: $ownerName !== '' ? $ownerName : 'Unknown owner',
            categoryLabel: trim((string) $application->category_label) ?: 'Uncategorised',
            locationLabel: trim((string) $application->location_label) ?: 'Unknown location',
            documentAttached: $application->documents()->exists(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $documentNote = $this->documentAttached
            ? 'A verification document was attached.'
            : 'No verification document was attached.';

        return [
            'category' => self::CATEGORY_APPLICATION,
            'tone' => 'gold',
            'icon' => 'clipboard-clock',
            'tag' => 'New Application',
            'title' => "New vendor application: {$this->businessName}",
            'body' => "Owner: {$this->ownerName}. Category: {$this->categoryLabel}. Location: {$this->locationLabel}. {$documentNote}",
            'reference' => 'Application #'.$this->applicationId,
            'action_label' => 'Review application',
            'action_url' => route('admin.vendor-applications.show', $this->applicationId),
            'wedding_id' => null,
            'meta' => [
                'application_id' => $this->applicationId,
                'vendor_id' => $this->vendorId,
                'owner_id' => $this->ownerId,
                'status' => 'pending',
                'document_attached' => $this->documentAttached,
            ],
        ];
    }
}
