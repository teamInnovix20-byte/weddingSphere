<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Services\VendorApplicationDocumentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Replaces the legacy incomplete `application_demo` cohort with exactly 15
 * complete, linked, fictional Sri Lankan vendor applications covering all
 * Stage 3–6 workflow states.
 *
 * Safety guarantees:
 * - Refuses to run in production.
 * - Uses a PostgreSQL transaction-scoped advisory lock when available.
 * - Only deletes records belonging to `record_origin = 'application_demo'`
 *   and their exclusively owned demo vendor/user records (never touching the
 *   26 legacy directory vendors, live applications, real accounts, or the
 *   central AuditLog ledger).
 * - Stores fictional PDF verification documents exclusively on the private
 *   `local` disk under `vendor-docs/applications/{application_id}/{uuid}.pdf`.
 * - Cleans up newly written private files if the transaction fails.
 * - Safe to re-run repeatedly without creating duplicate records.
 *
 * Run explicitly with:
 *   php artisan db:seed --class=VendorApplicationDemoSeeder
 */
class VendorApplicationDemoSeeder extends Seeder
{
    /**
     * Fixed bigint key for pg_advisory_xact_lock(): "WS_S7DEM" in hex.
     */
    private const SEEDER_LOCK_KEY = 0x57535F533744454D;

    /**
     * Email prefix used exclusively for demo vendor accounts created here.
     */
    public const DEMO_EMAIL_PREFIX = 'demo.vendor.';

    /**
     * Safe non-routable email domain used for all demo vendor accounts.
     */
    public const DEMO_EMAIL_DOMAIN = '@example.lk';

    /**
     * Protected legacy directory vendor slugs that must never be touched.
     *
     * @var list<string>
     */
    private const PROTECTED_LEGACY_SLUGS = [
        'lotus-pavilion-grand-ballroom',
        'silver-frame-studios',
        'spice-route-catering',
        'blush-bloom-floral-design',
        'galle-fort-heritage-courtyard',
        'glow-bridal-studio',
        'poruwa-stories-photography',
        'kandyan-heirloom-jewellers',
        'saree-couture-by-ishara',
        'hill-country-tea-estate-gardens',
        'kandyan-feast-caterers',
        'the-sugar-lotus-cakery',
        'negombo-lagoon-beach-resort',
        'raga-wedding-band',
        'coastal-light-films',
        'jaffna-hearth-kitchen',
        'poruwa-dreams-decor',
        'nilus-bridal-artistry',
        'vintage-wheels-wedding-cars',
        'inkwell-lotus-stationery',
        'ceylon-table-banquets',
        'baila-beats-dj-collective',
        'pixel-petal',
        'sacred-grove-garden-venue',
        'sunset-mandap-studio',
        'trinco-bay-photography',
    ];

    /**
     * Reviewer label recorded on historical demo events (no fabricated Admin user link).
     */
    private const DEMO_REVIEWER_NAME = 'Demo Verification Reviewer';

    private const DEMO_REVIEWER_ROLE = 'admin';

