<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Notifications\VendorApplicationUpdated;
use App\Notifications\VendorDocumentUploaded;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Manages private verification document uploads, versioning and review
 * decisions for live vendor applications.
 *
 * Files are stored exclusively on the private `local` disk under
 * `vendor-docs/applications/{application_id}/` using generated UUID filenames.
 * Previous document versions and files are never overwritten or deleted.
 */
class VendorApplicationDocumentService
{
    /**
     * Private filesystem disk used for verification documents.
     */
    public const PRIVATE_DISK = 'local';

    /**
     * Maximum permitted file size in kilobytes (5 MB).
     */
    public const MAX_FILE_SIZE_KB = 5120;

    /**
     * Default document type handled by the verification workflow.
     */
    private const DEFAULT_DOCUMENT_TYPE = 'verification_document';

    /**
     * Allowed lowercase filename extensions.
     *
     * @var list<string>
     */
    private const ALLOWED_EXTENSIONS = [
        'pdf',
        'jpg',
        'jpeg',
        'png',
    ];

    /**
     * Allowed MIME types mapped to safe stored extensions.
     *
     * @var array<string, string>
     */
    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * Application statuses that permit document uploads and document reviews.
     *
     * @var list<string>
     */
    private const EDITABLE_APPLICATION_STATUSES = [
        'pending',
        'documents_requested',
    ];

    /**
     * Explicit actor labels used when the local admin console is accessed
     * without an authenticated session.
     */
    private const UNAUTHENTICATED_ACTOR_NAME = 'Unauthenticated Admin';

