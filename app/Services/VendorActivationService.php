<?php

namespace App\Services;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Notifications\SystemAlert;
use App\Notifications\VendorActivated;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Evaluates activation readiness, persists the four agreed readiness checks,
 * and explicitly activates approved live vendors.
 *
 * Approval and activation remain separate lifecycle steps. Activating a
 * vendor requires an approved live application, all four automated
 * prerequisites passing at activation time, and all four readiness checks
 * marked complete by an administrator.
 */
class VendorActivationService
{
    /**
     * Maximum length allowed for a readiness check note (matches schema).
     */
    public const MAX_CHECK_NOTE_LENGTH = 255;

    /**
     * Maximum length allowed for an activation event note.
     */
    public const MAX_ACTIVATION_NOTE_LENGTH = 2000;

    /**
     * Explicit actor labels used when the local admin console is accessed
     * without an authenticated session.
     */
    private const UNAUTHENTICATED_ACTOR_NAME = 'Unauthenticated Admin';

    private const UNAUTHENTICATED_ACTOR_ROLE = 'unauthenticated';

    /**
     * Required document type for verification readiness.
     */
    private const REQUIRED_DOCUMENT_TYPE = 'verification_document';

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * Evaluate the four agreed readiness areas and combine them with any
     * saved VendorActivationCheck records without exposing private paths.
     *
     * @return array{
     *     application_id: int,
     *     vendor_id: int|null,
     *     application_status: string,
     *     verification_status: string|null,
     *     activation_status: string|null,
     *     all_prerequisites_met: bool,
     *     all_checks_completed: bool,
     *     is_eligible_for_activation: bool,
     *     checks: array<string, array{
     *         area: string,
     *         label: string,
     *         prerequisites_met: bool,
     *         issues: list<string>,
     *         is_checked: bool,
     *         checked_at: mixed,
     *         checked_by: int|null,
     *         note: string|null,
     *         using_default_cover: bool
     *     }>
     * }
     */
    public function evaluateReadiness(VendorApplication $application): array
    {
        $liveApplication = $this->loadLiveApplication($application);
        $vendor = $liveApplication->vendor;
        $user = $vendor?->user;
        $latestDocument = $this->latestVerificationDocument($liveApplication);
        $savedChecks = $vendor !== null
            ? $vendor->activationChecks->keyBy('area')
            : collect();

        return $this->buildEvaluation($liveApplication, $vendor, $user, $latestDocument, $savedChecks);
    }