    /**
     * Run the database seed.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('VendorApplicationDemoSeeder must not be run in production.');
        }

        $disk = Storage::disk(VendorApplicationDocumentService::PRIVATE_DISK);
        $oldAppDirectories = [];
        $createdFiles = [];

        try {
            DB::transaction(function () use ($disk, &$oldAppDirectories, &$createdFiles): void {
                $this->lockSeeder();

                $oldAppDirectories = $this->removeExistingDemoCohort();

                $scenarios = $this->scenarios();
                $categoryLabels = Vendor::allCategoryLabels();
                $baseTime = Carbon::parse('2026-12-01 09:00:00', 'UTC');

                foreach ($scenarios as $index => $scenario) {
                    $canonicalCategory = Vendor::normalizeCategory($scenario['category']);

                    if ($canonicalCategory === null || $canonicalCategory !== $scenario['category']) {
                        throw new RuntimeException('Non-canonical category slug in demo scenario: '.$scenario['category']);
                    }

                    $submittedAt = (clone $baseTime)->addHours($index * 18);
                    $email = self::DEMO_EMAIL_PREFIX.$scenario['key'].self::DEMO_EMAIL_DOMAIN;

                    $user = User::create([
                        'name' => $scenario['owner_name'],
                        'email' => $email,
                        'phone' => $scenario['phone'],
                        'password' => Hash::make(Str::random(32)),
                        'role' => 'vendor',
                        'email_verified_at' => null,
                        'created_at' => $submittedAt,
                        'updated_at' => $submittedAt,
                    ]);

                    $vendor = Vendor::create([
                        'user_id' => $user->getKey(),
                        'business_name' => $scenario['business_name'],
                        'slug' => 'demo-'.$scenario['key'],
                        'vendor_type' => $scenario['vendor_type'],
                        'category' => $canonicalCategory,
                        'location' => $scenario['location'],
                        'island_wide' => (bool) ($scenario['island_wide'] ?? false),
                        'description' => $scenario['description'],
                        'starting_price' => $scenario['starting_price'],
                        'price_note' => $scenario['price_note'],
                        'highlights' => $scenario['specialties'],
                        'specialties' => $scenario['specialties'],
                        'service_specs' => $scenario['service_specs'] ?? null,
                        'delivery_setup' => $scenario['delivery_setup'] ?? null,
                        'business_registration_no' => $scenario['br_number'],
                        'verification_doc_path' => null,
                        'contact_phone' => $scenario['phone'],
                        'contact_email' => $email,
                        'website_url' => null,
                        'cover_image_path' => null,
                        'starter_samples' => [],
                        'rating' => 0,
                        'reviews_count' => 0,
                        'verification_status' => $scenario['verification_status'],
                        'activation_status' => 'not_ready',
                        'activated_at' => null,
                        'activated_by' => null,
                        'is_featured' => false,
                        'terms_accepted_at' => $submittedAt,
                        'created_at' => $submittedAt,
                        'updated_at' => $submittedAt,
                    ]);

                    $application = VendorApplication::create([
                        'vendor_id' => $vendor->getKey(),
                        'user_id' => $user->getKey(),
                        'record_origin' => 'application_demo',
                        'demo_key' => 'stage7-'.$scenario['key'],
                        'status' => $scenario['status'],
                        'business_name' => $vendor->business_name,
                        'owner_name' => $scenario['owner_name'],
                        'headline' => $scenario['headline'],
                        'vendor_type' => $vendor->vendor_type,
                        'category' => $canonicalCategory,
                        'category_label' => $categoryLabels[$canonicalCategory] ?? ucfirst($canonicalCategory),
                        'location' => $scenario['location'],
                        'location_label' => $scenario['location_label'],
                        'contact_email' => $email,
                        'contact_phone' => $scenario['phone'],
                        'description' => $scenario['description'],
                        'starting_price' => $scenario['starting_price'],
                        'price_note' => $scenario['price_note'],
                        'highlights' => $scenario['specialties'],
                        'specialties' => $scenario['specialties'],
                        'service_specs' => $scenario['service_specs'] ?? null,
                        'delivery_setup' => $scenario['delivery_setup'] ?? null,
                        'created_at' => $submittedAt,
                        'updated_at' => $submittedAt,
                    ]);

                    $previousDocument = null;
                    $latestPath = null;
                    $documentsByVersion = [];

                    foreach ($scenario['documents'] as $docSpec) {
                        $docCreatedAt = (clone $submittedAt)->addHours($docSpec['offset_hours']);
                        $docReviewedAt = isset($docSpec['reviewed_offset_hours'])
                            ? (clone $submittedAt)->addHours($docSpec['reviewed_offset_hours'])
                            : null;

                        $uuid = $this->deterministicUuid($scenario['key'].'-v'.$docSpec['version']);
                        $relativePath = 'vendor-docs/applications/'.$application->getKey().'/'.$uuid.'.pdf';
                        $pdfBytes = $this->buildSamplePdf(
                            $scenario['business_name'],
                            $scenario['owner_name'],
                            $scenario['location_label'],
                            $scenario['br_number'],
                            $docSpec['version'],
                        );

                        if (! $disk->put($relativePath, $pdfBytes)) {
                            throw new RuntimeException('Unable to write fictional demo document to private storage.');
                        }

                        $createdFiles[] = $relativePath;

                        $document = VendorApplicationDocument::create([
                            'vendor_application_id' => $application->getKey(),
                            'document_type' => 'verification_document',
                            'version' => $docSpec['version'],
                            'supersedes_id' => $previousDocument?->getKey(),
                            'disk' => VendorApplicationDocumentService::PRIVATE_DISK,
                            'path' => $relativePath,
                            'original_name' => $docSpec['original_name'],
                            'mime' => 'application/pdf',
                            'size' => strlen($pdfBytes),
                            'uploaded_by' => $user->getKey(),
                            'review_status' => $docSpec['review_status'],
                            'reviewed_by' => null,
                            'reviewed_at' => $docReviewedAt,
                            'review_note' => $docSpec['review_note'] ?? null,
                            'created_at' => $docCreatedAt,
                            'updated_at' => $docReviewedAt ?? $docCreatedAt,
                        ]);

                        $documentsByVersion[$docSpec['version']] = $document;
                        $previousDocument = $document;
                        $latestPath = $relativePath;
                    }

                    if ($latestPath !== null) {
                        $vendor->update(['verification_doc_path' => $latestPath]);
                    }

                    foreach ($scenario['events'] as $eventSpec) {
                        $eventAt = (clone $submittedAt)->addHours($eventSpec['offset_hours']);
                        $isVendorActor = $eventSpec['actor'] === 'vendor';
                        $eventMeta = $eventSpec['metadata'] ?? null;

                        if (isset($eventSpec['document_version'], $documentsByVersion[$eventSpec['document_version']])) {
                            $doc = $documentsByVersion[$eventSpec['document_version']];
                            $eventMeta = array_merge($eventMeta ?? [], [
                                'document_id' => $doc->getKey(),
                                'document_type' => $doc->document_type,
                                'version' => $doc->version,
                            ]);
                        }

                        $application->events()->create([
                            'type' => $eventSpec['type'],
                            'from_status' => $eventSpec['from_status'],
                            'to_status' => $eventSpec['to_status'],
                            'actor_id' => $isVendorActor ? $user->getKey() : null,
                            'actor_name' => $isVendorActor ? $user->name : self::DEMO_REVIEWER_NAME,
                            'actor_role' => $isVendorActor ? 'vendor' : self::DEMO_REVIEWER_ROLE,
                            'note' => $eventSpec['note'] ?? null,
                            'metadata' => $eventMeta,
                            'created_at' => $eventAt,
                        ]);
                    }

                    if ($scenario['status'] === 'approved' && isset($scenario['checked_areas'])) {
                        $checkBase = (clone $submittedAt)->addHours(48);

                        foreach (VendorActivationCheck::AREAS as $area => $label) {
                            $checked = in_array($area, $scenario['checked_areas'], true);

                            VendorActivationCheck::create([
                                'vendor_id' => $vendor->getKey(),
                                'area' => $area,
                                'is_checked' => $checked,
                                'checked_at' => $checked ? (clone $checkBase)->addMinutes(15) : null,
                                'checked_by' => null,
                                'note' => $checked ? 'Verified in fictional demo review.' : null,
                            ]);
                        }
                    }
                }
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($createdFiles !== []) {
                $disk->delete($createdFiles);
            }

            throw $exception;
        }

        // Remove private storage directories of the replaced demo applications
        // only after the replacement transaction commits cleanly.
        foreach ($oldAppDirectories as $directory) {
            $disk->deleteDirectory($directory);
        }
    }

    /**
     * Delete only existing `application_demo` applications and their
     * exclusively owned demo vendor/user rows. Returns their old private
     * document directory paths for post-commit cleanup.
     *
     * @return list<string>
     */
    private function removeExistingDemoCohort(): array
    {
        $demoApps = VendorApplication::query()
            ->where('record_origin', 'application_demo')
            ->get(['id', 'vendor_id', 'user_id']);

        if ($demoApps->isEmpty()) {
            return [];
        }

        $demoAppIds = $demoApps->pluck('id')->all();
        $oldDirectories = array_map(
            fn (int $id): string => 'vendor-docs/applications/'.$id,
            $demoAppIds,
        );

        $candidateVendorIds = $demoApps->pluck('vendor_id')->filter()->unique()->values()->all();
        $candidateUserIds = $demoApps->pluck('user_id')->filter()->unique()->values()->all();

        // Deleting demo applications cascades to their documents and events.
        VendorApplication::query()
            ->whereIn('id', $demoAppIds)
            ->where('record_origin', 'application_demo')
            ->delete();

        if ($candidateVendorIds !== []) {
            $vendorIdsToDelete = Vendor::query()
                ->whereIn('id', $candidateVendorIds)
                ->whereNotIn('slug', self::PROTECTED_LEGACY_SLUGS)
                ->whereDoesntHave('application')
                ->where('contact_email', 'like', self::DEMO_EMAIL_PREFIX.'%'.self::DEMO_EMAIL_DOMAIN)
                ->pluck('id')
                ->all();

            if ($vendorIdsToDelete !== []) {
                VendorActivationCheck::query()->whereIn('vendor_id', $vendorIdsToDelete)->delete();
                Vendor::query()->whereIn('id', $vendorIdsToDelete)->delete();
            }
        }

        if ($candidateUserIds !== []) {
            User::query()
                ->whereIn('id', $candidateUserIds)
                ->where('role', 'vendor')
                ->where('email', 'like', self::DEMO_EMAIL_PREFIX.'%'.self::DEMO_EMAIL_DOMAIN)
                ->whereDoesntHave('vendor')
                ->whereDoesntHave('vendorApplications')
                ->delete();
        }

        return $oldDirectories;
    }