    private const UNAUTHENTICATED_ACTOR_ROLE = 'unauthenticated';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Store a new version of a live application's verification document,
     * superseding the previous current version while preserving its file.
     *
     * @throws ValidationException
     */
    public function uploadReplacement(
        VendorApplication $application,
        UploadedFile $file,
        User $actor,
        ?string $note = null,
        string $documentType = self::DEFAULT_DOCUMENT_TYPE,
    ): VendorApplicationDocument {
        if (! array_key_exists($documentType, VendorApplicationDocument::DOCUMENT_TYPES)) {
            throw ValidationException::withMessages([
                'document_type' => 'Unsupported verification document type.',
            ]);
        }

        $mime = $this->validateUpload($file);
        $extension = self::MIME_EXTENSIONS[$mime];
        $originalName = $this->sanitizeOriginalName($file);
        $note = $this->normalizeOptionalNote($note);
        $size = $file->getSize() ?: 0;

        $storedPath = null;

        try {
            $processed = DB::transaction(function () use (
                $application,
                $file,
                $actor,
                $documentType,
                $mime,
                $extension,
                $originalName,
                $note,
                $size,
                &$storedPath,
            ): VendorApplicationDocument {
                $locked = $this->lockLiveApplication($application);
                $this->ensureEditableApplicationStatus(
                    $locked,
                    'Documents cannot be uploaded for an application that has already been finalized.',
                );

                $existingDocuments = VendorApplicationDocument::query()
                    ->where('vendor_application_id', $locked->getKey())
                    ->where('document_type', $documentType)
                    ->orderByDesc('version')
                    ->orderByDesc('id')
                    ->lockForUpdate()
                    ->get();

                $previous = $existingDocuments->first();
                $nextVersion = $previous !== null ? $previous->version + 1 : 1;

                $storedPath = $file->storeAs(
                    $this->storageDirectory($locked),
                    Str::uuid()->toString().'.'.$extension,
                    self::PRIVATE_DISK,
                );

                if (! is_string($storedPath) || $storedPath === '') {
                    throw new RuntimeException('Unable to store verification document.');
                }

                foreach ($existingDocuments as $existingDocument) {
                    if ($existingDocument->review_status !== 'superseded') {
                        $existingDocument->review_status = 'superseded';
                        $existingDocument->save();
                    }
                }

                $document = VendorApplicationDocument::query()->create([
                    'vendor_application_id' => $locked->getKey(),
                    'document_type' => $documentType,
                    'version' => $nextVersion,
                    'supersedes_id' => $previous?->getKey(),
                    'disk' => self::PRIVATE_DISK,
                    'path' => $storedPath,
                    'original_name' => $originalName,
                    'mime' => $mime,
                    'size' => $size,
                    'uploaded_by' => $actor->getKey(),
                    'review_status' => 'submitted',
                ]);

                $this->syncVendorVerificationDocPath($locked, $storedPath);

                $fromStatus = (string) $locked->status;

                if ($fromStatus === 'documents_requested') {
                    $locked->status = 'pending';
                    $locked->save();
                }

                $toStatus = (string) $locked->status;

                $locked->events()->create([
                    'type' => 'documents_submitted',
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'actor_id' => $actor->getKey(),
                    'actor_name' => $this->actorName($actor),
                    'actor_role' => $this->actorRole($actor),
                    'note' => $note,
                    'metadata' => [
                        'document_id' => $document->getKey(),
                        'document_type' => $document->document_type,
                        'version' => $document->version,
                        'supersedes_id' => $document->supersedes_id,
                    ],
                ]);

                $this->auditLogger->record([
                    'domain' => 'ven',
                    'severity' => 'info',
                    'action' => 'vendor.application.document_uploaded',
                    'actor_name' => $this->actorName($actor),
                    'actor_role' => $this->actorRole($actor),
                    'title' => 'Vendor Verification Document Uploaded',
                    'summary' => sprintf(
                        'Verification document version %d uploaded for %s.',
                        $document->version,
                        $locked->business_name ?: 'an unnamed vendor',
                    ),
                    'description' => 'A new verification document version was stored privately. Earlier document versions were retained.',
                    'subject_type' => 'vendor_application',
                    'subject_id' => (string) $locked->getKey(),
                    'subject_label' => $locked->business_name,
                    'context' => $locked->category_label,
                    'metadata' => [
                        'application_id' => $locked->getKey(),
                        'vendor_id' => $locked->vendor_id,
                        'document_id' => $document->getKey(),
                        'document_type' => $document->document_type,
                        'version' => $document->version,
                        'supersedes_id' => $document->supersedes_id,
                        'from_status' => $fromStatus,
                        'to_status' => $toStatus,
                    ],
                ], $actor);

                return $document->fresh(['application', 'uploader', 'reviewer', 'supersedes']);
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($storedPath !== null) {
                Storage::disk(self::PRIVATE_DISK)->delete($storedPath);
            }

            throw $exception;
        }

        $this->notifyAdmins($processed);

        return $processed;
    }

    /**
     * Accept the latest submitted verification document on a live application.
     *
     * Document acceptance never approves the overall vendor application.
     *
     * @throws ValidationException
     */
    public function accept(
        VendorApplication $application,
        VendorApplicationDocument $document,
        ?User $actor = null,
        ?string $note = null,
    ): VendorApplicationDocument {
        $note = $this->normalizeOptionalNote($note);

        $processed = DB::transaction(function () use ($application, $document, $actor, $note): VendorApplicationDocument {
            $locked = $this->lockLiveApplication($application);
            $this->ensureEditableApplicationStatus(
                $locked,
                'Documents cannot be reviewed for an application that has already been finalized.',
            );

            $lockedDocument = $this->lockLatestReviewableDocument($locked, $document);

            $lockedDocument->review_status = 'accepted';
            $lockedDocument->reviewed_by = $actor?->getKey();
            $lockedDocument->reviewed_at = now();
            $lockedDocument->review_note = $note;
            $lockedDocument->save();

            $applicationStatus = (string) $locked->status;

            $locked->events()->create([
                'type' => 'document_accepted',
                'from_status' => $applicationStatus,
                'to_status' => $applicationStatus,
                'actor_id' => $actor?->getKey(),
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'note' => $note,
                'metadata' => [
                    'document_id' => $lockedDocument->getKey(),
                    'document_type' => $lockedDocument->document_type,
                    'version' => $lockedDocument->version,
                    'review_status' => 'accepted',
                ],
            ]);

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.application.document_accepted',
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => 'Vendor Verification Document Accepted',
                'summary' => sprintf(
                    'Verification document version %d accepted for %s.',
                    $lockedDocument->version,
                    $locked->business_name ?: 'an unnamed vendor',
                ),
                'description' => 'The submitted verification document version was accepted. Overall application approval remains a separate decision.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->business_name,
                'context' => $locked->category_label,
                'metadata' => [
                    'application_id' => $locked->getKey(),
                    'vendor_id' => $locked->vendor_id,
                    'document_id' => $lockedDocument->getKey(),
                    'document_type' => $lockedDocument->document_type,
                    'version' => $lockedDocument->version,
                    'review_status' => 'accepted',
                    'application_status' => $applicationStatus,
                ],
            ], $actor);

            return $lockedDocument->fresh(['application', 'uploader', 'reviewer', 'supersedes']);
        }, attempts: 3);

        $this->notifyVendor($processed, VendorApplicationUpdated::DOCUMENT_ACCEPTED, $note);

        return $processed;
    }

