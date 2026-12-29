<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingPayment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorPackage;
use App\Models\VendorUnavailableDate;
use App\Models\Wedding;
use App\Notifications\BookingUpdatedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;

class BookingService
{
    private readonly WeddingBudgetSyncService $budgetSync;

    public function __construct(?WeddingBudgetSyncService $budgetSync = null)
    {
        $this->budgetSync = $budgetSync ?? app(WeddingBudgetSyncService::class);
    }
    /**
     * Create a new booking request in pending_approval status using server-side pricing.
     *
     * @param  array<string, mixed>  $data
     */
    public function createRequest(
        User $couple,
        Vendor $vendor,
        ?VendorPackage $package,
        ?Wedding $wedding,
        array $data,
    ): Booking {
        $eventDate = (string) $data['event_date'];
        $dateBlocked = VendorUnavailableDate::query()
            ->where('vendor_id', $vendor->id)
            ->whereDate('date', $eventDate)
            ->exists();

        if ($dateBlocked) {
            throw new DomainException('This vendor is already booked or unavailable on the selected date.');
        }

        // Resolve package snapshot strictly from DB (or vendor starting price if vendor has no packages)
        if ($package !== null) {
            $packageName = (string) $package->name;
            $packagePrice = round((float) $package->price, 2);
        } else {
            $packageName = 'Standard '.($vendor->category_label ?: 'Wedding').' Package';
            $packagePrice = round((float) ($vendor->starting_price ?? 0), 2);
        }

        // Recompute add-ons strictly from server whitelist
        $selectedAddonKeys = array_values(array_unique(array_filter(
            is_array($data['addons'] ?? null) ? $data['addons'] : [],
            'is_string',
        )));
        $addons = [];
        $addonsTotal = 0.0;

        foreach ($selectedAddonKeys as $key) {
            if (isset(Booking::ADDONS[$key])) {
                $def = Booking::ADDONS[$key];
                $addons[] = [
                    'key' => $def['key'],
                    'name' => $def['name'],
                    'price' => $def['price'],
                ];
                $addonsTotal += $def['price'];
            }
        }

        $totalAmount = round($packagePrice + $addonsTotal, 2);
        $depositAmount = round($totalAmount * 0.20, 2);
        $balanceAmount = round($totalAmount - $depositAmount, 2);

        return DB::transaction(function () use (
            $couple,
            $vendor,
            $package,
            $wedding,
            $data,
            $packageName,
            $packagePrice,
            $addons,
            $addonsTotal,
            $totalAmount,
            $depositAmount,
            $balanceAmount,
            $eventDate,
        ): Booking {
            $booking = Booking::create([
                'reference_code' => $this->nextReference('WS-BK', 'bookings', 'reference_code'),
                'user_id' => $couple->id,
                'wedding_id' => $wedding?->id,
                'vendor_id' => $vendor->id,
                'vendor_package_id' => $package?->id,
                'vendor_name_snapshot' => (string) $vendor->business_name,
                'vendor_category_snapshot' => (string) ($vendor->category_label ?: $vendor->category),
                'package_name_snapshot' => $packageName,
                'package_price_snapshot' => $packagePrice,
                'addons' => $addons,
                'event_date' => $eventDate,
                'event_name' => trim((string) $data['event_name']),
                'event_time' => $this->nullableTrim($data['event_time'] ?? null),
                'venue_name' => trim((string) $data['venue_name']),
                'guest_count' => isset($data['guest_count']) ? (int) $data['guest_count'] : null,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_email' => trim((string) $data['customer_email']),
                'customer_phone' => trim((string) $data['customer_phone']),
                'notes' => $this->nullableTrim($data['notes'] ?? null),
                'addons_total' => $addonsTotal,
                'total_amount' => $totalAmount,
                'deposit_amount' => $depositAmount,
                'balance_amount' => $balanceAmount,
                'currency' => $wedding?->currency ?: 'LKR',
                'status' => Booking::STATUS_PENDING_APPROVAL,
                'payment_status' => Booking::PAYMENT_UNPAID,
            ]);

            $this->recordHistory(
                $booking,
                $couple,
                'couple',
                null,
                Booking::STATUS_PENDING_APPROVAL,
                'Booking request submitted. No payment taken at this stage.',
            );

            $vendorOwner = $vendor->user;
            if ($vendorOwner) {
                $vendorOwner->notify(new BookingUpdatedNotification(
                    $booking,
                    'New booking request: '.$booking->reference_code,
                    $booking->customer_name.' requested '.$booking->package_name_snapshot.' for '.$booking->event_date->format('M j, Y').'.',
                    'gold',
                    'Pending Approval',
                    route('vendor.dashboard').'#vendor-booking-requests',
                    'Review Request',
                ));
            }

            return $booking;
        });
    }

