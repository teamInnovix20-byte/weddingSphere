<?php

namespace App\Notifications;

use App\Models\VendorApplication;
use Illuminate\Support\Str;

/**
 * Sent to the vendor when an administrator approves, rejects, requests
 * documents for, or reviews a verification document on their application.
 */
class VendorApplicationUpdated extends WorkspaceNotification
{
    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const DOCUMENTS_REQUESTED = 'documents_requested';

    public const DOCUMENT_ACCEPTED = 'document_accepted';

    public const DOCUMENT_REPLACEMENT_REQUESTED = 'document_replacement_requested';

    private function __construct(
        private readonly int $applicationId,
        private readonly string $businessName,
        private readonly string $variant,
        private readonly ?string $note,
        private readonly ?int $documentVersion = null,
    ) {}

    public static function fromApplication(
        VendorApplication $application,
        string $variant,
        ?string $note = null,
        ?int $documentVersion = null,
    ): self {
        $businessName = trim((string) ($application->business_name ?: $application->vendor?->business_name ?: ''));

        return new self(
            applicationId: (int) $application->getKey(),
            businessName: $businessName !== '' ? $businessName : 'your business',
            variant: $variant,
            note: filled($note) ? Str::limit(trim((string) $note), 240) : null,
            documentVersion: $documentVersion,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        [$tag, $tone, $icon, $title, $body, $actionLabel, $actionUrl] = match ($this->variant) {
            self::APPROVED => [
                'Approved',
                'green',
                'badge-check',
                'Your vendor application was approved',
                "Next step: activation. We'll let you know when {$this->businessName} is live in the public directory.",
                'Go to vendor dashboard',
                route('vendor.dashboard'),
            ],
            self::REJECTED => [
                'Not Approved',
                'red',
                'triangle-alert',
                'Your vendor application was not approved',
                "Our team could not approve the application for {$this->businessName}.",
                'Go to vendor dashboard',
                route('vendor.dashboard'),
            ],
            self::DOCUMENTS_REQUESTED => [
                'Documents Requested',
                'gold',
                'file-text',
                'More documents are needed for your application',
                "Our team asked for additional documents for {$this->businessName}.",
                'Upload documents',
                route('vendor.dashboard').'#verification-document-heading',
            ],
            self::DOCUMENT_ACCEPTED => [
                'Document Accepted',
                'green',
                'file-text',
                'Your verification document was accepted',
                'Version '.($this->documentVersion ?? 1)." of your verification document for {$this->businessName} was accepted.",
                'Go to vendor dashboard',
                route('vendor.dashboard'),
            ],
            default => [
                'Replacement Needed',
                'gold',
                'file-text',
                'Please upload a new verification document',
                'Version '.($this->documentVersion ?? 1)." of your verification document for {$this->businessName} needs to be replaced.",
                'Upload documents',
                route('vendor.dashboard').'#verification-document-heading',
            ],
        };

        if ($this->note !== null) {
            $body .= ' Note from our team: "'.$this->note.'"';
        }

        return [
            'category' => self::CATEGORY_APPLICATION,
            'tone' => $tone,
            'icon' => $icon,
            'tag' => $tag,
            'title' => $title,
            'body' => $body,
            'reference' => 'Application #'.$this->applicationId,
            'action_label' => $actionLabel,
            'action_url' => $actionUrl,
            'wedding_id' => null,
            'meta' => [
                'application_id' => $this->applicationId,
                'status' => $this->variant,
                'document_version' => $this->documentVersion,
            ],
        ];
    }
}
