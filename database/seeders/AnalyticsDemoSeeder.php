<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorCategory;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Controlled demonstration business-data seeder for Admin Analytics.
 *
 * Writes ordinary rows into the existing authoritative workflow tables
 * (bookings, booking_payments, vendor_inquiries, vendor_payouts) so Analytics
 * comes alive without seeding any dashboard output or adding a demo branch to
 * analytics queries. Every created record carries a deterministic
 * `WS-AN-DEMO-*` reference and the batch marker `analytics-demo-v1` in its
 * notes/message so it remains traceable.
 *
 * Strictly additive, non-destructive and repeatable:
 * - existing records are never updated or deleted;
 * - each deterministic record is skipped when its reference already exists;
 * - each booking plan is written in one transaction for relational integrity.
 *
 * Usage (dedicated seeder only, after tests):
 *   php artisan db:seed --class=AnalyticsDemoSeeder
 */
class AnalyticsDemoSeeder extends Seeder
{
    public const BATCH = 'analytics-demo-v1';

    public const REF_PREFIX = 'WS-AN-DEMO-';

    private int $created = 0;

    private int $skipped = 0;

    public function run(): void
    {
        $now = now();
        $couple = $this->resolveCouple($now);
        $vendors = $this->resolveVendors();

        if ($vendors->isEmpty()) {
            return;
        }

        foreach ($this->plans($now, $vendors->count()) as $index => $plan) {
            $vendor = $vendors[$index % $vendors->count()];

            DB::transaction(function () use ($couple, $vendor, $plan, $now): void {
                $this->seedPlan($couple, $vendor, $plan, $now);
            });
        }

        $this->command?->info(sprintf(
            'AnalyticsDemoSeeder (%s): %d record(s) created, %d existing record(s) skipped.',
            self::BATCH,
            $this->created,
            $this->skipped,
        ));
    }

    private function resolveCouple($now): User
    {
        $existing = User::query()
            ->where('role', 'couple')
            ->orderBy('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $couple = User::query()->firstOrCreate(
            ['email' => 'analytics.demo.couple@weddingsphere.lk'],
            [
                'name' => 'Analytics Demo Couple',
                'password' => Hash::make(Str::random(40)),
                'role' => 'couple',
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
                'phone' => '+94 77 000 0101',
                'email_verified_at' => $now,
            ]
        );

        if ($couple->wasRecentlyCreated) {
            $this->created++;
        } else {
            $this->skipped++;
        }

        return $couple;
    }

    /**
     * Prefer existing approved vendors so controlled analytics data attaches to
     * real storefronts. Round-robin across stored locations so province and
     * district breakdowns are meaningfully covered when available.
     *
     * @return Collection<int, Vendor>
     */
    private function resolveVendors(): Collection
    {
        $approved = Vendor::query()
            ->approved()
            ->orderBy('id')
            ->get();

        if ($approved->isEmpty()) {
            $approved = $this->createFallbackVendors();
        }

        if ($approved->isEmpty()) {
            return $approved;
        }

        $buckets = $approved->groupBy(
            static fn (Vendor $vendor): string => strtolower(trim((string) $vendor->location))
        );

        $selected = [];
        $positions = array_fill_keys($buckets->keys()->all(), 0);
        $target = min(14, $approved->count());

        while (count($selected) < $target) {
            $added = false;

            foreach ($buckets as $location => $group) {
                $position = $positions[$location];

                if (! isset($group[$position])) {
                    continue;
                }

                $selected[] = $group[$position];
                $positions[$location] = $position + 1;
                $added = true;

                if (count($selected) >= $target) {
                    break;
                }
            }

            if (! $added) {
                break;
            }
        }

        return collect($selected);
    }