    /**
     * Vendor accepts a pending booking request, unlocking deposit payment for the couple.
     */
    public function accept(Booking $booking, User $vendorOwner): Booking
    {
        return DB::transaction(function () use ($booking, $vendorOwner): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->canBeDecidedByVendor()) {
                throw new DomainException('Only pending booking requests can be accepted.');
            }

            $from = $locked->status;
            $locked->update([
                'status' => Booking::STATUS_ACCEPTED,
                'rejection_reason' => null,
                'responded_at' => now(),
                'customer_notice_read_at' => null,
            ]);

            $this->recordHistory(
                $locked,
                $vendorOwner,
                'vendor',
                $from,
                Booking::STATUS_ACCEPTED,
                'Vendor accepted request. 20% deposit payment is now available.',
            );

            $locked->user?->notify(new BookingUpdatedNotification(
                $locked,
                'Booking accepted: '.$locked->vendor_name_snapshot,
                'Your request '.$locked->reference_code.' was accepted. You can now record your 20% reservation deposit.',
                'green',
                'Accepted',
                route('workspace.bookings.checkout', ['ref' => $locked->reference_code]),
                'Pay Deposit',
            ));

            $fresh = $locked->fresh();
            $this->budgetSync->syncBooking($fresh);

            return $fresh;
        });
    }

    /**
     * Vendor rejects a pending booking request with a mandatory reason.
     */
    public function reject(Booking $booking, User $vendorOwner, string $reason): Booking
    {
        return DB::transaction(function () use ($booking, $vendorOwner, $reason): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->canBeDecidedByVendor()) {
                throw new DomainException('Only pending booking requests can be rejected.');
            }

            $from = $locked->status;
            $cleanReason = trim($reason);
            $locked->update([
                'status' => Booking::STATUS_REJECTED,
                'rejection_reason' => $cleanReason,
                'responded_at' => now(),
                'customer_notice_read_at' => null,
            ]);

            $this->recordHistory(
                $locked,
                $vendorOwner,
                'vendor',
                $from,
                Booking::STATUS_REJECTED,
                'Vendor rejected request: '.$cleanReason,
            );

            $locked->user?->notify(new BookingUpdatedNotification(
                $locked,
                'Booking declined: '.$locked->vendor_name_snapshot,
                'Request '.$locked->reference_code.' was declined. Reason: '.$cleanReason,
                'red',
                'Rejected',
                route('workspace.bookings.index'),
                'View Details',
            ));

            $fresh = $locked->fresh();
            $this->budgetSync->syncBooking($fresh);

            return $fresh;
        });
    }

    /**
     * Atomically record the single 20% reservation deposit for an accepted booking.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordDepositPayment(Booking $booking, User $couple, array $data): BookingPayment
    {
        return DB::transaction(function () use ($booking, $couple, $data): BookingPayment {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->payment_status === Booking::PAYMENT_DEPOSIT_PAID || $locked->depositPayment()->exists()) {
                throw new DomainException('Deposit has already been recorded for this booking.');
            }

            if ($locked->status === Booking::STATUS_PENDING_APPROVAL) {
                throw new DomainException('Payment is not available until the vendor accepts this request.');
            }

            if (in_array($locked->status, [Booking::STATUS_REJECTED, Booking::STATUS_CANCELLED], true)) {
                throw new DomainException('Payment cannot be made for a rejected or cancelled booking.');
            }

            if (! $locked->canBePaid()) {
                throw new DomainException('This booking is not eligible for deposit payment.');
            }

            $now = now();
            $payment = BookingPayment::create([
                'booking_id' => $locked->id,
                'user_id' => $couple->id,
                'transaction_reference' => $this->nextReference('WS-TXN', 'booking_payments', 'transaction_reference'),
                'invoice_number' => $this->nextReference('WS-INV', 'booking_payments', 'invoice_number'),
                'payment_type' => BookingPayment::TYPE_DEPOSIT,
                'method' => (string) $data['method'],
                'amount' => $locked->deposit_amount,
                'currency' => $locked->currency ?: 'LKR',
                'payer_name' => trim((string) $data['payer_name']),
                'payer_email' => trim((string) $data['payer_email']),
                'payer_phone' => trim((string) $data['payer_phone']),
                'payer_city' => $this->nullableTrim($data['payer_city'] ?? null),
                'payer_reference' => $this->nullableTrim($data['payer_reference'] ?? null),
                'status' => BookingPayment::STATUS_RECORDED,
                'terms_accepted_at' => $now,
                'paid_at' => $now,
            ]);

            $from = $locked->status;
            $locked->update([
                'status' => Booking::STATUS_DEPOSIT_PAID,
                'payment_status' => Booking::PAYMENT_DEPOSIT_PAID,
                'customer_notice_read_at' => $now,
            ]);

            $this->recordHistory(
                $locked,
                $couple,
                'couple',
                $from,
                Booking::STATUS_DEPOSIT_PAID,
                'Deposit recorded ('.$payment->transaction_reference.' / '.$payment->invoice_number.'). Core demo record — no gateway charge.',
            );

            // Lock date on vendor calendar when deposit is recorded
            $this->lockVendorDate(
                $locked->vendor_id,
                $locked->event_date->toDateString(),
                'Confirmed booking ('.$locked->reference_code.')',
            );

            $vendorOwner = $locked->vendor?->user;
            if ($vendorOwner) {
                $vendorOwner->notify(new BookingUpdatedNotification(
                    $locked,
                    'Deposit recorded: '.$locked->reference_code,
                    $locked->customer_name.' recorded the 20% deposit ('.$payment->transaction_reference.'). You can now confirm this booking.',
                    'green',
                    'Deposit Paid',
                    route('vendor.dashboard').'#vendor-booking-requests',
                    'Confirm Booking',
                ));
            }

            $this->budgetSync->syncBooking($locked->fresh());

            return $payment;
        });
    }

    /**
     * Vendor confirms a deposit-paid booking.
     */
    public function confirm(Booking $booking, User $vendorOwner): Booking
    {
        return DB::transaction(function () use ($booking, $vendorOwner): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->canBeConfirmedByVendor()) {
                throw new DomainException('Only deposit-paid bookings can be marked as confirmed.');
            }

            $from = $locked->status;
            $locked->update([
                'status' => Booking::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'customer_notice_read_at' => null,
            ]);

            $this->recordHistory(
                $locked,
                $vendorOwner,
                'vendor',
                $from,
                Booking::STATUS_CONFIRMED,
                'Vendor confirmed booking after deposit record.',
            );

            $this->lockVendorDate(
                $locked->vendor_id,
                $locked->event_date->toDateString(),
                'Confirmed booking ('.$locked->reference_code.')',
            );

            $locked->user?->notify(new BookingUpdatedNotification(
                $locked,
                'Booking confirmed: '.$locked->vendor_name_snapshot,
                'Booking '.$locked->reference_code.' is now confirmed for '.$locked->event_date->format('M j, Y').'.',
                'green',
                'Confirmed',
                route('workspace.bookings.index'),
                'View Booking',
            ));

            $fresh = $locked->fresh();
            $this->budgetSync->syncBooking($fresh);

            return $fresh;
        });
    }

    /**
     * Couple cancels their own pending booking request before any vendor approval or payment.
     */
    public function cancel(Booking $booking, User $couple): Booking
    {
        return DB::transaction(function () use ($booking, $couple): Booking {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $locked->canBeCancelledByCouple()) {
                throw new DomainException('Only pending unpaid booking requests can be cancelled.');
            }

            $from = $locked->status;
            $locked->update([
                'status' => Booking::STATUS_CANCELLED,
                'customer_notice_read_at' => now(),
            ]);

            $this->recordHistory(
                $locked,
                $couple,
                'couple',
                $from,
                Booking::STATUS_CANCELLED,
                'Booking request cancelled by couple.',
            );

            $fresh = $locked->fresh();
            $this->budgetSync->syncBooking($fresh);

            return $fresh;
        });
    }

    private function lockVendorDate(int $vendorId, string $date, string $reason): void
    {
        $exists = VendorUnavailableDate::query()
            ->where('vendor_id', $vendorId)
            ->whereDate('date', $date)
            ->exists();

        if (! $exists) {
            VendorUnavailableDate::create([
                'vendor_id' => $vendorId,
                'date' => $date,
                'reason' => $reason,
            ]);
        }
    }

    private function recordHistory(
        Booking $booking,
        ?User $actor,
        string $role,
        ?string $fromStatus,
        string $toStatus,
        ?string $note = null,
    ): void {
        $booking->statusHistories()->create([
            'actor_id' => $actor?->id,
            'actor_role' => $role,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'note' => $note,
            'created_at' => now(),
        ]);
    }

    private function nextReference(string $prefix, string $table, string $column): string
    {
        $year = now()->format('Y');
        $pattern = sprintf('%s-%s-%%', $prefix, $year);
        $count = DB::table($table)->where($column, 'like', $pattern)->count();
        $seq = $count + 1;

        do {
            $candidate = sprintf('%s-%s-%04d', $prefix, $year, $seq);
            $exists = DB::table($table)->where($column, $candidate)->exists();
            $seq++;
        } while ($exists);

        return $candidate;
    }

    private function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
