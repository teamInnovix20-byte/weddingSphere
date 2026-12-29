<?php

namespace App\Notifications;

use App\Models\Wedding;

/**
 * Sent to the couple when an accepted or confirmed vendor booking causes
 * committed wedding spending to exceed their configured budget limit.
 */
class BudgetLimitExceeded extends WorkspaceNotification
{
    public function __construct(
        private readonly Wedding $wedding,
        private readonly string $reference,
        private readonly string $vendorName,
        private readonly float $bookingAmount,
        private readonly float $committedTotal,
        private readonly float $totalBudget,
        private readonly float $overBudgetBy,
    ) {}

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        $title = 'Budget limit exceeded by LKR '.number_format($this->overBudgetBy, 0);
        $body = sprintf(
            'Accepting %s (%s • LKR %s) brought committed spend on "%s" to LKR %s against your LKR %s limit.',
            $this->vendorName,
            $this->reference,
            number_format($this->bookingAmount, 0),
            $this->wedding->title ?: 'your wedding',
            number_format($this->committedTotal, 0),
            number_format($this->totalBudget, 0),
        );

        return [
            'category' => self::CATEGORY_BOOKINGS,
            'tone' => 'red',
            'icon' => 'wallet',
            'tag' => 'Over Budget',
            'title' => $title,
            'body' => $body,
            'reference' => $this->reference,
            'action_label' => 'Review Wedding Budget',
            'action_url' => route('workspace.weddings'),
            'wedding_id' => $this->wedding->id,
            'meta' => [
                'wedding_id' => $this->wedding->id,
                'reference' => $this->reference,
                'booking_amount' => $this->bookingAmount,
                'committed_total' => $this->committedTotal,
                'total_budget' => $this->totalBudget,
                'over_budget_by' => $this->overBudgetBy,
            ],
        ];
    }
}
