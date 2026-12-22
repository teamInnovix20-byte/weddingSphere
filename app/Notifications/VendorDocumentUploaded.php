<?php

namespace App\Notifications;

use App\Models\VendorApplicationDocument;
use Illuminate\Support\Str;

/**
 * Sent to every administrator when a vendor uploads or replaces a
 * verification document on a live application.
 */
class VendorDocumentUploaded extends WorkspaceNotification
{
    private function __construct(
        private readonly int $applicationId,
        private readonly int $vendorId,
        private readonly int $documentId,
        private readonly string $businessName,
        private readonly string $uploaderName,
        private readonly string $originalName,
        private readonly int $version,
    ) {}

    public static function fromDocument(VendorApplicationDocument $document): self
    {
        $document->loadMissing(['application.vendor', 'uploader']);
        $application = $document->application;

        $businessName = trim((string) ($application?->business_name ?: $application?->vendor?->business_name ?: ''));
        $uploaderName = trim((string) ($document->uploader?->name ?: ''));
        $originalName = trim((string) $document->original_name);

        return new self(
            applicationId: (int) ($application?->getKey() ?? $document->vendor_application_id),
            vendorId: (int) ($application?->vendor_id ?? 0),
            documentId: (int) $document->getKey(),
            businessName: $businessName !== '' ? $businessName : 'an unnamed vendor',
            uploaderName: $uploaderName !== '' ? $uploaderName : 'The vendor',
            originalName: $originalName !== '' ? Str::limit($originalName, 80) : 'verification document',
            version: max(1, (int) $document->version),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => self::CATEGORY_APPLICATION,
            'tone' => 'gold',
            'icon' => 'file-text',
            'tag' => 'Document Uploaded',
            'title' => "Verification document uploaded for {$this->businessName}",
            'body' => "{$this->uploaderName} uploaded version {$this->version} ({$this->originalName}). The application is waiting for review.",
            'reference' => 'Application #'.$this->applicationId,
            'action_label' => 'Review document',
            'action_url' => route('admin.vendor-applications.show', $this->applicationId).'#documentsTitle',
            'wedding_id' => null,
            'meta' => [
                'application_id' => $this->applicationId,
                'vendor_id' => $this->vendorId,
                'document_id' => $this->documentId,
                'document_version' => $this->version,
            ],
        ];
    }
}
