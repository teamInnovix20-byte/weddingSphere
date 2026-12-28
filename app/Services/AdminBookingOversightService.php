<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingOversight;
use App\Models\BookingOversightNote;
use App\Models\User;
use App\Notifications\BookingUpdatedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Authoritative service for private Admin booking oversight actions.
 *
 * Keeps teammate-owned BookingService untouched while enforcing row locking,
 * transactional consistency, private note separation, notifications on safe
 * cancellations, and AuditLogger hash-chain recording.
 */
class AdminBookingOversightService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Raise (or update) an administrative oversight flag without changing the
     * booking's authoritative workflow status.
     */
    public function flag(Booking $booking, User $admin, string $category, string $reason): BookingOversight
    {
        if (! array_key_exists($category, BookingOversight::FLAG_CATEGORIES)) {
            throw ValidationException::withMessages([
                'flag_category' => 'Please choose a valid oversight flag category.',
            ]);
        }

        $cleanReason = trim($reason);

        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'flag_reason' => 'Please provide a meaningful flag reason (at least 5 characters).',
            ]);
        }

        return DB::transaction(function () use ($booking, $admin, $category, $cleanReason): BookingOversight {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $existing = BookingOversight::query()
                ->where('booking_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($existing !== null && $existing->is_flagged) {
                throw ValidationException::withMessages([
                    'flag' => 'This booking already has an active oversight flag. Resolve the existing flag before raising a new one.',
                ]);
            }

            $oversight = BookingOversight::query()->updateOrCreate(
                ['booking_id' => $locked->id],
                [
                    'is_flagged' => true,
                    'flag_category' => $category,
                    'flag_reason' => $cleanReason,
                    'flagged_by' => $admin->id,
                    'flagged_at' => now(),
                    'resolved_by' => null,
                    'resolved_at' => null,
                    'resolution_note' => null,
                ],
            );

            BookingOversightNote::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $admin->id,
                'type' => BookingOversightNote::TYPE_FLAG_RAISED,
                'flag_category' => $category,
                'body' => $cleanReason,
                'created_at' => now(),
            ]);

            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'high',
                'action' => 'booking.flagged',
                'title' => 'Booking flagged for oversight: '.$locked->reference_code,
                'summary' => 'Flag category: '.$oversight->flagCategoryLabel(),
                'subject_type' => Booking::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->reference_code,
                'metadata' => [
                    'booking_id' => $locked->id,
                    'reference_code' => $locked->reference_code,
                    'booking_status' => $locked->status,
                    'payment_status' => $locked->payment_status,
                    'flag_category' => $category,
                ],
            ], $admin);

            return $oversight->fresh(['flaggedBy:id,name', 'resolvedBy:id,name']);
        });
    }

    /**
     * Resolve an active oversight flag while preserving the original flag
     * metadata and appending a historical oversight log entry.
     */
    public function resolveFlag(Booking $booking, User $admin, string $resolutionNote): BookingOversight
    {
        $cleanNote = trim($resolutionNote);

        if (mb_strlen($cleanNote) < 5) {
            throw ValidationException::withMessages([
                'resolution_note' => 'Please provide a resolution note (at least 5 characters).',
            ]);
        }

        return DB::transaction(function () use ($booking, $admin, $cleanNote): BookingOversight {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $oversight = BookingOversight::query()
                ->where('booking_id', $locked->id)
                ->lockForUpdate()
                ->first();

            if ($oversight === null || ! $oversight->is_flagged) {
                throw ValidationException::withMessages([
                    'flag' => 'This booking does not currently have an active oversight flag.',
                ]);
            }

            $oversight->update([
                'is_flagged' => false,
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
                'resolution_note' => $cleanNote,
            ]);

            BookingOversightNote::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $admin->id,
                'type' => BookingOversightNote::TYPE_FLAG_RESOLVED,
                'flag_category' => $oversight->flag_category,
                'body' => $cleanNote,
                'created_at' => now(),
            ]);

            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'info',
                'action' => 'booking.flag_resolved',
                'title' => 'Booking oversight flag resolved: '.$locked->reference_code,
                'summary' => 'Resolved flag category: '.$oversight->flagCategoryLabel(),
                'subject_type' => Booking::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->reference_code,
                'metadata' => [
                    'booking_id' => $locked->id,
                    'reference_code' => $locked->reference_code,
                    'booking_status' => $locked->status,
                    'payment_status' => $locked->payment_status,
                    'flag_category' => $oversight->flag_category,
                ],
            ], $admin);

            return $oversight->fresh(['flaggedBy:id,name', 'resolvedBy:id,name']);
        });
    }

    /**
     * Append a private internal oversight note visible only to Administrators.
     */
    public function addNote(Booking $booking, User $admin, string $body): BookingOversightNote
    {
        $cleanBody = trim($body);

        if (mb_strlen($cleanBody) < 3) {
            throw ValidationException::withMessages([
                'body' => 'Please enter an oversight note (at least 3 characters).',
            ]);
        }

        return DB::transaction(function () use ($booking, $admin, $cleanBody): BookingOversightNote {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $note = BookingOversightNote::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $admin->id,
                'type' => BookingOversightNote::TYPE_NOTE,
                'flag_category' => null,
                'body' => $cleanBody,
                'created_at' => now(),
            ]);

            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'info',
                'action' => 'booking.oversight_note_added',
                'title' => 'Private oversight note added: '.$locked->reference_code,
                'summary' => 'Internal note recorded in Admin booking oversight log.',
                'subject_type' => Booking::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->reference_code,
                'metadata' => [
                    'booking_id' => $locked->id,
                    'reference_code' => $locked->reference_code,
                    'note_id' => $note->id,
                    'booking_status' => $locked->status,
                ],
            ], $admin);

            return $note;
        });
    }

    /**
     * Cancel an unpaid booking that is still pending vendor approval or
     * awaiting deposit. Rejects deposit-paid, confirmed, rejected, or already
     * cancelled bookings.
     */
    public function cancelUnpaid(Booking $booking, User $admin, string $reason): Booking
    {
        $cleanReason = trim($reason);

        if (mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'reason' => 'Cancellation reason must be at least 5 characters.',
            ]);
        }

        if (mb_strlen($cleanReason) > 500) {
            throw ValidationException::withMessages([
                'reason' => 'Cancellation reason may not exceed 500 characters.',
            ]);
        }

        return DB::transaction(function () use ($booking, $admin, $cleanReason): Booking {
            $locked = Booking::query()
                ->with(['user', 'vendor.user'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            $eligibleStatuses = [
                Booking::STATUS_PENDING_APPROVAL,
                Booking::STATUS_ACCEPTED,
            ];

            if (! in_array($locked->status, $eligibleStatuses, true)
                || $locked->payment_status !== Booking::PAYMENT_UNPAID
                || $locked->depositPayment()->exists()) {
                throw ValidationException::withMessages([
                    'cancellation' => 'Only unpaid bookings in Pending Approval or Accepted (Awaiting Deposit) status can be cancelled by an Administrator.',
                ]);
            }

            $fromStatus = $locked->status;

            $locked->update([
                'status' => Booking::STATUS_CANCELLED,
            ]);

            $locked->statusHistories()->create([
                'actor_id' => $admin->id,
                'actor_role' => 'admin',
                'from_status' => $fromStatus,
                'to_status' => Booking::STATUS_CANCELLED,
                'note' => 'Booking cancelled by Administrator: '.$cleanReason,
                'created_at' => now(),
            ]);

            BookingOversightNote::query()->create([
                'booking_id' => $locked->id,
                'admin_id' => $admin->id,
                'type' => BookingOversightNote::TYPE_CANCELLED,
                'flag_category' => null,
                'body' => 'Cancelled unpaid booking from '.$fromStatus.' status: '.$cleanReason,
                'created_at' => now(),
            ]);

            $locked->user?->notify(new BookingUpdatedNotification(
                $locked,
                'Booking cancelled: '.$locked->reference_code,
                'Your unpaid booking request '.$locked->reference_code.' for '.$locked->vendor_name_snapshot.' was cancelled by WeddingSphere Administration. Reason: '.$cleanReason,
                'red',
                'Cancelled',
                route('workspace.bookings.index'),
                'View Bookings',
            ));

            $locked->vendor?->user?->notify(new BookingUpdatedNotification(
                $locked,
                'Booking cancelled: '.$locked->reference_code,
                'Unpaid booking request '.$locked->reference_code.' from '.$locked->customer_name.' was cancelled by WeddingSphere Administration. Reason: '.$cleanReason,
                'red',
                'Cancelled',
                route('vendor.dashboard').'#vendor-booking-requests',
                'View Requests',
            ));

            $this->auditLogger->record([
                'domain' => 'esc',
                'severity' => 'high',
                'action' => 'booking.admin_cancelled',
                'title' => 'Unpaid booking cancelled by Admin: '.$locked->reference_code,
                'summary' => 'Transitioned from '.$fromStatus.' to '.Booking::STATUS_CANCELLED.'.',
                'subject_type' => Booking::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->reference_code,
                'metadata' => [
                    'booking_id' => $locked->id,
                    'reference_code' => $locked->reference_code,
                    'from_status' => $fromStatus,
                    'to_status' => Booking::STATUS_CANCELLED,
                    'payment_status' => $locked->payment_status,
                ],
            ], $admin);

            return $locked->fresh();
        });
    }

    /**
     * Determine whether an authoritative booking is eligible for Admin cancellation.
     */
    public function canCancel(Booking $booking): bool
    {
        if (! in_array($booking->status, [Booking::STATUS_PENDING_APPROVAL, Booking::STATUS_ACCEPTED], true)) {
            return false;
        }

        if ($booking->payment_status !== Booking::PAYMENT_UNPAID) {
            return false;
        }

        if ($booking->relationLoaded('depositPayment')) {
            return $booking->depositPayment === null;
        }

        return ! $booking->depositPayment()->exists();
    }
}