    /**
     * Request a replacement for the latest submitted verification document with
     * a mandatory review note. Only a `pending` application moves to
     * `documents_requested`.
     *
     * @throws ValidationException
     */
    public function requestReplacement(
        VendorApplication $application,
        VendorApplicationDocument $document,
        ?User $actor,
        string $note,
    ): VendorApplicationDocument {
        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'A review note is required when requesting a replacement document.',
            ]);
        }

        $processed = DB::transaction(function () use ($application, $document, $actor, $note): VendorApplicationDocument {
            $locked = $this->lockLiveApplication($application);
            $this->ensureEditableApplicationStatus(
                $locked,
                'Document replacements cannot be requested for an application that has already been finalized.',
            );

            $lockedDocument = $this->lockLatestReviewableDocument($locked, $document);

            $lockedDocument->review_status = 'changes_requested';
            $lockedDocument->reviewed_by = $actor?->getKey();
            $lockedDocument->reviewed_at = now();
            $lockedDocument->review_note = $note;
            $lockedDocument->save();

            $fromStatus = (string) $locked->status;

            if ($fromStatus === 'pending') {
                $locked->status = 'documents_requested';
                $locked->save();
            }

            $toStatus = (string) $locked->status;

            $locked->events()->create([
                'type' => 'documents_requested',
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'actor_id' => $actor?->getKey(),
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'note' => $note,
                'metadata' => [
                    'document_id' => $lockedDocument->getKey(),
                    'document_type' => $lockedDocument->document_type,
                    'version' => $lockedDocument->version,
                    'review_status' => 'changes_requested',
                ],
            ]);

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.application.document_replacement_requested',
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => 'Vendor Verification Document Replacement Requested',
                'summary' => sprintf(
                    'Replacement requested for verification document version %d on %s.',
                    $lockedDocument->version,
                    $locked->business_name ?: 'an unnamed vendor',
                ),
                'description' => 'The administrator requested a replacement verification document. The review note was recorded on the application history.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $locked->getKey(),
                'subject_label' => $locked->business_name,
                'context' => $locked->category_label,
                'metadata' => [
                    'application_id' => $locked->getKey(),
                    'vendor_id' => $locked->vendor_id,
                    'document_id' => $lockedDocument->getKey(),
                    'document_type' => $lockedDocument->document_type,
                    'version' => $lockedDocument->version,
                    'review_status' => 'changes_requested',
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                ],
            ], $actor);

            return $lockedDocument->fresh(['application', 'uploader', 'reviewer', 'supersedes']);
        }, attempts: 3);

        $this->notifyVendor($processed, VendorApplicationUpdated::DOCUMENT_REPLACEMENT_REQUESTED, $note);

        return $processed;
    }

    /**
     * Notify every administrator that a vendor uploaded a verification document.
     */
    private function notifyAdmins(VendorApplicationDocument $document): void
    {
        $notification = VendorDocumentUploaded::fromDocument($document);

        User::query()
            ->where('role', 'admin')
            ->get()
            ->each(fn (User $admin) => $admin->notify($notification));
    }

    /**
     * Notify the vendor owner that a verification document was reviewed.
     */
    private function notifyVendor(VendorApplicationDocument $document, string $variant, ?string $note): void
    {
        $document->loadMissing(['application.vendor.user', 'application.user']);
        $application = $document->application;

        if ($application === null) {
            return;
        }

        $recipient = $application->vendor?->user ?? $application->user;

        if ($recipient !== null) {
            $recipient->notify(VendorApplicationUpdated::fromApplication(
                $application,
                $variant,
                $note,
                (int) $document->version,
            ));
        }
    }

    /**
     * Validate file type, extension, MIME type and size, returning the
     * detected MIME type.
     *
     * @throws ValidationException
     */
    private function validateUpload(UploadedFile $file): string
    {
        Validator::make(
            ['verification_doc' => $file],
            [
                'verification_doc' => [
                    'required',
                    'file',
                    'mimes:pdf,jpg,jpeg,png',
                    'mimetypes:application/pdf,image/jpeg,image/png',
                    'max:'.self::MAX_FILE_SIZE_KB,
                ],
            ],
            [
                'verification_doc.required' => 'Please select a verification document to upload.',
                'verification_doc.file' => 'The uploaded verification document is invalid.',
                'verification_doc.mimes' => 'The verification document must be a PDF, JPG, JPEG, or PNG file.',
                'verification_doc.mimetypes' => 'The verification document must be a PDF, JPG, JPEG, or PNG file.',
                'verification_doc.max' => 'The verification document may not be larger than 5120 KB.',
            ],
        )->validate();

        $clientExtension = strtolower($file->getClientOriginalExtension());

        if ($clientExtension === '' || ! in_array($clientExtension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'verification_doc' => 'The verification document must have a PDF, JPG, JPEG, or PNG extension.',
            ]);
        }

        $mime = $file->getMimeType();

        if (! is_string($mime) || ! array_key_exists($mime, self::MIME_EXTENSIONS)) {
            throw ValidationException::withMessages([
                'verification_doc' => 'Unsupported verification document type.',
            ]);
        }

        return $mime;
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
     * Lock a document scoped to the application and verify it is the latest
     * submitted version eligible for review.
     *
     * @throws ValidationException
     */
    private function lockLatestReviewableDocument(
        VendorApplication $application,
        VendorApplicationDocument $document,
    ): VendorApplicationDocument {
        $lockedDocument = VendorApplicationDocument::query()
            ->whereKey($document->getKey())
            ->where('vendor_application_id', $application->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        $latestId = VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->getKey())
            ->where('document_type', $lockedDocument->document_type)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->value('id');

        if ((int) $latestId !== (int) $lockedDocument->getKey()) {
            throw ValidationException::withMessages([
                'document' => 'Only the latest version of this document may be reviewed.',
            ]);
        }

        if ($lockedDocument->review_status === 'superseded') {
            throw ValidationException::withMessages([
                'document' => 'Superseded documents cannot be reviewed.',
            ]);
        }

        if ($lockedDocument->review_status !== 'submitted') {
            throw ValidationException::withMessages([
                'document' => 'Only submitted documents may be reviewed.',
            ]);
        }

        return $lockedDocument;
    }

    /**
     * Ensure the application is in a status that permits document changes.
     *
     * @throws ValidationException
     */
    private function ensureEditableApplicationStatus(VendorApplication $application, string $message): void
    {
        if (! in_array((string) $application->status, self::EDITABLE_APPLICATION_STATUSES, true)) {
            throw ValidationException::withMessages([
                'status' => $message,
            ]);
        }
    }

    /**
     * Keep the linked vendor's denormalised private document mirror in sync
     * with the latest uploaded version.
     */
    private function syncVendorVerificationDocPath(VendorApplication $application, string $path): void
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

        $vendor->verification_doc_path = $path;
        $vendor->save();
    }

    private function storageDirectory(VendorApplication $application): string
    {
        return 'vendor-docs/applications/'.$application->getKey();
    }

    private function sanitizeOriginalName(UploadedFile $file): string
    {
        return Str::limit(basename($file->getClientOriginalName()), 255, '');
    }

    private function normalizeOptionalNote(?string $note): ?string
    {
        if ($note === null) {
            return null;
        }

        $trimmed = trim($note);

        return $trimmed === '' ? null : $trimmed;
    }

    private function actorName(?User $actor): string
    {
        return $actor?->name ?? self::UNAUTHENTICATED_ACTOR_NAME;
    }

    private function actorRole(?User $actor): ?string
    {
        return $actor !== null ? $actor->role : self::UNAUTHENTICATED_ACTOR_ROLE;
    }
}