    /**
     * Acquire a transaction-scoped advisory lock on PostgreSQL so concurrent
     * seeder runs cannot interleave.
     */
    private function lockSeeder(): void
    {
        if (DB::connection()->getDriverName() === 'pgsql') {
            DB::select('SELECT pg_advisory_xact_lock(CAST(? AS bigint))', [self::SEEDER_LOCK_KEY]);
        }
    }

    /**
     * Generate a deterministic RFC 4122-style UUID string from a scenario seed.
     */
    private function deterministicUuid(string $seed): string
    {
        $hash = hash('sha256', 'weddingsphere-stage7-demo|'.$seed);

        return sprintf(
            '%s-%s-4%s-a%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            substr($hash, 17, 3),
            substr($hash, 20, 12),
        );
    }

    /**
     * Build a minimal, valid, entirely fictional PDF document suitable for
     * private storage demonstration and attachment download verification.
     */
    private function buildSamplePdf(
        string $businessName,
        string $ownerName,
        string $district,
        string $brNumber,
        int $version,
    ): string {
        $escape = static fn (string $value): string => str_replace(
            ['\\', '(', ')'],
            ['\\\\', '\\(', '\\)'],
            preg_replace('/[^\x20-\x7E]/', ' ', $value) ?? '',
        );

        $lines = [
            'WeddingSphere Fictional Verification Document (DEMO ONLY)',
            'Business: '.$businessName,
            'Owner: '.$ownerName,
            'District: '.$district.' | Registration Ref: '.$brNumber,
            'Document Version: v'.$version.' (Not a real legal document)',
        ];

        $stream = '';
        $y = 720;

        foreach ($lines as $idx => $line) {
            $fontSize = $idx === 0 ? 14 : 11;
            $stream .= sprintf("BT /F1 %d Tf 54 %d Td (%s) Tj ET\n", $fontSize, $y, $escape($line));
            $y -= ($idx === 0 ? 30 : 22);
        }

        $objects = [
            '1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj',
            '2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj',
            '3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj',
            sprintf("4 0 obj << /Length %d >> stream\n%sendstream endobj", strlen($stream), $stream),
            '5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objects as $object) {
            $offsets[] = strlen($pdf);
            $pdf .= $object."\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= sprintf(
            "trailer << /Size %d /Root 1 0 R >>\nstartxref\n%d\n%%%%EOF\n",
            count($objects) + 1,
            $xrefOffset,
        );

        return $pdf;
    }

