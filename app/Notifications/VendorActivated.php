<?php

namespace App\Notifications;

use App\Models\Vendor;

/**
 * Sent to the vendor when an administrator activates their storefront.
 */
class VendorActivated extends WorkspaceNotification
{
    private function __construct(
        private readonly int $vendorId,
        private readonly string $businessName,
        private readonly string $actionUrl,
    ) {}

    public static function fromVendor(Vendor $vendor): self
    {
        $name = trim((string) $vendor->business_name) ?: 'Your storefront';

        return new self(
            vendorId: (int) $vendor->getKey(),
            businessName: $name,
            actionUrl: route('vendors.show', ['vendor' => $vendor->slug]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => self::CATEGORY_APPLICATION,
            'tone' => 'green',
            'icon' => 'store',
            'tag' => 'Storefront Live',
            'title' => "{$this->businessName} is now live",
            'body' => 'Your storefront passed all activation checks and is now visible to couples in the vendor directory.',
            'reference' => 'Vendor #'.$this->vendorId,
            'action_label' => 'View your storefront',
            'action_url' => $this->actionUrl,
            'wedding_id' => null,
            'meta' => [
                'vendor_id' => $this->vendorId,
                'activation_status' => 'active',
            ],
        ];
    }
}
