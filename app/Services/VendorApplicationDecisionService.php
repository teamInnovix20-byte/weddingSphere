<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Notifications\VendorApplicationUpdated;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Applies review workflow transitions to live vendor applications.
 *
 * Document requests, approval and rejection share one transactional path:
 * the application row is locked and rechecked, the linked vendor record is
 * synchronized where appropriate, one append-only event and one central audit
 * ledger record are written. Approval never activates or publishes a vendor.
 */
class VendorApplicationDecisionService
{
    /**
     * Application statuses that may still receive a review decision or a
     * document request.
     *
     * @var list<string>
     */
    private const DECIDABLE_STATUSES = [
        'pending',
        'documents_requested',
    ];

    /**
     * Explicit actor labels used when the local admin console is accessed
     * without an authenticated session. The central audit chain requires an
     * explicit actor name for non-human records.
     */
    private const UNAUTHENTICATED_ACTOR_NAME = 'Unauthenticated Admin';

    private const UNAUTHENTICATED_ACTOR_ROLE = 'unauthenticated';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Request additional or replacement documents with a mandatory note.
     */
    public function requestDocuments(VendorApplication $application, ?User $actor, string $note): VendorApplication
    {
        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'An explanation is required when requesting additional documents.',
            ]);
        }

        $processed = DB::transaction(function () use ($application, $actor, $note): VendorApplication {
            $locked = $this->lockLiveApplication($application);
            $this->ensureDecidable($locked);

            $fromStatus = (string) $locked->status;

            $locked->status = 'documents_requested';
            $locked->save();

            $locked->events()->create([
                'type' => 'documents_requested',
                'from_status' => $fromStatus,
                'to_status' => 'documents_requested',
                'actor_id' => $actor?->getKey(),
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'note' => $note,
                'metadata' => null,
            ]);

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.application.documents_requested',
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => 'Vendor Application Documents Requested',
                'summary' => sprintf(
                    'Application for %s moved from %s to documents_requested.',
                    $locked->business_name ?: 'an unnamed vendor',
                    $fromStatus,
                ),
                'description' => 'The administrator requested additional or replacement documents. The application remains outside the public directory while awaiting the vendor response.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->business_name,
                'context' => $locked->category_label,
                'metadata' => [
                    'application_id' => $locked->getKey(),
                    'vendor_id' => $locked->vendor_id,
                    'from_status' => $fromStatus,
                    'to_status' => 'documents_requested',
                    'decision' => 'documents_requested',
                ],
            ], $actor);

            return $locked->fresh(['vendor', 'user', 'documents', 'events']);
        }, attempts: 3);

        $this->notifyVendor($processed, VendorApplicationUpdated::DOCUMENTS_REQUESTED, $note);

        return $processed;
    }

    /**
     * Approve an application awaiting review.
     */
    public function approve(VendorApplication $application, ?User $actor, ?string $note = null): VendorApplication
    {
        $note = $note !== null ? trim($note) : null;

        return $this->decide($application, 'approved', $actor, $note === '' ? null : $note);
    }

    /**
     * Reject an application awaiting review with a mandatory reason.
     */
    public function reject(VendorApplication $application, ?User $actor, string $note): VendorApplication
    {
        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'A rejection reason is required.',
            ]);
        }

        return $this->decide($application, 'rejected', $actor, $note);
    }

    /**
     * Transition one live application and append exactly one event and audit
     * record, synchronizing the linked vendor verification state.
     */
    private function decide(
        VendorApplication $application,
        string $targetStatus,
        ?User $actor,
        ?string $note,
    ): VendorApplication {
        $processed = DB::transaction(function () use ($application, $targetStatus, $actor, $note): VendorApplication {
            $locked = $this->lockLiveApplication($application);
            $this->ensureDecidable($locked);

            if ($targetStatus === 'approved') {
                $this->ensureAcceptedVerificationDocument($locked);
            }

            $fromStatus = (string) $locked->status;

            $locked->status = $targetStatus;
            $locked->save();

            $this->syncLinkedVendorVerification($locked, $targetStatus);

            $locked->events()->create([
                'type' => $targetStatus,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'actor_id' => $actor?->getKey(),
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'note' => $note,
                'metadata' => null,
            ]);

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.application.'.$targetStatus,
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => $targetStatus === 'approved'
                    ? 'Vendor Application Approved'
                    : 'Vendor Application Rejected',
                'summary' => sprintf(
                    'Application for %s moved from %s to %s.',
                    $locked->business_name ?: 'an unnamed vendor',
                    $fromStatus,
                    $targetStatus,
                ),
                'description' => $targetStatus === 'approved'
                    ? 'The administrator approved the vendor application. It is awaiting activation and remains outside the public directory until a separate activation step is completed.'
                    : 'The administrator rejected the vendor application. The rejection reason was recorded on the application timeline.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->business_name,
                'context' => $locked->category_label,
                'metadata' => [
                    'application_id' => $locked->getKey(),
                    'vendor_id' => $locked->vendor_id,
                    'from_status' => $fromStatus,
                    'to_status' => $targetStatus,
                    'decision' => $targetStatus,
                ],
            ], $actor);

            return $locked->fresh(['vendor', 'user', 'documents', 'events']);
        }, attempts: 3);

        $this->notifyVendor($processed, $targetStatus, $note);

        return $processed;
    }

    /**
     * Send the vendor owner an in-app notification for a successful decision.
     */
    private function notifyVendor(VendorApplication $application, string $variant, ?string $note = null): void
    {
        $application->loadMissing('vendor.user');

        $recipient = $application->vendor?->user ?? $application->user;

        if ($recipient !== null) {
            $recipient->notify(VendorApplicationUpdated::fromApplication($application, $variant, $note));
        }
    }

    /**
     * Lock the live application row for the duration of the transaction.
     */
    private function lockLiveApplication(VendorApplication $application): VendorApplication
    {
        return VendorApplication::query()
            ->whereKey($application->getKey())
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Recheck the current status and prevent a duplicate terminal decision.
     */
    private function ensureDecidable(VendorApplication $application): void
    {
        if (! in_array((string) $application->status, self::DECIDABLE_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => 'This application has already been finalized and cannot be changed.',
            ]);
        }

        if ($application->events()->whereIn('type', ['approved', 'rejected'])->exists()) {
            throw ValidationException::withMessages([
                'status' => 'A decision has already been recorded for this application.',
            ]);
        }
    }

    /**
     * Require the latest verification document version to be accepted before
     * an application can be approved.
     *
     * @throws ValidationException
     */
    private function ensureAcceptedVerificationDocument(VendorApplication $application): void
    {
        $latestDocument = VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->getKey())
            ->where('document_type', 'verification_document')
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();

        if ($latestDocument === null) {
            throw ValidationException::withMessages([
                'document' => 'A verification document must be submitted and accepted before approving this application.',
            ]);
        }

        if ($latestDocument->review_status !== 'accepted') {
            throw ValidationException::withMessages([
                'document' => 'The latest verification document must be accepted before approving this application.',
            ]);
        }
    }

    /**
     * Actor display name stored on events and audit records.
     */
    private function actorName(?User $actor): string
    {
        return $actor?->name ?? self::UNAUTHENTICATED_ACTOR_NAME;
    }

    /**
     * Actor role stored on events and audit records.
     */
    private function actorRole(?User $actor): ?string
    {
        return $actor?->role ?? self::UNAUTHENTICATED_ACTOR_ROLE;
    }

    /**
     * Keep the linked vendor verification state in step with the application.
     * Activation state and activation metadata are deliberately untouched.
     */
    private function syncLinkedVendorVerification(VendorApplication $application, string $targetStatus): void
    {
        if ($application->vendor_id === null) {
            return;
        }

        $vendor = Vendor::query()
            ->whereKey($application->vendor_id)
            ->lockForUpdate()
            ->first();

        if ($vendor === null) {
            return;
        }

        $vendor->verification_status = $targetStatus === 'approved' ? 'approved' : 'pending';
        $vendor->save();
    }
}
