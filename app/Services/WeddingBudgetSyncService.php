<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BudgetCategory;
use App\Models\BudgetExpense;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Notifications\BudgetLimitExceeded;

/**
 * Synchronizes accepted/confirmed vendor bookings and inquiries with the
 * couple's real Wedding BudgetExpense ledger and notifies on budget overruns.
 */
class WeddingBudgetSyncService
{
    /**
     * Map canonical vendor category slugs to DEFAULT_TEMPLATES budget category slugs.
     *
     * @var array<string, string>
     */
    private const VENDOR_TO_BUDGET_CATEGORY = [
        'wedding-halls' => 'venue-catering',
        'catering' => 'venue-catering',
        'wedding-cakes' => 'venue-catering',
        'photography' => 'photography-videography',
        'videography' => 'photography-videography',
        'makeup-artists' => 'attire-bridal-styling',
        'bridal-dressing' => 'attire-bridal-styling',
        'honeymoon-packages' => 'attire-bridal-styling',
        'decorations' => 'floral-decor-poruwa',
        'floral-decorations' => 'floral-decor-poruwa',
        'poruwa-suppliers' => 'floral-decor-poruwa',
        'tent-rental' => 'floral-decor-poruwa',
        'furniture-rental' => 'floral-decor-poruwa',
        'lighting' => 'floral-decor-poruwa',
        'djs' => 'music-entertainment-rituals',
        'music-bands' => 'music-entertainment-rituals',
        'dance-groups' => 'music-entertainment-rituals',
        'event-hosts' => 'music-entertainment-rituals',
        'luxury-cars' => 'music-entertainment-rituals',
        'security-services' => 'music-entertainment-rituals',
        'sound-systems' => 'music-entertainment-rituals',
        'generator-rental' => 'music-entertainment-rituals',
    ];

    /**
     * Sync a VendorInquiry to BudgetExpense when confirmed, or free its entry when declined.
     */
    public function syncConfirmedInquiry(VendorInquiry $inquiry): ?BudgetExpense
    {
        $inquiry->loadMissing(['vendor', 'user', 'wedding', 'payouts']);

        $wedding = $this->resolveWedding($inquiry->wedding, $inquiry->user);
        if (! $wedding) {
            return null;
        }

        $ref = (string) ($inquiry->reference_code ?: 'WS-INQ-#'.$inquiry->id);

        if ($inquiry->status !== 'confirmed') {
            BudgetExpense::query()
                ->where('wedding_id', $wedding->id)
                ->where('reference', $ref)
                ->delete();

            return null;
        }

        $amount = (float) $inquiry->package_price > 0
            ? round((float) $inquiry->package_price, 2)
            : ((float) $inquiry->deposit_amount > 0
                ? round((float) $inquiry->deposit_amount, 2)
                : round((float) ($inquiry->vendor?->starting_price ?? 0), 2));

        if ($amount <= 0) {
            BudgetExpense::query()
                ->where('wedding_id', $wedding->id)
                ->where('reference', $ref)
                ->delete();

            return null;
        }

        $category = $this->resolveCategoryForVendor($wedding, $inquiry->vendor?->category);
        $vendorName = trim((string) ($inquiry->vendor?->business_name ?? '')) ?: 'Wedding Vendor';
        $packageLabel = trim((string) ($inquiry->package_name ?: $inquiry->package_tier ?: $vendorName));

        $escrowState = $inquiry->resolvedEscrowStatus();
        $expenseStatus = match ($escrowState) {
            VendorInquiry::ESCROW_RELEASED => BudgetExpense::STATUS_PAID,
            VendorInquiry::ESCROW_DEPOSIT_HELD => BudgetExpense::STATUS_ESCROW,
            default => BudgetExpense::STATUS_PENDING,
        };

        $expense = BudgetExpense::query()->updateOrCreate(
            [
                'wedding_id' => $wedding->id,
                'reference' => $ref,
            ],
            [
                'budget_category_id' => $category->id,
                'vendor_id' => $inquiry->vendor_id,
                'description' => $packageLabel.' — '.$vendorName,
                'vendor_name' => $vendorName,
                'amount' => $amount,
                'status' => $expenseStatus,
                'due_date' => $inquiry->wedding_date?->toDateString(),
                'notes' => 'Auto-synced when vendor confirmed inquiry '.$ref.'.',
            ],
        );

        $this->notifyIfOverBudget($wedding, $inquiry->user, $ref, $vendorName, $amount);

        return $expense;
    }

