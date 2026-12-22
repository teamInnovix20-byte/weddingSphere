<?php

namespace App\Notifications;

use App\Models\VendorInquiry;
use Illuminate\Support\Str;

/**
 * Sent to the vendor's owner when a couple submits a booking inquiry.
 */
class InquiryReceived extends WorkspaceNotification
{
    private function __construct(
        private readonly int $inquiryId,
        private readonly int $vendorId,
        private readonly string $reference,
        private readonly string $coupleName,
        private readonly ?string $packageName,
        private readonly ?string $weddingDate,
        private readonly ?string $venue,
        private readonly string $message,
    ) {}

    public static function fromInquiry(VendorInquiry $inquiry): self
    {
        return new self(
            inquiryId: (int) $inquiry->getKey(),
            vendorId: (int) $inquiry->vendor_id,
            reference: (string) ($inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->getKey()),
            coupleName: trim((string) $inquiry->couple_name) ?: 'A couple',
            packageName: filled($inquiry->package_name) ? (string) $inquiry->package_name : null,
            weddingDate: $inquiry->wedding_date?->format('M j, Y'),
            venue: filled($inquiry->event_venue) ? (string) $inquiry->event_venue : null,
            message: trim((string) $inquiry->message),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $parts = [];

        if ($this->packageName !== null) {
            $parts[] = "Package: {$this->packageName}.";
        }

        if ($this->weddingDate !== null) {
            $parts[] = "Wedding date: {$this->weddingDate}.";
        }

        if ($this->venue !== null) {
            $parts[] = "Venue: {$this->venue}.";
        }

        if ($this->message !== '') {
            $parts[] = 'Message: "'.Str::limit($this->message, 160).'"';
        }

        return [
            'category' => self::CATEGORY_INQUIRIES,
            'tone' => 'gold',
            'icon' => 'calendar-check',
            'tag' => 'New Inquiry',
            'title' => "New booking inquiry from {$this->coupleName}",
            'body' => implode(' ', $parts) ?: 'Open your dashboard to read the full request.',
            'reference' => $this->reference,
            'action_label' => 'View inquiry',
            'action_url' => route('vendor.dashboard').'#incoming-inquiries-heading',
            'wedding_id' => null,
            'meta' => [
                'inquiry_id' => $this->inquiryId,
                'vendor_id' => $this->vendorId,
                'reference' => $this->reference,
                'status' => 'new',
            ],
        ];
    }
}
