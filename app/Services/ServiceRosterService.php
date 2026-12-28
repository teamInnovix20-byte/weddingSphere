<?php

namespace App\Services;

use App\Models\ServiceEventAssignment;
use App\Models\ServiceEventPerformer;
use App\Models\ServiceRosterMember;
use App\Models\VendorPackage;
use App\Models\VendorUnavailableDate;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ServiceRosterService
{
    /**
     * Validate that none of the requested roster members are unavailable, archived,
     * or double-booked in an overlapping event window on the same date.
     *
     * @param  list<int>  $memberIds
     *
     * @throws ValidationException
     */
    public function assertPerformersAvailable(
        int $vendorId,
        array $memberIds,
        string $eventDate,
        string $startTime,
        string $endTime,
        ?int $excludeEventId = null,
        string $errorField = 'performers'
    ): void {
        $ids = array_values(array_unique(array_filter(array_map('intval', $memberIds), fn (int $id) => $id > 0)));
        if ($ids === []) {
            return;
        }

        // Lock candidate roster rows inside an active transaction to prevent concurrent double-booking
        $members = ServiceRosterMember::query()
            ->where('vendor_id', $vendorId)
            ->whereIn('id', $ids)
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($ids as $memberId) {
            /** @var ServiceRosterMember|null $member */
            $member = $members->get($memberId);
            if (! $member || $member->is_archived) {
                throw ValidationException::withMessages([
                    $errorField => 'Selected artiste or crew member does not exist in your active roster.',
                ]);
            }

            if ($member->availability_status === 'unavailable') {
                throw ValidationException::withMessages([
                    $errorField => "{$member->name} is currently marked unavailable and cannot be assigned.",
                ]);
            }
        }

        $conflicts = $this->findOverlappingPerformances($vendorId, $ids, $eventDate, $startTime, $endTime, $excludeEventId);
        if ($conflicts->isNotEmpty()) {
            $first = $conflicts->first();
            $memberName = $first->member?->name ?? 'Selected performer';
            $ev = $first->eventAssignment;
            $evTitle = $ev?->event_name ?? 'another booking';
            $evWindow = ($ev?->start_time ?? '').'–'.($ev?->end_time ?? '');

            throw ValidationException::withMessages([
                $errorField => "{$memberName} is already assigned to \"{$evTitle}\" ({$eventDate}, {$evWindow}). Choose another performer or time window.",
            ]);
        }
    }

    /**
     * Find overlapping active performer assignments on [eventDate, startTime..endTime].
     * Two intervals [A1, A2] and [B1, B2] overlap when A1 < B2 AND A2 > B1.
     *
     * @param  list<int>  $memberIds
     * @return Collection<int, ServiceEventPerformer>
     */
    public function findOverlappingPerformances(
        int $vendorId,
        array $memberIds,
        string $eventDate,
        string $startTime,
        string $endTime,
        ?int $excludeEventId = null
    ): Collection {
        if ($memberIds === []) {
            return collect();
        }

        return ServiceEventPerformer::query()
            ->with(['member:id,name', 'eventAssignment:id,event_name,booking_reference,event_date,start_time,end_time,status'])
            ->whereIn('service_roster_member_id', $memberIds)
            ->whereNotIn('status', ['replaced', 'unavailable'])
            ->whereHas('eventAssignment', function ($q) use ($vendorId, $eventDate, $startTime, $endTime, $excludeEventId): void {
                $q->where('vendor_id', $vendorId)
                    ->whereDate('event_date', $eventDate)
                    ->whereNotIn('status', ['cancelled'])
                    ->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);

                if ($excludeEventId !== null) {
                    $q->where('id', '!=', $excludeEventId);
                }
            })
            ->get();
    }

    /**
     * Validate that a backup performer is distinct from the primary, belongs to the vendor,
     * is active/available (not unavailable), and has no overlapping assignment on that event window.
     *
     * @throws ValidationException
     */
    public function assertBackupPerformerEligible(
        int $vendorId,
        int $primaryMemberId,
        int $backupMemberId,
        string $eventDate,
        string $startTime,
        string $endTime,
        ?int $excludeEventId = null,
        string $errorField = 'backup_member_id'
    ): ServiceRosterMember {
        if ($primaryMemberId === $backupMemberId) {
            throw ValidationException::withMessages([
                $errorField => 'Backup performer must be a different roster member than the lead performer.',
            ]);
        }

        $backup = ServiceRosterMember::query()
            ->where('vendor_id', $vendorId)
            ->where('is_archived', false)
            ->lockForUpdate()
            ->find($backupMemberId);

        if (! $backup) {
            throw ValidationException::withMessages([
                $errorField => 'Selected backup performer was not found in your active roster.',
            ]);
        }

        if ($backup->availability_status === 'unavailable') {
            throw ValidationException::withMessages([
                $errorField => "{$backup->name} is marked unavailable and cannot be assigned as a backup performer.",
            ]);
        }

        $conflicts = $this->findOverlappingPerformances(
            $vendorId,
            [$backupMemberId],
            $eventDate,
            $startTime,
            $endTime,
            $excludeEventId
        );

        if ($conflicts->isNotEmpty()) {
            $ev = $conflicts->first()->eventAssignment;
            throw ValidationException::withMessages([
                $errorField => "{$backup->name} is already booked on {$eventDate} ({$ev?->start_time}–{$ev?->end_time}) for \"{$ev?->event_name}\" and cannot serve as backup.",
            ]);
        }

        return $backup;
    }

    /**
     * Authoritatively compute booked package price, overtime total, and total event fee.
     *
     * @return array{
     *     booked_package_name: string|null,
     *     booked_package_price: float,
     *     booked_overtime_rate: float,
     *     overtime_hours: float,
     *     overtime_total: float,
     *     total_price: float
     * }
     */
    public function calculateEventPricing(
        ?VendorPackage $package,
        float $overtimeHours = 0.0,
        ?float $packagePriceOverride = null,
        ?float $overtimeRateOverride = null,
        ?string $packageNameOverride = null
    ): array {
        $hours = round(max(0.0, $overtimeHours), 2);
        $basePrice = $packagePriceOverride !== null
            ? round(max(0.0, $packagePriceOverride), 2)
            : ($package ? round(max(0.0, (float) $package->price), 2) : 0.0);

        $otRate = $overtimeRateOverride !== null
            ? round(max(0.0, $overtimeRateOverride), 2)
            : ($package && $package->overtime_rate !== null ? round(max(0.0, (float) $package->overtime_rate), 2) : 0.0);

        $otTotal = round($hours * $otRate, 2);
        $total = round($basePrice + $otTotal, 2);

        return [
            'booked_package_name' => $packageNameOverride ?? $package?->name,
            'booked_package_price' => $basePrice,
            'booked_overtime_rate' => $otRate,
            'overtime_hours' => $hours,
            'overtime_total' => $otTotal,
            'total_price' => $total,
        ];
    }

    /**
     * Synchronize or release a VendorUnavailableDate calendar block for a confirmed service event.
     * Uses whereDate lookup so two non-overlapping bookings on the same day never collide on (vendor_id, date).
     */
    public function syncCalendarBlock(ServiceEventAssignment $assignment, bool $block): void
    {
        if (! $assignment->event_date) {
            return;
        }

        $dateStr = $assignment->event_date->toDateString();
        $reason = "Performance booking ({$assignment->booking_reference})";

        if (! $block) {
            $otherConfirmedOnDate = ServiceEventAssignment::query()
                ->where('vendor_id', $assignment->vendor_id)
                ->where('id', '!=', $assignment->id)
                ->where('status', 'confirmed')
                ->whereDate('event_date', $dateStr)
                ->exists();

            if (! $otherConfirmedOnDate) {
                VendorUnavailableDate::query()
                    ->where('vendor_id', $assignment->vendor_id)
                    ->whereDate('date', $dateStr)
                    ->where('reason', $reason)
                    ->delete();
            }

            return;
        }

        $existing = VendorUnavailableDate::query()
            ->where('vendor_id', $assignment->vendor_id)
            ->whereDate('date', $dateStr)
            ->first();

        if (! $existing) {
            VendorUnavailableDate::create([
                'vendor_id' => $assignment->vendor_id,
                'date' => $dateStr,
                'reason' => $reason,
            ]);
        }
    }
}
