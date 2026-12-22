<?php

namespace App\Notifications;

use App\Models\VendorInquiry;

/**
 * Sent to the signed-in couple when a vendor confirms or declines their
 * booking inquiry.
 */
class InquiryResponded extends WorkspaceNotification
{
    public const CONFIRMED = 'confirmed';

    public const DECLINED = 'declined';

    private function __construct(
        private readonly int $inquiryId,
        private readonly int $vendorId,
        private readonly string $reference,
        private readonly string $vendorName,
        private readonly string $variant,
        private readonly ?string $weddingDate,
    ) {}

    public static function fromInquiry(VendorInquiry $inquiry, string $variant): self
    {
        return new self(
            inquiryId: (int) $inquiry->getKey(),
            vendorId: (int) $inquiry->vendor_id,
            reference: (string) ($inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->getKey()),
            vendorName: trim((string) ($inquiry->vendor?->business_name ?? '')) ?: 'The vendor',
            variant: $variant === self::DECLINED ? self::DECLINED : self::CONFIRMED,
            weddingDate: $inquiry->wedding_date?->format('M j, Y'),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $isConfirmed = $this->variant === self::CONFIRMED;

        $body = "Reference {$this->reference}.";
        if ($this->weddingDate !== null) {
            $body .= " Wedding date: {$this->weddingDate}.";
        }
        $body .= $isConfirmed
            ? ' Your date has been locked on the vendor calendar.'
            : ' You can send requests to other vendors from the directory.';

        return [
            'category' => self::CATEGORY_BOOKINGS,
            'tone' => $isConfirmed ? 'green' : 'wine',
            'icon' => $isConfirmed ? 'calendar-check' : 'x',
            'tag' => $isConfirmed ? 'Booking Confirmed' : 'Booking Declined',
            'title' => $isConfirmed
                ? "{$this->vendorName} confirmed your booking request"
                : "{$this->vendorName} declined your booking request",
            'body' => $body,
            'reference' => $this->reference,
            'action_label' => $isConfirmed ? 'View my bookings' : 'Browse vendors',
            'action_url' => $isConfirmed ? route('workspace.bookings.index') : route('vendors.explore'),
            'wedding_id' => null,
            'meta' => [
                'inquiry_id' => $this->inquiryId,
                'vendor_id' => $this->vendorId,
                'status' => $this->variant,
            ],
        ];
    }
}