    /**
     * Exact 15 fictional Sri Lankan wedding vendor application scenarios
     * spanning canonical categories, districts, vendor types, document
     * versioning, and Stage 3–6 workflow states.
     *
     * @return list<array<string, mixed>>
     */
    private function scenarios(): array
    {
        return [
            // --- 1–3: Pending initial review (v1 submitted) ---
            [
                'key' => 'polonnaruwa-royal-stone-photography',
                'business_name' => 'Royal Stone Photography',
                'owner_name' => 'Dinesh Jayawardena',
                'headline' => 'Heritage temple & lakefront wedding photography',
                'vendor_type' => 'portfolio',
                'category' => 'photography',
                'location' => 'polonnaruwa',
                'location_label' => 'Polonnaruwa',
                'phone' => '+94 77 410 1001',
                'br_number' => 'DEMO-BR-PL-1001',
                'starting_price' => 135000,
                'price_note' => 'Starting package rate',
                'description' => 'Documentary wedding photography inspired by the timeless architecture and natural landscapes of the Cultural Triangle.',
                'specialties' => ['Poruwa Coverage', 'Sunset Pre-Shoots', 'Printed Albums'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'royal-stone-br-v1.pdf', 'review_status' => 'submitted', 'offset_hours' => 0],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                ],
            ],
            [
                'key' => 'gampaha-goldleaf-cinema',
                'business_name' => 'Goldleaf Wedding Cinema',
                'owner_name' => 'Nirosha Fernando',
                'headline' => '4K cinematic wedding films & drone storytelling',
                'vendor_type' => 'portfolio',
                'category' => 'videography',
                'location' => 'gampaha',
                'location_label' => 'Gampaha',
                'phone' => '+94 77 410 1002',
                'br_number' => 'DEMO-BR-GP-1002',
                'starting_price' => 185000,
                'price_note' => 'Starting package rate',
                'description' => 'Full-day wedding cinematography capturing Kandyan, Catholic and Western celebrations across the Western Province.',
                'specialties' => ['Highlight Reels', 'Drone Coverage', 'Same-Day Edits'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'goldleaf-cinema-reg-v1.pdf', 'review_status' => 'submitted', 'offset_hours' => 0],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                ],
            ],
            [
                'key' => 'matale-spice-garden-makeup',
                'business_name' => 'Spice Garden Bridal Makeup',
                'owner_name' => 'Tharushi Wijekoon',
                'headline' => 'Natural-glow bridal makeup & hair artistry',
                'vendor_type' => 'portfolio',
                'category' => 'makeup-artists',
                'location' => 'matale',
                'location_label' => 'Matale',
                'phone' => '+94 77 410 1003',
                'br_number' => 'DEMO-BR-MT-1003',
                'starting_price' => 75000,
                'price_note' => 'Starting package rate',
                'description' => 'Editorial bridal makeup and skin-prep artistry suited for highland ceremonies and tropical outdoor receptions.',
                'specialties' => ['HD Bridal Makeup', 'Hair Styling', 'Trial Sessions'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'spice-garden-makeup-cert-v1.pdf', 'review_status' => 'submitted', 'offset_hours' => 0],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                ],
            ],

            // --- 4–5: Pending with replacement uploaded (v1 superseded, v2 submitted) ---
            [
                'key' => 'vavuniya-thamarai-bridal-dressing',
                'business_name' => 'Thamarai Bridal Dressing',
                'owner_name' => 'Kaviya Subramaniam',
                'headline' => 'Traditional silk saree draping & bridal dressing',
                'vendor_type' => 'portfolio',
                'category' => 'bridal-dressing',
                'location' => 'vavuniya',
                'location_label' => 'Vavuniya',
                'phone' => '+94 77 410 1004',
                'br_number' => 'DEMO-BR-VV-1004',
                'starting_price' => 95000,
                'price_note' => 'Starting package rate',
                'description' => 'Classic Kanchipuram saree draping, traditional jewellery setting and complete Hindu bridal dressing.',
                'specialties' => ['Hindu Bridal Dressing', 'Saree Draping', 'Jewellery Setting'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'thamarai-br-blurry-v1.pdf', 'review_status' => 'superseded', 'offset_hours' => 0, 'reviewed_offset_hours' => 10, 'review_note' => 'Original scan was cut off at the bottom margin.'],
                    ['version' => 2, 'original_name' => 'thamarai-br-clear-v2.pdf', 'review_status' => 'submitted', 'offset_hours' => 22],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 10, 'document_version' => 1, 'note' => 'Original scan was cut off at the bottom margin.'],
                    ['type' => 'documents_submitted', 'from_status' => 'documents_requested', 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 22, 'document_version' => 2, 'note' => 'Uploaded a full-page replacement scan.'],
                ],
            ],
            [
                'key' => 'badulla-tea-trail-cakes',
                'business_name' => 'Tea Trail Wedding Cakes',
                'owner_name' => 'Harsha Wijeratne',
                'headline' => 'Artisan tiered wedding cakes & dessert tables',
                'vendor_type' => 'portfolio',
                'category' => 'wedding-cakes',
                'location' => 'badulla',
                'location_label' => 'Badulla',
                'phone' => '+94 77 410 1005',
                'br_number' => 'DEMO-BR-BD-1005',
                'starting_price' => 58000,
                'price_note' => 'Starting package rate',
                'description' => 'Handcrafted ribbon, fruit and modern fondant wedding cakes baked fresh in the Uva highlands.',
                'specialties' => ['Three-Tier Cakes', 'Sri Lankan Rich Cake', 'Dessert Tables'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'tea-trail-cakes-old-v1.pdf', 'review_status' => 'superseded', 'offset_hours' => 0, 'reviewed_offset_hours' => 8, 'review_note' => 'Please attach the renewed registration copy.'],
                    ['version' => 2, 'original_name' => 'tea-trail-cakes-renewed-v2.pdf', 'review_status' => 'submitted', 'offset_hours' => 20],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 8, 'document_version' => 1, 'note' => 'Please attach the renewed registration copy.'],
                    ['type' => 'documents_submitted', 'from_status' => 'documents_requested', 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 20, 'document_version' => 2, 'note' => 'Renewed certificate uploaded.'],
                ],
            ],

            // --- 6–8: Documents Requested (awaiting vendor replacement upload) ---
            [
                'key' => 'kilinochchi-mullai-floral-atelier',
                'business_name' => 'Mullai Floral Atelier',
                'owner_name' => 'Anitha Selvaraj',
                'headline' => 'Fresh lotus canopies & contemporary floral styling',
                'vendor_type' => 'portfolio',
                'category' => 'floral-decorations',
                'location' => 'kilinochchi',
                'location_label' => 'Kilinochchi',
                'phone' => '+94 77 410 1006',
                'br_number' => 'DEMO-BR-KL-1006',
                'starting_price' => 120000,
                'price_note' => 'Starting package rate',
                'description' => 'Seasonal floral arches, jasmine garlands and handcrafted bouquets tailored for Northern weddings.',
                'specialties' => ['Jasmine Garlands', 'Floral Arches', 'Bridal Bouquets'],
                'status' => 'documents_requested',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'mullai-floral-doc-v1.pdf', 'review_status' => 'changes_requested', 'offset_hours' => 0, 'reviewed_offset_hours' => 12, 'review_note' => 'Registration seal is illegible. Please upload a sharper copy.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 12, 'document_version' => 1, 'note' => 'Registration seal is illegible. Please upload a sharper copy.'],
                ],
            ],
            [
                'key' => 'hambantota-southern-star-sound',
                'business_name' => 'Southern Star Sound Systems',
                'owner_name' => 'Roshan Madushanka',
                'headline' => 'Line-array PA systems & wedding audio engineering',
                'vendor_type' => 'rental',
                'category' => 'sound-systems',
                'location' => 'hambantota',
                'location_label' => 'Hambantota',
                'island_wide' => true,
                'phone' => '+94 77 410 1007',
                'br_number' => 'DEMO-BR-HB-1007',
                'starting_price' => 88000,
                'price_note' => 'Starting rental rate',
                'description' => 'Professional concert-grade sound systems, wireless lapel mics and dedicated audio engineers for beach and hotel weddings.',
                'specialties' => ['Line-Array Audio', 'Wireless Mics', 'Audio Engineers'],
                'delivery_setup' => ['delivery_available' => true, 'setup_included' => true],
                'status' => 'documents_requested',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'southern-star-sound-v1.pdf', 'review_status' => 'changes_requested', 'offset_hours' => 0, 'reviewed_offset_hours' => 14, 'review_note' => 'Uploaded page omits the business name. Please provide the full registration certificate.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 14, 'document_version' => 1, 'note' => 'Uploaded page omits the business name. Please provide the full registration certificate.'],
                ],
            ],
            [
                'key' => 'mullaitivu-lagoon-breeze-tents',
                'business_name' => 'Lagoon Breeze Tent Rentals',
                'owner_name' => 'Pradeep Kumarasamy',
                'headline' => 'Weatherproof marquees & outdoor canopy setups',
                'vendor_type' => 'rental',
                'category' => 'tent-rental',
                'location' => 'mullaitivu',
                'location_label' => 'Mullaitivu',
                'phone' => '+94 77 410 1008',
                'br_number' => 'DEMO-BR-ML-1008',
                'starting_price' => 110000,
                'price_note' => 'Starting rental rate',
                'description' => 'Spacious outdoor wedding marquees, coastal canopies and side-draped structures installed by trained rigging crews.',
                'specialties' => ['Glass Marquees', 'Coastal Canopies', 'Draped Ceilings'],
                'delivery_setup' => ['delivery_available' => true, 'setup_included' => true],
                'status' => 'documents_requested',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'lagoon-breeze-v1.pdf', 'review_status' => 'superseded', 'offset_hours' => 0, 'reviewed_offset_hours' => 6, 'review_note' => 'Initial document was blurry.'],
                    ['version' => 2, 'original_name' => 'lagoon-breeze-v2.pdf', 'review_status' => 'changes_requested', 'offset_hours' => 16, 'reviewed_offset_hours' => 24, 'review_note' => 'Second page is missing the issuing stamp. Please re-upload.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 6, 'document_version' => 1, 'note' => 'Initial document was blurry.'],
                    ['type' => 'documents_submitted', 'from_status' => 'documents_requested', 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 16, 'document_version' => 2, 'note' => 'Uploaded a higher resolution scan.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 24, 'document_version' => 2, 'note' => 'Second page is missing the issuing stamp. Please re-upload.'],
                ],
            ],

            // --- 9–10: Pending with accepted document (awaiting Admin application approval) ---
            [
                'key' => 'kegalle-rubber-grove-banquet-hall',
                'business_name' => 'Rubber Grove Banquet Hall',
                'owner_name' => 'Sanduni Bandara',
                'headline' => 'Estate banquet hall with lush garden lawn',
                'vendor_type' => 'portfolio',
                'category' => 'wedding-halls',
                'location' => 'kegalle',
                'location_label' => 'Kegalle',
                'phone' => '+94 77 410 1009',
                'br_number' => 'DEMO-BR-KG-1009',
                'starting_price' => 450000,
                'price_note' => 'Starting package rate',
                'description' => 'Air-conditioned 300-guest reception hall surrounded by rubber estates, complete with dedicated Poruwa pavilion and ample parking.',
                'specialties' => ['300-Guest Ballroom', 'Poruwa Pavilion', 'Bridal Suite'],
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'rubber-grove-hall-br-v1.pdf', 'review_status' => 'accepted', 'offset_hours' => 0, 'reviewed_offset_hours' => 14, 'review_note' => 'Verification document accepted and legible.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'document_accepted', 'from_status' => 'pending', 'to_status' => 'pending', 'actor' => 'admin', 'offset_hours' => 14, 'document_version' => 1, 'note' => 'Verification document accepted and legible.'],
                ],
            ],
            [
                'key' => 'mannar-pearl-coast-catering',
                'business_name' => 'Pearl Coast Catering',
                'owner_name' => 'Fathima Nizam',
                'headline' => 'Coastal seafood buffets & traditional wedding feasts',
                'vendor_type' => 'service',
                'category' => 'catering',
                'location' => 'mannar',
                'location_label' => 'Mannar',
                'phone' => '+94 77 410 1010',
                'br_number' => 'DEMO-BR-MN-1010',
                'starting_price' => 210000,
                'price_note' => 'Starting package rate',
                'description' => 'Halal and coastal fusion wedding catering featuring fresh lagoon seafood stations and full hospitality staff.',
                'specialties' => ['Seafood Buffets', 'Halal Menus', 'Live Stations'],
                'service_specs' => 'Up to 500 guests, full table service and live stations.',
                'status' => 'pending',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'pearl-coast-old-v1.pdf', 'review_status' => 'superseded', 'offset_hours' => 0, 'reviewed_offset_hours' => 8, 'review_note' => 'Please submit the latest annual certificate.'],
                    ['version' => 2, 'original_name' => 'pearl-coast-renewed-v2.pdf', 'review_status' => 'accepted', 'offset_hours' => 18, 'reviewed_offset_hours' => 28, 'review_note' => 'Updated registration accepted.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 8, 'document_version' => 1, 'note' => 'Please submit the latest annual certificate.'],
                    ['type' => 'documents_submitted', 'from_status' => 'documents_requested', 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 18, 'document_version' => 2, 'note' => 'Submitted renewed annual certificate.'],
                    ['type' => 'document_accepted', 'from_status' => 'pending', 'to_status' => 'pending', 'actor' => 'admin', 'offset_hours' => 28, 'document_version' => 2, 'note' => 'Updated registration accepted.'],
                ],
            ],

            // --- 11–13: Approved – Awaiting Activation (0/4, 2/4, 4/4 readiness checks) ---
            [
                'key' => 'batticaloa-lagoon-song-bands',
                'business_name' => 'Lagoon Song Wedding Band',
                'owner_name' => 'Suresh Anton',
                'headline' => 'Live acoustic & full reception wedding band',
                'vendor_type' => 'service',
                'category' => 'music-bands',
                'location' => 'batticaloa',
                'location_label' => 'Batticaloa',
                'island_wide' => true,
                'phone' => '+94 77 410 1011',
                'br_number' => 'DEMO-BR-BT-1011',
                'starting_price' => 145000,
                'price_note' => 'Starting package rate',
                'description' => 'Seven-piece trilingual live band performing Sinhala, Tamil and English wedding classics for receptions and homecomings.',
                'specialties' => ['Trilingual Sets', '7-Piece Band', 'Reception Acoustics'],
                'service_specs' => '7-piece live ensemble, 4-hour reception set.',
                'status' => 'approved',
                'verification_status' => 'approved',
                'checked_areas' => [],
                'documents' => [
                    ['version' => 1, 'original_name' => 'lagoon-song-band-br-v1.pdf', 'review_status' => 'accepted', 'offset_hours' => 0, 'reviewed_offset_hours' => 10, 'review_note' => 'Document accepted.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'document_accepted', 'from_status' => 'pending', 'to_status' => 'pending', 'actor' => 'admin', 'offset_hours' => 10, 'document_version' => 1, 'note' => 'Document accepted.'],
                    ['type' => 'approved', 'from_status' => 'pending', 'to_status' => 'approved', 'actor' => 'admin', 'offset_hours' => 20, 'note' => 'Approved for activation readiness checks.'],
                ],
            ],
            [
                'key' => 'puttalam-saltwind-lighting-crew',
                'business_name' => 'Saltwind Lighting & Stage',
                'owner_name' => 'Mahesh Rodrigo',
                'headline' => 'Warm fairy-light canopies & stage lighting design',
                'vendor_type' => 'rental',
                'category' => 'lighting',
                'location' => 'puttalam',
                'location_label' => 'Puttalam',
                'phone' => '+94 77 410 1012',
                'br_number' => 'DEMO-BR-PT-1012',
                'starting_price' => 92000,
                'price_note' => 'Starting rental rate',
                'description' => 'Ambient uplighting, fairy-light canopies and intelligent stage lighting packages for coastal and garden weddings.',
                'specialties' => ['Fairy-Light Canopies', 'Stage Uplighting', 'DMX Control'],
                'delivery_setup' => ['delivery_available' => true, 'setup_included' => true],
                'status' => 'approved',
                'verification_status' => 'approved',
                'checked_areas' => [
                    'vendor_account_readiness',
                    'business_profile_completeness',
                ],
                'documents' => [
                    ['version' => 1, 'original_name' => 'saltwind-lighting-v1.pdf', 'review_status' => 'superseded', 'offset_hours' => 0, 'reviewed_offset_hours' => 8, 'review_note' => 'Requested clearer registration copy.'],
                    ['version' => 2, 'original_name' => 'saltwind-lighting-v2.pdf', 'review_status' => 'accepted', 'offset_hours' => 16, 'reviewed_offset_hours' => 24, 'review_note' => 'Replacement document verified and accepted.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 8, 'document_version' => 1, 'note' => 'Requested clearer registration copy.'],
                    ['type' => 'documents_submitted', 'from_status' => 'documents_requested', 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 16, 'document_version' => 2, 'note' => 'Uploaded replacement registration document.'],
                    ['type' => 'document_accepted', 'from_status' => 'pending', 'to_status' => 'pending', 'actor' => 'admin', 'offset_hours' => 24, 'document_version' => 2, 'note' => 'Replacement document verified and accepted.'],
                    ['type' => 'approved', 'from_status' => 'pending', 'to_status' => 'approved', 'actor' => 'admin', 'offset_hours' => 30, 'note' => 'Application approved; awaiting activation.'],
                ],
            ],
            [
                'key' => 'ratnapura-gem-valley-hosts',
                'business_name' => 'Gem Valley Event Hosts',
                'owner_name' => 'Chamara Senanayake',
                'headline' => 'Bilingual wedding MCs & Nekath timeline hosts',
                'vendor_type' => 'service',
                'category' => 'event-hosts',
                'location' => 'ratnapura',
                'location_label' => 'Ratnapura',
                'island_wide' => true,
                'phone' => '+94 77 410 1013',
                'br_number' => 'DEMO-BR-RN-1013',
                'starting_price' => 55000,
                'price_note' => 'Starting package rate',
                'description' => 'Experienced Sinhala and English wedding comperes specializing in smooth Poruwa timelines and warm reception hosting.',
                'specialties' => ['Bilingual MC', 'Poruwa Coordination', 'Reception Hosting'],
                'service_specs' => 'Up to 6 hours full event hosting and timeline coordination.',
                'status' => 'approved',
                'verification_status' => 'approved',
                'checked_areas' => array_keys(VendorActivationCheck::AREAS),
                'documents' => [
                    ['version' => 1, 'original_name' => 'gem-valley-hosts-br-v1.pdf', 'review_status' => 'accepted', 'offset_hours' => 0, 'reviewed_offset_hours' => 10, 'review_note' => 'All verification details confirmed.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'document_accepted', 'from_status' => 'pending', 'to_status' => 'pending', 'actor' => 'admin', 'offset_hours' => 10, 'document_version' => 1, 'note' => 'All verification details confirmed.'],
                    ['type' => 'approved', 'from_status' => 'pending', 'to_status' => 'approved', 'actor' => 'admin', 'offset_hours' => 22, 'note' => 'Approved; ready for final activation.'],
                ],
            ],

            // --- 14–15: Rejected with recorded reasons ---
            [
                'key' => 'kalutara-palm-shade-honeymoons',
                'business_name' => 'Palm Shade Honeymoons',
                'owner_name' => 'Ruwanthi Jayasuriya',
                'headline' => 'Boutique coastal & hill-country honeymoon escapes',
                'vendor_type' => 'portfolio',
                'category' => 'honeymoon-packages',
                'location' => 'kalutara',
                'location_label' => 'Kalutara',
                'phone' => '+94 77 410 1014',
                'br_number' => 'DEMO-BR-KT-1014',
                'starting_price' => 220000,
                'price_note' => 'Starting package rate',
                'description' => 'Curated honeymoon itineraries across Bentota, Ella and overseas island retreats for newly married couples.',
                'specialties' => ['Coastal Retreats', 'Hill Country Escapes', 'Custom Itineraries'],
                'status' => 'rejected',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'palm-shade-honeymoons-v1.pdf', 'review_status' => 'changes_requested', 'offset_hours' => 0, 'reviewed_offset_hours' => 10, 'review_note' => 'Submitted document was expired.'],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'documents_requested', 'from_status' => 'pending', 'to_status' => 'documents_requested', 'actor' => 'admin', 'offset_hours' => 10, 'document_version' => 1, 'note' => 'Submitted document was expired.'],
                    ['type' => 'rejected', 'from_status' => 'documents_requested', 'to_status' => 'rejected', 'actor' => 'admin', 'offset_hours' => 36, 'note' => 'Required valid business registration was not provided before review closure.'],
                ],
            ],
            [
                'key' => 'monaragala-ridge-generator-hire',
                'business_name' => 'Ridge Power Generator Hire',
                'owner_name' => 'Isuru Rathnayake',
                'headline' => 'Silent backup generators for outdoor wedding venues',
                'vendor_type' => 'rental',
                'category' => 'generator-rental',
                'location' => 'monaragala',
                'location_label' => 'Monaragala',
                'phone' => '+94 77 410 1015',
                'br_number' => 'DEMO-BR-MG-1015',
                'starting_price' => 68000,
                'price_note' => 'Starting rental rate',
                'description' => 'Low-noise backup power units and distribution boards delivered and monitored for outdoor receptions.',
                'specialties' => ['Silent Generators', 'Power Distribution', 'On-Site Technicians'],
                'delivery_setup' => ['delivery_available' => true, 'setup_included' => false],
                'status' => 'rejected',
                'verification_status' => 'pending',
                'documents' => [
                    ['version' => 1, 'original_name' => 'ridge-power-doc-v1.pdf', 'review_status' => 'submitted', 'offset_hours' => 0],
                ],
                'events' => [
                    ['type' => 'submitted', 'from_status' => null, 'to_status' => 'pending', 'actor' => 'vendor', 'offset_hours' => 0, 'note' => 'Submitted through vendor registration.'],
                    ['type' => 'rejected', 'from_status' => 'pending', 'to_status' => 'rejected', 'actor' => 'admin', 'offset_hours' => 18, 'note' => 'Business registration details did not match the submitted application record.'],
                ],
            ],
        ];
    }
}
