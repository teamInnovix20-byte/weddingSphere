<?php

namespace App\Notifications;

use App\Models\VaultDocument;

/**
 * In-app compliance expiry reminder sent to active Admin accounts when a
 * vaulted document reaches a configured expiry threshold (T-60, T-30, T-7, or
 * already expired).
 */
class DocumentExpiryReminder extends WorkspaceNotification
{
    public function __construct(
        private readonly string $docKey,
        private readonly string $documentTitle,
        private readonly string $categoryLabel,
        private readonly int $intervalDays,
        private readonly string $expiryDate,
        private readonly int $daysRemaining,
        private readonly ?string $organizationName = null,
    ) {}

    public static function fromDocument(
        VaultDocument $document,
        string $docKey,
        int $intervalDays,
        int $daysRemaining,
        ?string $organizationName = null,
    ): self {
        $categories = config('document_vault.categories', []);
        $categoryLabel = $categories[$document->category]['label']
            ?? ucfirst(str_replace('_', ' ', (string) $document->category));

        return new self(
            docKey: $docKey,
            documentTitle: (string) $document->title,
            categoryLabel: $categoryLabel,
            intervalDays: $intervalDays,
            expiryDate: (string) $document->expiry_date?->toDateString(),
            daysRemaining: $daysRemaining,
            organizationName: $organizationName,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $expired = $this->intervalDays === 0 || $this->daysRemaining < 0;

        $tone = match (true) {
            $expired => 'red',
            $this->intervalDays <= 7 => 'red',
            $this->intervalDays <= 30 => 'gold',
            default => 'wine',
        };

        $tag = match (true) {
            $expired => 'Expired',
            default => 'Expires in '.$this->daysRemaining.'d',
        };

        $title = $expired
            ? 'Document expired: '.$this->documentTitle
            : sprintf('Document expiring within %d days: %s', $this->intervalDays, $this->documentTitle);

        $orgPart = $this->organizationName ? ' ('.$this->organizationName.')' : '';

        $body = $expired
            ? sprintf('%s%s expired on %s and requires compliance review.', $this->categoryLabel, $orgPart, $this->expiryDate)
            : sprintf('%s%s expires on %s (%d day(s) remaining).', $this->categoryLabel, $orgPart, $this->expiryDate, $this->daysRemaining);

        return [
            'category' => self::CATEGORY_SYSTEM,
            'tone' => $tone,
            'icon' => $expired ? 'triangle-alert' : 'clock',
            'tag' => $tag,
            'title' => $title,
            'body' => $body,
            'reference' => 'Document Vault · '.$this->docKey,
            'action_label' => 'Inspect Document',
            'action_url' => route('admin.document-vault.show', $this->docKey),
            'meta' => [
                'doc_key' => $this->docKey,
                'interval_days' => $this->intervalDays,
                'expiry_date' => $this->expiryDate,
                'days_remaining' => $this->daysRemaining,
            ],
        ];
    }
}
