<?php

namespace App\Services;

use App\Models\ModerationReport;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorReview;
use Illuminate\Support\Facades\DB;

/**
 * Audited review moderation and compliance/dispute report workflows for Admins.
 */
class AdminModerationService
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Moderate a VendorReview (verify, unverify, flag, hide, or restore)
     * and recalculate the vendor's published rating & review count.
     */
    public function moderateReview(
        VendorReview $review,
        string $action,
        ?string $note,
        User $admin,
    ): VendorReview {
        return DB::transaction(function () use ($review, $action, $note, $admin): VendorReview {
            $locked = VendorReview::query()->with('vendor')->lockForUpdate()->findOrFail($review->id);
            $cleanNote = filled($note) ? trim((string) $note) : $locked->moderation_note;

            $previousStatus = (string) ($locked->moderation_status ?: VendorReview::STATUS_PUBLISHED);
            $previousVerified = (bool) $locked->is_verified;

            $updates = [
                'moderated_by_id' => $admin->id,
                'moderated_at' => now(),
                'moderation_note' => $cleanNote,
            ];

            switch ($action) {
                case 'verify':
                    $updates['is_verified'] = true;
                    break;
                case 'unverify':
                    $updates['is_verified'] = false;
                    break;
                case 'flag':
                    $updates['moderation_status'] = VendorReview::STATUS_FLAGGED;
                    break;
                case 'hide':
                    $updates['moderation_status'] = VendorReview::STATUS_HIDDEN;
                    break;
                case 'restore':
                    $updates['moderation_status'] = VendorReview::STATUS_PUBLISHED;
                    break;
            }

            $locked->update($updates);
            $fresh = $locked->fresh(['vendor']);

            if ($fresh->vendor) {
                $this->recalculateVendorRating($fresh->vendor);
            }

            $severity = $action === 'hide' ? 'medium' : 'info';
            $actionTitle = match ($action) {
                'verify' => 'Review Verified',
                'unverify' => 'Review Verification Removed',
                'flag' => 'Review Flagged for Compliance',
                'hide' => 'Review Hidden from Storefront',
                'restore' => 'Review Restored to Storefront',
                default => 'Review Moderated',
            };

            $this->auditLogger->record([
                'domain' => 'int',
                'severity' => $severity,
                'action' => 'review.'.$action,
                'title' => $actionTitle.': '.($fresh->vendor?->business_name ?? 'Vendor #'.$fresh->vendor_id),
                'summary' => sprintf(
                    'Review #%d by %s (%s★) updated (%s → %s).%s',
                    $fresh->id,
                    $fresh->couple_name,
                    number_format((float) $fresh->rating, 1),
                    $previousStatus,
                    $fresh->moderation_status ?: VendorReview::STATUS_PUBLISHED,
                    $cleanNote ? ' Note: '.$cleanNote : '',
                ),
                'subject_type' => VendorReview::class,
                'subject_id' => (string) $fresh->id,
                'subject_label' => 'Review #'.$fresh->id,
                'metadata' => [
                    'review_id' => $fresh->id,
                    'vendor_id' => $fresh->vendor_id,
                    'action' => $action,
                    'previous_status' => $previousStatus,
                    'new_status' => $fresh->moderation_status ?: VendorReview::STATUS_PUBLISHED,
                    'previous_verified' => $previousVerified,
                    'new_verified' => (bool) $fresh->is_verified,
                    'note' => $cleanNote,
                ],
            ], $admin);

            return $fresh;
        });
    }

    /**
     * Create a new compliance/dispute report in the Admin moderation queue.
     *
     * @param  array<string, mixed>  $data
     */
    public function createReport(array $data, User $actor): ModerationReport
    {
        return DB::transaction(function () use ($data, $actor): ModerationReport {
            $vendorId = ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null;
            $reviewId = ! empty($data['vendor_review_id']) ? (int) $data['vendor_review_id'] : null;

            if ($reviewId !== null && $vendorId === null) {
                $vendorId = VendorReview::query()->whereKey($reviewId)->value('vendor_id');
            }

            $targetType = (string) $data['target_type'];
            $targetId = match ($targetType) {
                'review' => $reviewId,
                'vendor' => $vendorId,
                default => ! empty($data['target_id']) ? (int) $data['target_id'] : ($vendorId ?? $reviewId),
            };

            $report = ModerationReport::query()->create([
                'reference_code' => ModerationReport::nextReferenceCode(),
                'reporter_id' => $actor->id,
                'target_type' => $targetType,
                'target_id' => $targetId,
                'vendor_id' => $vendorId,
                'vendor_review_id' => $reviewId,
                'category' => (string) $data['category'],
                'severity' => (string) $data['severity'],
                'status' => ModerationReport::STATUS_OPEN,
                'title' => trim((string) $data['title']),
                'description' => trim((string) $data['description']),
            ]);

            if ($reviewId !== null && $data['category'] === 'fake_review') {
                $review = VendorReview::query()->find($reviewId);
                if ($review && ($review->moderation_status ?: VendorReview::STATUS_PUBLISHED) === VendorReview::STATUS_PUBLISHED) {
                    $review->update([
                        'moderation_status' => VendorReview::STATUS_FLAGGED,
                        'moderation_note' => 'Auto-flagged from report '.$report->reference_code,
                        'moderated_by_id' => $actor->id,
                        'moderated_at' => now(),
                    ]);
                }
            }

            $this->auditLogger->record([
                'domain' => 'int',
                'severity' => $report->severity === ModerationReport::SEVERITY_HIGH ? 'high' : 'medium',
                'action' => 'moderation_report.created',
                'title' => 'Compliance Report Opened: '.$report->reference_code,
                'summary' => sprintf(
                    '[%s] %s (%s)',
                    $report->severityLabel(),
                    $report->title,
                    $report->categoryLabel(),
                ),
                'subject_type' => ModerationReport::class,
                'subject_id' => (string) $report->id,
                'subject_label' => $report->reference_code,
                'metadata' => [
                    'reference_code' => $report->reference_code,
                    'target_type' => $report->target_type,
                    'vendor_id' => $report->vendor_id,
                    'vendor_review_id' => $report->vendor_review_id,
                    'category' => $report->category,
                    'severity' => $report->severity,
                ],
            ], $actor);

            return $report->fresh(['vendor', 'review', 'reporter']);
        });
    }

    /**
     * Transition a moderation report and optionally apply its linked review action.
     */
    public function updateReportStatus(
        ModerationReport $report,
        string $status,
        ?string $resolutionAction,
        ?string $resolutionNote,
        User $admin,
    ): ModerationReport {
        return DB::transaction(function () use ($report, $status, $resolutionAction, $resolutionNote, $admin): ModerationReport {
            $locked = ModerationReport::query()->with(['review.vendor', 'vendor'])->lockForUpdate()->findOrFail($report->id);
            $previousStatus = (string) $locked->status;
            $cleanNote = filled($resolutionNote) ? trim((string) $resolutionNote) : null;
            $isClosing = in_array($status, [ModerationReport::STATUS_RESOLVED, ModerationReport::STATUS_DISMISSED], true);

            $locked->update([
                'status' => $status,
                'resolution_action' => $isClosing ? ($resolutionAction ?: 'no_action') : null,
                'resolution_note' => $cleanNote ?? $locked->resolution_note,
                'resolved_by_id' => $isClosing ? $admin->id : null,
                'resolved_at' => $isClosing ? now() : null,
            ]);

            if ($status === ModerationReport::STATUS_RESOLVED && $locked->review !== null) {
                if ($resolutionAction === 'review_hidden') {
                    $this->moderateReview($locked->review, 'hide', $cleanNote ?: 'Hidden via report '.$locked->reference_code, $admin);
                } elseif ($resolutionAction === 'review_restored') {
                    $this->moderateReview($locked->review, 'restore', $cleanNote ?: 'Verified via report '.$locked->reference_code, $admin);
                }
            }

            $this->auditLogger->record([
                'domain' => 'int',
                'severity' => $locked->severity === ModerationReport::SEVERITY_HIGH ? 'medium' : 'info',
                'action' => 'moderation_report.'.$status,
                'title' => sprintf('Report %s Marked %s', $locked->reference_code, ModerationReport::STATUSES[$status] ?? ucfirst($status)),
                'summary' => sprintf(
                    '%s transitioned %s → %s.%s',
                    $locked->reference_code,
                    $previousStatus,
                    $status,
                    $cleanNote ? ' Note: '.$cleanNote : '',
                ),
                'subject_type' => ModerationReport::class,
                'subject_id' => (string) $locked->id,
                'subject_label' => $locked->reference_code,
                'metadata' => [
                    'reference_code' => $locked->reference_code,
                    'previous_status' => $previousStatus,
                    'new_status' => $status,
                    'resolution_action' => $locked->resolution_action,
                    'resolution_note' => $cleanNote,
                ],
            ], $admin);

            return $locked->fresh(['vendor', 'review', 'reporter', 'resolvedBy']);
        });
    }

    /**
     * Recompute stored rating and reviews_count on a Vendor from published reviews.
     */
    public function recalculateVendorRating(Vendor $vendor): void
    {
        $base = VendorReview::query()
            ->where('vendor_id', $vendor->id)
            ->published();

        $count = (clone $base)->count();
        $avg = $count > 0 ? round((float) (clone $base)->avg('rating'), 2) : 0.00;

        $vendor->update([
            'rating' => $avg,
            'reviews_count' => $count,
        ]);
    }
}