    /**
     * @return Collection<int, Vendor>
     */
    private function createFallbackVendors(): Collection
    {
        $owner = User::query()->firstOrCreate(
            ['email' => 'analytics.demo.vendor@weddingsphere.lk'],
            [
                'name' => 'Analytics Demo Vendor',
                'password' => Hash::make(Str::random(40)),
                'role' => 'vendor',
                'account_status' => User::ACCOUNT_STATUS_ACTIVE,
                'phone' => '+94 77 000 0102',
                'email_verified_at' => now(),
            ]
        );

        if ($owner->wasRecentlyCreated) {
            $this->created++;
        } else {
            $this->skipped++;
        }

        $definitions = [
            ['slug' => 'analytics-demo-colombo-venues', 'name' => 'Colombo Celebration Venues', 'category' => 'wedding-halls', 'location' => 'colombo', 'price' => 420000],
            ['slug' => 'analytics-demo-kandy-photography', 'name' => 'Kandyan Frame Photography', 'category' => 'photography', 'location' => 'kandy', 'price' => 185000],
            ['slug' => 'analytics-demo-galle-catering', 'name' => 'Southern Coast Caterers', 'category' => 'catering', 'location' => 'galle', 'price' => 240000],
            ['slug' => 'analytics-demo-jaffna-florals', 'name' => 'Northern Bloom Florals', 'category' => 'floral-decorations', 'location' => 'jaffna', 'price' => 150000],
        ];

        $typeMap = [];
        foreach (Vendor::CLASSIFICATIONS as $type => $group) {
            foreach (array_keys($group['categories']) as $slug) {
                $typeMap[$slug] = $type;
            }
        }

        $vendors = collect();

        foreach ($definitions as $definition) {
            $vendor = Vendor::query()->firstOrCreate(
                ['slug' => $definition['slug']],
                [
                    'user_id' => $owner->id,
                    'business_name' => $definition['name'],
                    'vendor_type' => $typeMap[$definition['category']] ?? 'portfolio',
                    'category' => $definition['category'],
                    'location' => $definition['location'],
                    'island_wide' => false,
                    'description' => 'Controlled analytics demonstration storefront ('.self::BATCH.').',
                    'starting_price' => $definition['price'],
                    'price_note' => 'Starting package',
                    'highlights' => [],
                    'contact_phone' => '+94 77 000 0102',
                    'contact_email' => 'analytics.demo.vendor@weddingsphere.lk',
                    'verification_status' => 'approved',
                    'activation_status' => 'active',
                    'activated_at' => now(),
                    'is_featured' => false,
                ]
            );

            if ($vendor->wasRecentlyCreated) {
                $this->created++;
            } else {
                $this->skipped++;
            }

            $vendors->push($vendor);
        }

        return $vendors;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function plans($now, int $vendorCount): array
    {
        $statuses = [
            'confirmed',
            'confirmed',
            'confirmed',
            'cancelled',
            'confirmed',
            'confirmed',
            'rejected',
            'confirmed',
            'deposit_paid',
            'accepted',
            'pending_approval',
            'pending_approval',
            'confirmed',
            'confirmed',
        ];

        $monthsAgo = [11, 10, 9, 8, 7, 6, 5, 4, 3, 2, 1, 0, 0, 0];
        $withPayout = [true, true, true, false, true, true, false, true, false, false, false, false, false, false];
        $sharedFutureDate = $now->copy()->addDays(45)->toDateString();
        $pastEventStatuses = ['confirmed'];

        $plans = [];
        $currentIndex = 0;
        $total = count($statuses);

        for ($i = 0; $i < $total; $i++) {
            $seq = $i + 1;
            $monthOffset = $monthsAgo[$i];
            $status = $statuses[$i];

            if ($monthOffset === 0) {
                $createdAt = $now->copy()->subMinutes(30 + $currentIndex);
                $monthStart = $now->copy()->startOfMonth();
                if ($createdAt->lt($monthStart)) {
                    $createdAt = $monthStart->copy();
                }
                $actionAt = $now->copy();
                $currentIndex++;
            } else {
                $createdAt = $now->copy()
                    ->startOfMonth()
                    ->subMonths($monthOffset)
                    ->addDays(14)
                    ->setTime(10, 30);
                $actionAt = $createdAt->copy()->addDay();
            }

            if ($monthOffset >= 4 && in_array($status, $pastEventStatuses, true)) {
                $eventDate = $createdAt->copy()->addDays(40)->toDateString();
            } elseif ($status === 'cancelled') {
                $eventDate = $createdAt->copy()->addDays(90)->toDateString();
            } elseif ($status === 'rejected') {
                $eventDate = $createdAt->copy()->addDays(60)->toDateString();
            } elseif ($monthOffset === 3 && $status === 'deposit_paid') {
                $eventDate = $now->copy()->addDays(21)->toDateString();
            } elseif ($monthOffset === 2) {
                $eventDate = $now->copy()->addDays(60)->toDateString();
            } elseif ($monthOffset === 1) {
                $eventDate = $now->copy()->addDays(70)->toDateString();
            } else {
                $eventDate = $sharedFutureDate;
            }

            $plans[] = [
                'seq' => $seq,
                'vendor_index' => $i % max(1, $vendorCount),
                'created_at' => $createdAt,
                'action_at' => $actionAt,
                'event_date' => $eventDate,
                'status' => $status,
                'payout' => (bool) $withPayout[$i],
                'factor' => 0.9 + (($i % 5) * 0.08),
            ];
        }

        return $plans;
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function seedPlan(User $couple, Vendor $vendor, array $plan, $now): void
    {
        $seq = (int) $plan['seq'];
        $seqLabel = sprintf('%02d', $seq);
        $createdAt = $plan['created_at'];
        $actionAt = $plan['action_at'];
        $status = (string) $plan['status'];
        $isPaidStatus = in_array($status, [Booking::STATUS_CONFIRMED, Booking::STATUS_DEPOSIT_PAID], true);
        $isDeclined = in_array($status, [Booking::STATUS_CANCELLED, Booking::STATUS_REJECTED], true);

        $weddingId = $couple->weddings()->orderBy('id')->value('id');
        $categoryLabel = VendorCategory::labelFor($vendor->category);
        $total = round(max(45000, (float) $vendor->starting_price) * (float) $plan['factor'], 2);
        $deposit = round($total * 0.20, 2);
        $balance = round($total - $deposit, 2);
        $eventDate = (string) $plan['event_date'];

        $bookingRef = self::REF_PREFIX.'BK-'.$seqLabel;
        $bookingAttributes = [
            'user_id' => $couple->id,
            'wedding_id' => $weddingId,
            'vendor_id' => $vendor->id,
            'vendor_package_id' => null,
            'vendor_name_snapshot' => $vendor->business_name,
            'vendor_category_snapshot' => $categoryLabel,
            'package_name_snapshot' => 'Signature Celebration Package '.$seqLabel,
            'package_price_snapshot' => $total,
            'addons' => [],
            'event_date' => $eventDate,
            'event_name' => 'Poruwa Ceremony & Reception',
            'event_time' => '10:00 AM',
            'venue_name' => ($vendor->location_label ?: 'Sri Lanka').' celebration venue',
            'guest_count' => 120 + ($seq * 5),
            'customer_name' => $couple->name,
            'customer_email' => $couple->email,
            'customer_phone' => $couple->phone ?: '+94 77 000 0101',
            'notes' => 'Controlled demonstration record · batch '.self::BATCH.' · seq '.$seqLabel,
            'addons_total' => 0,
            'total_amount' => $total,
            'deposit_amount' => $deposit,
            'balance_amount' => $balance,
            'currency' => 'LKR',
            'status' => $status,
            'payment_status' => $isPaidStatus ? Booking::PAYMENT_DEPOSIT_PAID : Booking::PAYMENT_UNPAID,
            'rejection_reason' => $status === Booking::STATUS_REJECTED ? 'Vendor unavailable for the requested date.' : null,
            'responded_at' => in_array($status, [Booking::STATUS_ACCEPTED, Booking::STATUS_REJECTED, Booking::STATUS_DEPOSIT_PAID, Booking::STATUS_CONFIRMED], true)
                ? $actionAt
                : null,
            'confirmed_at' => $status === Booking::STATUS_CONFIRMED ? $actionAt : null,
            'customer_notice_read_at' => $actionAt,
        ];

        $booking = Booking::query()->firstOrCreate(
            ['reference_code' => $bookingRef],
            $bookingAttributes
        );
        $booking = $this->persistCreatedTimestamps($booking, $createdAt);
        $this->track($booking->wasRecentlyCreated);

        $inquiryRef = self::REF_PREFIX.'INQ-'.$seqLabel;
        $inquiryStatus = $isDeclined
            ? 'declined'
            : ($isPaidStatus ? 'confirmed' : 'new');
        $inquiryEscrow = $plan['payout']
            ? VendorInquiry::ESCROW_RELEASED
            : ($isPaidStatus ? VendorInquiry::ESCROW_DEPOSIT_HELD : ($isDeclined ? VendorInquiry::ESCROW_REFUNDED : VendorInquiry::ESCROW_AWAITING_DEPOSIT));

        $inquiry = VendorInquiry::query()->firstOrCreate(
            ['reference_code' => $inquiryRef],
            [
                'vendor_id' => $vendor->id,
                'user_id' => $couple->id,
                'wedding_id' => $weddingId,
                'couple_name' => $couple->name,
                'email' => $couple->email,
                'phone' => $couple->phone ?: '+94 77 000 0101',
                'wedding_date' => $eventDate,
                'event_venue' => ($vendor->location_label ?: 'Sri Lanka').' celebration venue',
                'package_tier' => 'signature',
                'package_name' => 'Signature Celebration Package '.$seqLabel,
                'package_price' => $total,
                'deposit_amount' => $deposit,
                'message' => 'Controlled demonstration inquiry · batch '.self::BATCH.' · seq '.$seqLabel,
                'status' => $inquiryStatus,
                'escrow_status' => $inquiryEscrow,
                'responded_at' => $inquiryStatus === 'new' ? null : $actionAt,
            ]
        );
        $inquiry = $this->persistCreatedTimestamps($inquiry, $createdAt);
        $this->track($inquiry->wasRecentlyCreated);

        if ($isPaidStatus) {
            $paymentRef = self::REF_PREFIX.'TXN-'.$seqLabel;
            $invoiceRef = self::REF_PREFIX.'INV-'.$seqLabel;

            $payment = BookingPayment::query()->firstOrCreate(
                ['transaction_reference' => $paymentRef],
                [
                    'booking_id' => $booking->id,
                    'user_id' => $couple->id,
                    'invoice_number' => $invoiceRef,
                    'payment_type' => BookingPayment::TYPE_DEPOSIT,
                    'method' => 'bank_transfer',
                    'amount' => $deposit,
                    'currency' => 'LKR',
                    'payer_name' => $couple->name,
                    'payer_email' => $couple->email,
                    'payer_phone' => $couple->phone ?: '+94 77 000 0101',
                    'payer_city' => 'Colombo',
                    'payer_reference' => 'AN-DEMO-'.$seqLabel,
                    'status' => BookingPayment::STATUS_RECORDED,
                    'terms_accepted_at' => $actionAt,
                    'paid_at' => $actionAt,
                ]
            );
            $payment = $this->persistCreatedTimestamps($payment, $createdAt);
            $this->track($payment->wasRecentlyCreated);
        }

        if ($plan['payout']) {
            $payoutRef = self::REF_PREFIX.'PAY-'.$seqLabel;
            $account = VendorPayoutAccount::query()->where('vendor_id', $vendor->id)->first();
            $feeRate = $account !== null ? (float) $account->commission_rate : 5.00;
            $platformFee = round($total * ($feeRate / 100), 2);
            $net = round($total - $platformFee, 2);
            $transferredAt = $createdAt->copy()->addDays(40)->addDays(5)->setTime(11, 0);
            if ($transferredAt->gt($now)) {
                $transferredAt = $now->copy();
            }

            $payout = VendorPayout::query()->firstOrCreate(
                ['payout_reference' => $payoutRef],
                [
                    'vendor_id' => $vendor->id,
                    'vendor_inquiry_id' => $inquiry->id,
                    'couple_name' => $couple->name,
                    'gross_amount' => $total,
                    'platform_fee' => $platformFee,
                    'net_amount' => $net,
                    'bank_name' => $account?->bank_name ?? 'Commercial Bank of Ceylon',
                    'account_mask' => $account?->maskedAccountNumber() ?? '•••• 0000',
                    'status' => VendorPayout::STATUS_SETTLED,
                    'transferred_at' => $transferredAt,
                    'notes' => 'Controlled demonstration payout · batch '.self::BATCH.' · seq '.$seqLabel,
                ]
            );
            $payout = $this->persistCreatedTimestamps($payout, $transferredAt);
            $this->track($payout->wasRecentlyCreated);
        }
    }

    private function persistCreatedTimestamps($model, $timestamp)
    {
        if ($model->wasRecentlyCreated) {
            $model->forceFill([
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->saveQuietly();
        }

        return $model;
    }

    private function track(bool $created): void
    {
        if ($created) {
            $this->created++;
        } else {
            $this->skipped++;
        }
    }
}