    /**
     * Sync a Booking workflow record to BudgetExpense on accept/deposit/confirm,
     * or free it on reject/cancel.
     */
    public function syncBooking(Booking $booking): ?BudgetExpense
    {
        $booking->loadMissing(['vendor', 'user', 'wedding']);

        $wedding = $this->resolveWedding($booking->wedding, $booking->user);
        if (! $wedding) {
            return null;
        }

        $ref = (string) $booking->reference_code;
        $committedStatuses = [
            Booking::STATUS_ACCEPTED,
            Booking::STATUS_DEPOSIT_PAID,
            Booking::STATUS_CONFIRMED,
        ];

        if (! in_array($booking->status, $committedStatuses, true)) {
            BudgetExpense::query()
                ->where('wedding_id', $wedding->id)
                ->where('reference', $ref)
                ->delete();

            return null;
        }

        $amount = round((float) $booking->total_amount, 2);
        if ($amount <= 0) {
            BudgetExpense::query()
                ->where('wedding_id', $wedding->id)
                ->where('reference', $ref)
                ->delete();

            return null;
        }

        $vendorCategory = $booking->vendor_category_snapshot ?: $booking->vendor?->category;
        $category = $this->resolveCategoryForVendor($wedding, $vendorCategory);
        $vendorName = trim((string) ($booking->vendor_name_snapshot ?: $booking->vendor?->business_name ?: '')) ?: 'Wedding Vendor';
        $packageName = trim((string) ($booking->package_name_snapshot ?: 'Booking Package'));

        $expenseStatus = in_array($booking->status, [Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED], true)
            ? BudgetExpense::STATUS_ESCROW
            : BudgetExpense::STATUS_PENDING;

        $expense = BudgetExpense::query()->updateOrCreate(
            [
                'wedding_id' => $wedding->id,
                'reference' => $ref,
            ],
            [
                'budget_category_id' => $category->id,
                'vendor_id' => $booking->vendor_id,
                'description' => $packageName.' — '.$vendorName,
                'vendor_name' => $vendorName,
                'amount' => $amount,
                'status' => $expenseStatus,
                'due_date' => $booking->event_date?->toDateString(),
                'notes' => 'Auto-synced from booking '.$ref.' ('.$booking->statusLabel().').',
            ],
        );

        $this->notifyIfOverBudget($wedding, $booking->user, $ref, $vendorName, $amount);

        return $expense;
    }

    /**
     * Compute a compact budget summary for a wedding (safe for both controllers & UI).
     *
     * @return array{total_budget: float, committed_total: float, remaining_budget: float, is_over_budget: bool, over_budget_by: float}
     */
    public function summaryForWedding(?Wedding $wedding): array
    {
        if (! $wedding) {
            return [
                'total_budget' => 0.0,
                'committed_total' => 0.0,
                'remaining_budget' => 0.0,
                'is_over_budget' => false,
                'over_budget_by' => 0.0,
            ];
        }

        $totalBudget = round((float) $wedding->total_budget, 2);
        $committed = round((float) $wedding->budgetExpenses()->sum('amount'), 2);
        $remaining = round($totalBudget - $committed, 2);
        $isOver = $totalBudget > 0 && $committed > $totalBudget;

        return [
            'total_budget' => $totalBudget,
            'committed_total' => $committed,
            'remaining_budget' => $remaining,
            'is_over_budget' => $isOver,
            'over_budget_by' => $isOver ? round($committed - $totalBudget, 2) : 0.0,
        ];
    }

    private function resolveWedding(?Wedding $explicitWedding, ?User $couple): ?Wedding
    {
        if ($explicitWedding !== null) {
            return $explicitWedding;
        }

        if ($couple === null) {
            return null;
        }

        return $couple->weddings()
            ->orderByDesc('wedding_date')
            ->orderByDesc('id')
            ->first();
    }

    private function resolveCategoryForVendor(Wedding $wedding, ?string $vendorCategory): BudgetCategory
    {
        $normalized = strtolower(trim((string) $vendorCategory));
        if ($normalized !== '' && isset(Vendor::CATEGORY_ALIASES[$normalized])) {
            $normalized = Vendor::CATEGORY_ALIASES[$normalized];
        }

        $targetSlug = self::VENDOR_TO_BUDGET_CATEGORY[$normalized] ?? 'venue-catering';

        $existing = $wedding->budgetCategories()
            ->where('slug', $targetSlug)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $templates = BudgetCategory::DEFAULT_TEMPLATES;
        $index = 0;
        $template = $templates[0];
        foreach ($templates as $idx => $item) {
            if ($item['slug'] === $targetSlug) {
                $template = $item;
                $index = $idx;
                break;
            }
        }

        return BudgetCategory::query()->firstOrCreate(
            [
                'wedding_id' => $wedding->id,
                'slug' => $template['slug'],
            ],
            [
                'name' => $template['name'],
                'icon' => $template['icon'],
                'color' => $template['color'],
                'allocated_amount' => round((float) $wedding->total_budget * (float) $template['share'], 2),
                'sort_order' => $index + 1,
            ],
        );
    }

    private function notifyIfOverBudget(
        Wedding $wedding,
        ?User $user,
        string $reference,
        string $vendorName,
        float $bookingAmount,
    ): void {
        $totalBudget = round((float) $wedding->total_budget, 2);
        if ($totalBudget <= 0) {
            return;
        }

        $committed = round((float) $wedding->budgetExpenses()->sum('amount'), 2);
        if ($committed <= $totalBudget) {
            return;
        }

        $recipient = $user ?: $wedding->user;
        if (! $recipient) {
            return;
        }

        $alreadyUnread = $recipient->notifications()
            ->whereNull('read_at')
            ->where('type', BudgetLimitExceeded::class)
            ->where('data->reference', $reference)
            ->where('data->wedding_id', $wedding->id)
            ->exists();

        if ($alreadyUnread) {
            return;
        }

        $recipient->notify(new BudgetLimitExceeded(
            wedding: $wedding,
            reference: $reference,
            vendorName: $vendorName,
            bookingAmount: $bookingAmount,
            committedTotal: $committed,
            totalBudget: $totalBudget,
            overBudgetBy: round($committed - $totalBudget, 2),
        ));
    }
}
