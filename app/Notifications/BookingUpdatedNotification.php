<?php

namespace App\Notifications;

use App\Models\Booking;

class BookingUpdatedNotification extends WorkspaceNotification
{
    public function __construct(
        private readonly Booking $booking,
        private readonly string $heading,
        private readonly string $message,
        private readonly string $tone = 'wine',
        private readonly string $tag = 'Booking Update',
        private readonly ?string $actionUrl = null,
        private readonly string $actionLabel = 'View Booking',
    ) {}

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => self::CATEGORY_BOOKINGS,
            'tone' => $this->tone,
            'icon' => $this->tone === 'red' ? 'circle-alert' : 'calendar-check',
            'tag' => $this->tag,
            'title' => $this->heading,
            'body' => $this->message,
            'reference' => $this->booking->reference_code,
            'action_label' => $this->actionLabel,
            'action_url' => $this->actionUrl ?? route('workspace.bookings.index'),
            'wedding_id' => $this->booking->wedding_id,
            'meta' => [
                'booking_id' => $this->booking->id,
                'reference_code' => $this->booking->reference_code,
                'status' => $this->booking->status,
            ],
        ];
    }
}