    /**
     * Create or update one of the four readiness checks for an approved,
     * not-yet-active live vendor. Refuses to mark an area complete when its
     * automated prerequisites are unmet.
     *
     * @throws ValidationException
     */
    public function updateCheck(
        VendorApplication $application,
        string $area,
        bool $isChecked,
        ?User $actor = null,
        ?string $note = null,
    ): VendorActivationCheck {
        if (! array_key_exists($area, VendorActivationCheck::AREAS)) {
            throw ValidationException::withMessages([
                'area' => 'Unknown activation readiness area.',
            ]);
        }

        $note = $this->normalizeNote($note, self::MAX_CHECK_NOTE_LENGTH, 'The readiness check note may not be longer than 255 characters.');

        return DB::transaction(function () use ($application, $area, $isChecked, $actor, $note): VendorActivationCheck {
            $lockedApplication = $this->lockLiveApplication($application);
            $lockedVendor = $this->lockLinkedVendor($lockedApplication);

            $this->ensureApprovedAndNotActive($lockedApplication, $lockedVendor, 'Readiness checks can only be updated for approved vendors awaiting activation.');

            $lockedVendor->load('user');
            $latestDocument = $this->lockLatestVerificationDocument($lockedApplication);
            $existingChecks = VendorActivationCheck::query()
                ->where('vendor_id', $lockedVendor->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('area');

            $evaluation = $this->buildEvaluation(
                $lockedApplication,
                $lockedVendor,
                $lockedVendor->user,
                $latestDocument,
                $existingChecks,
            );

            $areaEvaluation = $evaluation['checks'][$area];

            if ($isChecked && ! $areaEvaluation['prerequisites_met']) {
                throw ValidationException::withMessages([
                    $area => $areaEvaluation['issues'][0] ?? 'Prerequisites for this readiness area are not yet met.',
                ]);
            }

            /** @var VendorActivationCheck|null $check */
            $check = $existingChecks->get($area);

            if ($check === null) {
                $check = new VendorActivationCheck([
                    'vendor_id' => $lockedVendor->getKey(),
                    'area' => $area,
                ]);
            }

            $check->is_checked = $isChecked;
            $check->checked_at = $isChecked ? now() : null;
            $check->checked_by = $isChecked ? $actor?->getKey() : null;
            $check->note = $note;
            $check->save();

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.activation.check_updated',
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => 'Vendor Activation Readiness Check Updated',
                'summary' => sprintf(
                    'Activation readiness check "%s" marked %s for %s.',
                    VendorActivationCheck::AREAS[$area],
                    $isChecked ? 'complete' : 'incomplete',
                    $lockedVendor->business_name ?: 'an unnamed vendor',
                ),
                'description' => 'An administrator updated one of the four activation readiness checks. Vendor activation remains a separate explicit action.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $lockedApplication->getKey(),
                'subject_label' => $lockedApplication->business_name ?: $lockedVendor->business_name,
                'context' => $lockedApplication->category_label,
                'metadata' => [
                    'application_id' => $lockedApplication->getKey(),
                    'vendor_id' => $lockedVendor->getKey(),
                    'area' => $area,
                    'is_checked' => $isChecked,
                    'prerequisites_met' => $areaEvaluation['prerequisites_met'],
                ],
            ], $actor);

            return $check->fresh(['vendor', 'checkedBy']);
        }, attempts: 3);
    }

    /**
     * Explicitly activate an approved live vendor after re-evaluating all four
     * automated prerequisites and verifying all four checks are complete.
     *
     * @throws ValidationException
     */
    public function activate(
        VendorApplication $application,
        ?User $actor = null,
        ?string $note = null,
    ): Vendor {
        $note = $this->normalizeNote($note, self::MAX_ACTIVATION_NOTE_LENGTH, 'The activation note may not be longer than 2000 characters.');

        $activated = DB::transaction(function () use ($application, $actor, $note): Vendor {
            $lockedApplication = $this->lockLiveApplication($application);
            $lockedVendor = $this->lockLinkedVendor($lockedApplication);

            $this->ensureApprovedAndNotActive($lockedApplication, $lockedVendor, 'Only approved, not-yet-active vendors may be activated.');

            $lockedVendor->load('user');
            $latestDocument = $this->lockLatestVerificationDocument($lockedApplication);
            $existingChecks = VendorActivationCheck::query()
                ->where('vendor_id', $lockedVendor->getKey())
                ->lockForUpdate()
                ->get()
                ->keyBy('area');

            $evaluation = $this->buildEvaluation(
                $lockedApplication,
                $lockedVendor,
                $lockedVendor->user,
                $latestDocument,
                $existingChecks,
            );

            $errors = [];

            foreach (VendorActivationCheck::AREAS as $area => $label) {
                $check = $evaluation['checks'][$area];

                if (! $check['prerequisites_met']) {
                    $errors[$area] = $check['issues'][0] ?? sprintf('%s prerequisites are not met.', $label);
                } elseif (! $check['is_checked']) {
                    $errors[$area] = sprintf('%s must be checked before activating this vendor.', $label);
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }

            $lockedVendor->activation_status = 'active';
            $lockedVendor->activated_at = now();
            $lockedVendor->activated_by = $actor?->getKey();
            $lockedVendor->save();

            $lockedApplication->events()->create([
                'type' => 'activated',
                'from_status' => 'approved',
                'to_status' => 'approved',
                'actor_id' => $actor?->getKey(),
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'note' => $note,
                'metadata' => [
                    'vendor_id' => $lockedVendor->getKey(),
                    'activation_status' => 'active',
                ],
            ]);

            $this->auditLogger->record([
                'domain' => 'ven',
                'severity' => 'info',
                'action' => 'vendor.application.activated',
                'actor_name' => $this->actorName($actor),
                'actor_role' => $this->actorRole($actor),
                'title' => 'Vendor Activated',
                'summary' => sprintf(
                    'Vendor %s activated and made publicly visible.',
                    $lockedVendor->business_name ?: 'an unnamed vendor',
                ),
                'description' => 'All four activation readiness checks and automated prerequisites were verified inside a transaction and the vendor was explicitly activated.',
                'subject_type' => 'vendor_application',
                'subject_id' => (string) $lockedApplication->getKey(),
                'subject_label' => $lockedApplication->business_name ?: $lockedVendor->business_name,
                'context' => $lockedApplication->category_label,
                'metadata' => [
                    'application_id' => $lockedApplication->getKey(),
                    'vendor_id' => $lockedVendor->getKey(),
                    'application_status' => (string) $lockedApplication->status,
                    'verification_status' => (string) $lockedVendor->verification_status,
                    'activation_status' => 'active',
                    'checks_completed' => count(VendorActivationCheck::AREAS),
                ],
            ], $actor);

            return $lockedVendor->fresh(['user', 'application', 'activationChecks']);
        }, attempts: 3);

        $activated->user?->notify(VendorActivated::fromVendor($activated));

        $this->notifyAdminsOfActivation($activated, $actor);

        return $activated;
    }

    /**
     * Send an informational system alert to every administrator after a
     * vendor storefront becomes live.
     */
    private function notifyAdminsOfActivation(Vendor $vendor, ?User $actor): void
    {
        $notification = SystemAlert::vendorActivated(
            $vendor,
            $vendor->application?->getKey(),
            $actor?->name,
        );

        User::query()
            ->where('role', 'admin')
            ->get()
            ->each(fn (User $admin) => $admin->notify($notification));
    }

    /**
     * Build the full evaluation payload from preloaded models without leaking
     * private storage paths or filenames.
     *
     * @param  Collection<string, VendorActivationCheck>  $savedChecks
     * @return array{
     *     application_id: int,
     *     vendor_id: int|null,
     *     application_status: string,
     *     verification_status: string|null,
     *     activation_status: string|null,
     *     all_prerequisites_met: bool,
     *     all_checks_completed: bool,
     *     is_eligible_for_activation: bool,
     *     checks: array<string, array{
     *         area: string,
     *         label: string,
     *         prerequisites_met: bool,
     *         issues: list<string>,
     *         is_checked: bool,
     *         checked_at: mixed,
     *         checked_by: int|null,
     *         note: string|null,
     *         using_default_cover: bool
     *     }>
     * }
     */
    private function buildEvaluation(
        VendorApplication $application,
        ?Vendor $vendor,
        ?User $user,
        ?VendorApplicationDocument $latestDocument,
        $savedChecks,
    ): array {
        $areaIssues = [
            'vendor_account_readiness' => $this->evaluateVendorAccount($vendor, $user),
            'business_profile_completeness' => $this->evaluateBusinessProfile($vendor),
            'required_document_readiness' => $this->evaluateRequiredDocument($application, $latestDocument),
            'public_profile_readiness' => $this->evaluatePublicProfile($application, $vendor),
        ];

        $usingDefaultCover = $this->isUsingDefaultCover($vendor);
        $checks = [];
        $allPrerequisitesMet = true;
        $allChecksCompleted = true;

        foreach (VendorActivationCheck::AREAS as $area => $label) {
            $issues = $areaIssues[$area];
            $prerequisitesMet = $issues === [];
            /** @var VendorActivationCheck|null $saved */
            $saved = $savedChecks->get($area);
            $isChecked = (bool) ($saved?->is_checked ?? false);

            if (! $prerequisitesMet) {
                $allPrerequisitesMet = false;
            }

            if (! $isChecked) {
                $allChecksCompleted = false;
            }

            $checks[$area] = [
                'area' => $area,
                'label' => $label,
                'prerequisites_met' => $prerequisitesMet,
                'issues' => $issues,
                'is_checked' => $isChecked,
                'checked_at' => $saved?->checked_at,
                'checked_by' => $saved?->checked_by !== null ? (int) $saved->checked_by : null,
                'note' => $saved?->note,
                'using_default_cover' => $area === 'public_profile_readiness' ? $usingDefaultCover : false,
            ];
        }

        $isEligible = $application->status === 'approved'
            && $vendor !== null
            && $vendor->verification_status === 'approved'
            && $vendor->activation_status !== 'active'
            && $allPrerequisitesMet
            && $allChecksCompleted;

        return [
            'application_id' => (int) $application->getKey(),
            'vendor_id' => $vendor?->getKey() !== null ? (int) $vendor->getKey() : null,
            'application_status' => (string) $application->status,
            'verification_status' => $vendor?->verification_status !== null ? (string) $vendor->verification_status : null,
            'activation_status' => $vendor?->activation_status !== null ? (string) $vendor->activation_status : null,
            'all_prerequisites_met' => $allPrerequisitesMet,
            'all_checks_completed' => $allChecksCompleted,
            'is_eligible_for_activation' => $isEligible,
            'checks' => $checks,
        ];
    }

    /**
     * Evaluate vendor account readiness (does not require email_verified_at).
     *
     * @return list<string>
     */
    private function evaluateVendorAccount(?Vendor $vendor, ?User $user): array
    {
        $issues = [];

        if ($vendor === null) {
            return ['No linked vendor profile exists for this application.'];
        }

        if ($user === null) {
            $issues[] = 'Linked vendor user account is missing.';
        } else {
            if ($user->role !== 'vendor') {
                $issues[] = 'Linked user account must have the vendor role.';
            }

            if ($this->isBlank($user->name)) {
                $issues[] = 'Vendor account name is required.';
            }

            if ($this->isBlank($user->email)) {
                $issues[] = 'Vendor account email is required.';
            }
        }

        if ($vendor->terms_accepted_at === null) {
            $issues[] = 'Vendor terms acceptance timestamp is required.';
        }

        return $issues;
    }

    /**
     * Evaluate business profile completeness against canonical rules.
     *
     * @return list<string>
     */
    private function evaluateBusinessProfile(?Vendor $vendor): array
    {
        if ($vendor === null) {
            return ['No linked vendor profile exists for this application.'];
        }

        $issues = [];

        $requiredTextFields = [
            'business_name' => 'Business name is required.',
            'category' => 'Business category is required.',
            'location' => 'Business location is required.',
            'vendor_type' => 'Vendor type is required.',
            'description' => 'Business description is required.',
            'business_registration_no' => 'Business registration number is required.',
            'contact_phone' => 'Business contact phone is required.',
            'contact_email' => 'Business contact email is required.',
        ];

        foreach ($requiredTextFields as $field => $message) {
            if ($this->isBlank($vendor->{$field})) {
                $issues[] = $message;
            }
        }

        if (! $this->isBlank($vendor->category)) {
            $rawCategory = strtolower(trim((string) $vendor->category));
            $canonicalCategory = Vendor::normalizeCategory($rawCategory);

            if ($canonicalCategory === null || $canonicalCategory !== $rawCategory) {
                $issues[] = 'Business category must match a canonical WeddingSphere category.';
            }
        }

        if ($vendor->starting_price === null || ! is_numeric($vendor->starting_price) || (float) $vendor->starting_price < 0) {
            $issues[] = 'Starting price must be present and non-negative.';
        }

        return $issues;
    }

    /**
     * Evaluate required verification document readiness without leaking paths.
     *
     * @return list<string>
     */
    private function evaluateRequiredDocument(
        VendorApplication $application,
        ?VendorApplicationDocument $latestDocument,
    ): array {
        if (! in_array($application->record_origin, array_keys(VendorApplication::ORIGINS), true) || $application->vendor_id === null) {
            return ['A linked vendor application is required.'];
        }

        if ($latestDocument === null) {
            return ['A verification document must be uploaded and accepted.'];
        }

        $issues = [];

        if ($latestDocument->review_status !== 'accepted') {
            $issues[] = 'The latest verification document must be accepted before activation.';
        }

        if ($latestDocument->disk !== VendorApplicationDocumentService::PRIVATE_DISK) {
            $issues[] = 'The accepted verification document must be stored on the private local disk.';

            return $issues;
        }

        $path = (string) ($latestDocument->path ?? '');

        if (! $this->isValidPrivateDocumentPath($application, $path)) {
            $issues[] = 'The accepted verification document storage location is invalid.';
        }

        return $issues;
    }

    /**
     * Evaluate public storefront readiness. A custom cover/sample image is
     * optional because the category default editorial image fallback is used.
     *
     * @return list<string>
     */
    private function evaluatePublicProfile(VendorApplication $application, ?Vendor $vendor): array
    {
        if ($vendor === null) {
            return ['No linked vendor profile exists for this application.'];
        }

        $issues = [];

        $slug = is_string($vendor->slug) ? trim($vendor->slug) : '';
        if ($slug === '' || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1) {
            $issues[] = 'Vendor public slug is missing or invalid.';
        }

        if ($this->isBlank($vendor->business_name)) {
            $issues[] = 'Public business name is required.';
        }

        if ($this->isBlank($vendor->description)) {
            $issues[] = 'Public business description is required.';
        }

        if ($this->isBlank($vendor->category)) {
            $issues[] = 'Public business category is required.';
        } else {
            $rawCategory = strtolower(trim((string) $vendor->category));
            $canonicalCategory = Vendor::normalizeCategory($rawCategory);

            if ($canonicalCategory === null || $canonicalCategory !== $rawCategory) {
                $issues[] = 'Public business category must match a canonical WeddingSphere category.';
            }
        }

        if ($this->isBlank($vendor->location)) {
            $issues[] = 'Public business location is required.';
        }

        if ($vendor->starting_price === null || ! is_numeric($vendor->starting_price) || (float) $vendor->starting_price < 0) {
            $issues[] = 'Public starting price must be present and non-negative.';
        }

        if ($application->status !== 'approved') {
            $issues[] = 'The vendor application must be approved before activation.';
        }

        if ($vendor->verification_status !== 'approved') {
            $issues[] = 'The vendor verification status must be approved before activation.';
        }

        return $issues;
    }

    /**
     * Verify a verification document path is syntactically safe, strictly
     * inside `vendor-docs/applications/{application_id}/`, and present on the
     * private local disk without symlink escape.
     */
    private function isValidPrivateDocumentPath(VendorApplication $application, string $path): bool
    {
        $expectedPrefix = 'vendor-docs/applications/'.$application->getKey().'/';

        if (
            $path === ''
            || str_contains($path, "\0")
            || str_contains($path, '\\')
            || str_starts_with($path, '/')
            || ! str_starts_with($path, $expectedPrefix)
        ) {
            return false;
        }

        $relative = substr($path, strlen($expectedPrefix));

        if ($relative === '' || str_contains($relative, '/')) {
            return false;
        }

        foreach (explode('/', $path) as $segment) {
            if ($segment === '' || $segment === '.' || $segment === '..') {
                return false;
            }
        }

        $disk = Storage::disk(VendorApplicationDocumentService::PRIVATE_DISK);

        if (! $disk->exists($path)) {
            return false;
        }

        $realApplicationRoot = realpath($disk->path('vendor-docs/applications/'.$application->getKey()));
        $realFilePath = realpath($disk->path($path));

        return is_string($realApplicationRoot)
            && is_string($realFilePath)
            && str_starts_with(
                $realFilePath,
                rtrim($realApplicationRoot, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR,
            );
    }

    private function isUsingDefaultCover(?Vendor $vendor): bool
    {
        if ($vendor === null) {
            return true;
        }

        if (! $this->isBlank($vendor->cover_image_path)) {
            return false;
        }

        $samples = is_array($vendor->starter_samples) ? $vendor->starter_samples : [];

        return $samples === [];
    }

    private function loadLiveApplication(VendorApplication $application): VendorApplication
    {
        return VendorApplication::query()
            ->whereKey($application->getKey())
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->with(['vendor.user', 'vendor.activationChecks'])
            ->firstOrFail();
    }

    private function lockLiveApplication(VendorApplication $application): VendorApplication
    {
        return VendorApplication::query()
            ->whereKey($application->getKey())
            ->whereIn('record_origin', array_keys(VendorApplication::ORIGINS))
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function lockLinkedVendor(VendorApplication $application): Vendor
    {
        if ($application->vendor_id === null) {
            throw ValidationException::withMessages([
                'vendor' => 'No linked vendor profile exists for this application.',
            ]);
        }

        $vendor = Vendor::query()
            ->whereKey($application->vendor_id)
            ->lockForUpdate()
            ->first();

        if ($vendor === null) {
            throw ValidationException::withMessages([
                'vendor' => 'No linked vendor profile exists for this application.',
            ]);
        }

        return $vendor;
    }

    private function ensureApprovedAndNotActive(
        VendorApplication $application,
        Vendor $vendor,
        string $statusMessage,
    ): void {
        if ($application->status !== 'approved' || $vendor->verification_status !== 'approved') {
            throw ValidationException::withMessages([
                'status' => $statusMessage,
            ]);
        }

        if ($vendor->activation_status === 'active') {
            throw ValidationException::withMessages([
                'activation_status' => 'This vendor has already been activated.',
            ]);
        }
    }

    private function latestVerificationDocument(VendorApplication $application): ?VendorApplicationDocument
    {
        return VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->getKey())
            ->where('document_type', self::REQUIRED_DOCUMENT_TYPE)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->first();
    }

    private function lockLatestVerificationDocument(VendorApplication $application): ?VendorApplicationDocument
    {
        return VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->getKey())
            ->where('document_type', self::REQUIRED_DOCUMENT_TYPE)
            ->orderByDesc('version')
            ->orderByDesc('id')
            ->lockForUpdate()
            ->first();
    }

    private function normalizeNote(?string $note, int $maxLength, string $maxMessage): ?string
    {
        if ($note === null) {
            return null;
        }

        $trimmed = trim($note);

        if ($trimmed === '') {
            return null;
        }

        if (mb_strlen($trimmed) > $maxLength) {
            throw ValidationException::withMessages([
                'note' => $maxMessage,
            ]);
        }

        return $trimmed;
    }

    private function isBlank(mixed $value): bool
    {
        return ! is_string($value) || trim($value) === '';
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
