<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Models\VendorApplicationEvent;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class VendorRegistrationApplicationIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_BYTES = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';

    private function sampleImage(string $name = 'sample1.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(self::PNG_BYTES));
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'business_name' => 'Serendib Heritage Photography',
            'name' => 'Kanishka Alahakoon',
            'location' => 'colombo',
            'price_min' => 125000,
            'phone' => '+94 77 123 4567',
            'br_number' => 'PV 00293481',
            'verification_doc' => UploadedFile::fake()->create('br-cert.pdf', 200, 'application/pdf'),
            'starter_samples' => [
                $this->sampleImage('sample1.png'),
                $this->sampleImage('sample2.png'),
            ],
            'description' => 'Editorial Poruwa and destination wedding photography across Sri Lanka.',
            'specialties' => ['Kandyan Tradition', 'Destination Weddings'],
            'email' => 'bookings@serendibmedia.lk',
            'password' => 'ArtisanPass123!',
            'password_confirmation' => 'ArtisanPass123!',
            'terms_accepted' => '1',
        ], $overrides);
    }

    public function test_registration_creates_linked_user_vendor_and_pending_live_application(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $response = $this->post(route('vendor.register.store'), $this->validPayload());

        $response->assertRedirect(route('vendor.dashboard'));
        $this->assertAuthenticated();

        $user = User::where('email', 'bookings@serendibmedia.lk')->firstOrFail();
        $this->assertSame('vendor', $user->role);

        $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('pending', $vendor->verification_status);
        $this->assertSame('not_ready', $vendor->activation_status);
        $this->assertNull($vendor->activated_at);
        $this->assertFalse(
            Vendor::query()
                ->whereKey($vendor->id)
                ->where('verification_status', 'approved')
                ->where('activation_status', 'active')
                ->exists(),
            'A newly registered vendor must not be publicly visible.'
        );

        $application = VendorApplication::query()->sole();

        $this->assertTrue($application->vendor->is($vendor));
        $this->assertTrue($application->user->is($user));
        $this->assertTrue($vendor->application->is($application));
        $this->assertTrue($user->vendorApplications->contains($application));
        $this->assertSame($vendor->id, $application->vendor_id);
        $this->assertSame($user->id, $application->user_id);
        $this->assertSame('live', $application->record_origin);
        $this->assertNull($application->demo_key);
        $this->assertSame('pending', $application->status);

        $this->assertSame('Serendib Heritage Photography', $application->business_name);
        $this->assertSame('Kanishka Alahakoon', $application->owner_name);
        $this->assertNull($application->headline);
        $this->assertSame('portfolio', $application->vendor_type);
        $this->assertSame('photography', $application->category);
        $this->assertSame('Photography', $application->category_label);
        $this->assertSame('colombo', $application->location);
        $this->assertSame('Colombo', $application->location_label);
        $this->assertSame('bookings@serendibmedia.lk', $application->contact_email);
        $this->assertSame('+94 77 123 4567', $application->contact_phone);
        $this->assertSame('Editorial Poruwa and destination wedding photography across Sri Lanka.', $application->description);
        $this->assertSame('125000.00', $application->starting_price);
        $this->assertSame('Starting package rate', $application->price_note);
        $this->assertSame(['Kandyan Tradition', 'Destination Weddings'], $application->highlights);
        $this->assertSame(['Kandyan Tradition', 'Destination Weddings'], $application->specialties);
        $this->assertNull($application->service_specs);
        $this->assertNull($application->delivery_setup);

        // Snapshot fields mirror the submitted vendor record.
        $this->assertSame($vendor->business_name, $application->business_name);
        $this->assertSame($vendor->category, $application->category);
        $this->assertSame($vendor->location, $application->location);
        $this->assertSame($vendor->contact_email, $application->contact_email);
        $this->assertSame($vendor->contact_phone, $application->contact_phone);

        $this->assertSame(1, Vendor::count());
        $this->assertSame(1, VendorApplication::count());
    }

    public function test_registration_stores_verification_document_privately_with_safe_metadata(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->post(route('vendor.register.store'), $this->validPayload());

        $user = User::where('email', 'bookings@serendibmedia.lk')->firstOrFail();
        $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
        $application = VendorApplication::query()->sole();
        $document = VendorApplicationDocument::query()->sole();

        $this->assertTrue($document->application->is($application));
        $this->assertTrue($document->uploader->is($user));
        $this->assertNull($document->reviewer);
        $this->assertNull($document->supersedes_id);
        $this->assertSame('verification_document', $document->document_type);
        $this->assertSame(1, $document->version);
        $this->assertSame('local', $document->disk);
        $this->assertSame('submitted', $document->review_status);
        $this->assertSame('br-cert.pdf', $document->original_name);
        $this->assertSame('application/pdf', $document->mime);
        $this->assertGreaterThan(0, $document->size);
        $this->assertNull($document->reviewed_by);
        $this->assertNull($document->reviewed_at);

        $prefix = 'vendor-docs/applications/'.$application->id.'/';
        $this->assertStringStartsWith($prefix, $document->path);
        $this->assertStringEndsWith('.pdf', $document->path);
        $this->assertStringNotContainsString('br-cert', $document->path, 'Stored filename must be generated, not the client filename.');
        $this->assertSame($vendor->verification_doc_path, $document->path);

        Storage::disk('local')->assertExists($document->path);

        // The private document must never be placed on the public disk.
        $publicFiles = Storage::disk('public')->allFiles();
        $this->assertCount(2, $publicFiles);
        foreach ($publicFiles as $publicFile) {
            $this->assertStringStartsWith('vendor-samples/', $publicFile);
            $this->assertStringNotContainsString('vendor-docs', $publicFile);
        }
        Storage::disk('public')->assertMissing($document->path);

        // Public cover/portfolio samples stay separate from the private document.
        $this->assertSame('vendor-samples/'.$this->fileNameOnly($vendor->starter_samples[0]), $vendor->starter_samples[0]);
        $this->assertSame($vendor->starter_samples[0], $vendor->cover_image_path);
        $this->assertNotSame($vendor->cover_image_path, $document->path);
    }

    public function test_rental_registration_snapshot_preserves_delivery_and_specialties(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->post(route('vendor.register.store'), $this->validPayload([
            'vendor_type' => 'rental',
            'category' => 'tent-rental',
            'business_name' => 'Lanka Marquee Rentals',
            'name' => 'Suresh Silva',
            'location' => 'islandwide',
            'price_min' => 95000,
            'phone' => '+94 71 888 9999',
            'br_number' => 'BR-778899',
            'verification_doc' => null,
            'starter_samples' => [],
            'description' => 'Glass-top marquees, sound systems, and generator rentals islandwide.',
            'specialties' => ['Glass Marquees', 'Generator Backup'],
            'delivery_available' => '1',
            'setup_included' => '1',
            'email' => 'rent@lankamarquee.lk',
        ]))->assertRedirect(route('vendor.dashboard'));

        $application = VendorApplication::query()->sole();

        $this->assertSame('rental', $application->vendor_type);
        $this->assertSame('tent-rental', $application->category);
        $this->assertSame('Tent Rental', $application->category_label);
        $this->assertSame('islandwide', $application->location);
        $this->assertSame('Islandwide Coverage', $application->location_label);
        $this->assertSame('Starting rental rate', $application->price_note);
        $this->assertSame('95000.00', $application->starting_price);
        $this->assertSame(['Glass Marquees', 'Generator Backup'], $application->highlights);
        $this->assertSame(['Glass Marquees', 'Generator Backup'], $application->specialties);
        $this->assertSame([
            'delivery_available' => true,
            'setup_included' => true,
        ], $application->delivery_setup);
        $this->assertNull($application->service_specs);
        $this->assertSame(0, $application->documents()->count());

        $vendor = $application->vendor;
        $this->assertSame($application->delivery_setup, $vendor->delivery_setup);
        $this->assertNull($vendor->verification_doc_path);
        $this->assertSame(0, VendorApplicationDocument::count());
    }

    public function test_submission_event_and_central_audit_log_are_recorded_with_safe_metadata(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->post(route('vendor.register.store'), $this->validPayload());

        $user = User::where('email', 'bookings@serendibmedia.lk')->firstOrFail();
        $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
        $application = VendorApplication::query()->sole();
        $document = VendorApplicationDocument::query()->sole();

        $this->assertSame(1, VendorApplicationEvent::count());
        $event = VendorApplicationEvent::query()->sole();
        $this->assertTrue($event->application->is($application));
        $this->assertTrue($event->actor->is($user));
        $this->assertSame('submitted', $event->type);
        $this->assertNull($event->from_status);
        $this->assertSame('pending', $event->to_status);
        $this->assertSame($user->id, $event->actor_id);
        $this->assertSame($user->name, $event->actor_name);
        $this->assertSame('vendor', $event->actor_role);
        $this->assertSame([
            'record_origin' => 'live',
            'vendor_id' => $vendor->id,
        ], $event->metadata);

        $this->assertSame(1, AuditLog::count());
        $log = AuditLog::query()->sole();
        $this->assertSame('ven', $log->domain);
        $this->assertSame('info', $log->severity);
        $this->assertSame('vendor.application.submitted', $log->action);
        $this->assertSame('Vendor Application Submitted', $log->title);
        $this->assertSame('human', $log->actor_type);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->name, $log->actor_name);
        $this->assertSame('vendor', $log->actor_role);
        $this->assertSame('vendor_application', $log->subject_type);
        $this->assertSame((string) $application->id, $log->subject_id);
        $this->assertSame('Serendib Heritage Photography', $log->subject_label);
        $this->assertSame('Photography', $log->context);

        $expectedMetadata = [
            'application_id' => $application->id,
            'vendor_id' => $vendor->id,
            'user_id' => $user->id,
            'record_origin' => 'live',
            'status' => 'pending',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'verification_document_id' => $document->id,
            'verification_document_attached' => true,
        ];
        ksort($expectedMetadata);
        $this->assertSame($expectedMetadata, $log->metadata);

        $encodedMetadata = json_encode($log->metadata);
        foreach ([
            'br-cert.pdf',
            $document->path,
            $vendor->business_registration_no,
            $user->email,
            $user->phone,
            'ArtisanPass123!',
        ] as $sensitive) {
            $this->assertStringNotContainsString((string) $sensitive, $encodedMetadata);
        }

        $verification = app(AuditLogger::class)->verifyChain();
        $this->assertTrue($verification['valid']);
        $this->assertSame(1, $verification['checked']);
    }

    public function test_registration_without_document_creates_application_and_event_only(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->post(route('vendor.register.store'), $this->validPayload([
            'verification_doc' => null,
            'starter_samples' => [],
            'email' => 'nodoc@example.lk',
        ]))->assertRedirect(route('vendor.dashboard'));

        $user = User::where('email', 'nodoc@example.lk')->firstOrFail();
        $vendor = Vendor::where('user_id', $user->id)->firstOrFail();
        $application = VendorApplication::query()->sole();

        $this->assertNull($vendor->verification_doc_path);
        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, VendorApplicationEvent::where('type', '!=', 'submitted')->count());
        $this->assertSame(1, $application->events()->count());

        $log = AuditLog::query()->sole();
        $this->assertNull($log->metadata['verification_document_id']);
        $this->assertFalse($log->metadata['verification_document_attached']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failed_registration_rolls_back_records_and_removes_uploaded_files(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        VendorApplicationEvent::creating(function (): void {
            throw new RuntimeException('Simulated application failure.');
        });

        $this->withoutExceptionHandling();

        try {
            $this->post(route('vendor.register.store'), $this->validPayload());
            $this->fail('Expected the simulated failure to abort registration.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated application failure.', $exception->getMessage());
        } finally {
            VendorApplicationEvent::flushEventListeners();
        }

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, VendorApplication::count());
        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, VendorApplicationEvent::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_failure_after_audit_insert_rolls_back_registration_event_and_audit_record(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        Event::listen('eloquent.created: '.AuditLog::class, function (): void {
            throw new RuntimeException('Simulated post-audit failure.');
        });

        $this->withoutExceptionHandling();

        try {
            $this->post(route('vendor.register.store'), $this->validPayload());
            $this->fail('Expected the simulated failure to abort registration.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Simulated post-audit failure.', $exception->getMessage());
        } finally {
            Event::forget('eloquent.created: '.AuditLog::class);
        }

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, VendorApplication::count());
        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, VendorApplicationEvent::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_duplicate_registration_submission_cannot_create_duplicate_application_records(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->post(route('vendor.register.store'), $this->validPayload())
            ->assertRedirect(route('vendor.dashboard'));

        $this->post(route('logout'));

        $response = $this->from(route('vendor.register'))->post(route('vendor.register.store'), $this->validPayload());

        $response->assertRedirect(route('vendor.register'));
        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertSame(1, User::count());
        $this->assertSame(1, Vendor::count());
        $this->assertSame(1, VendorApplication::count());
        $this->assertSame(1, VendorApplicationDocument::count());
        $this->assertSame(1, VendorApplicationEvent::count());
        $this->assertSame(1, AuditLog::count());
        $this->assertCount(2, Storage::disk('public')->allFiles());
        $this->assertCount(1, Storage::disk('local')->allFiles());
    }

    public function test_invalid_or_oversized_verification_documents_are_rejected_without_side_effects(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $this->from(route('vendor.register'))
            ->post(route('vendor.register.store'), $this->validPayload([
                'verification_doc' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
            ]))
            ->assertRedirect(route('vendor.register'))
            ->assertSessionHasErrors('verification_doc');

        $this->from(route('vendor.register'))
            ->post(route('vendor.register.store'), $this->validPayload([
                'verification_doc' => UploadedFile::fake()->create('huge.pdf', 5121, 'application/pdf'),
                'email' => 'oversized@example.lk',
            ]))
            ->assertRedirect(route('vendor.register'))
            ->assertSessionHasErrors('verification_doc');

        $this->assertGuest();
        $this->assertSame(0, User::count());
        $this->assertSame(0, Vendor::count());
        $this->assertSame(0, VendorApplication::count());
        $this->assertSame(0, VendorApplicationDocument::count());
        $this->assertSame(0, VendorApplicationEvent::count());
        $this->assertSame(0, AuditLog::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_registration_leaves_existing_vendors_and_applications_untouched(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $existingOwner = User::factory()->create(['role' => 'vendor']);
        $existingVendor = Vendor::create([
            'user_id' => $existingOwner->id,
            'business_name' => 'Existing Directory Studio',
            'slug' => 'existing-directory-studio',
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'kandy',
            'island_wide' => false,
            'description' => 'Existing vendor record that must not change.',
            'starting_price' => 150000,
            'price_note' => 'Starting package rate',
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ]);
        $before = $existingVendor->fresh()->getAttributes();

        $this->post(route('vendor.register.store'), $this->validPayload([
            'email' => 'newvendor@example.lk',
        ]))->assertRedirect(route('vendor.dashboard'));

        $this->assertSame($before, $existingVendor->fresh()->getAttributes());
        $this->assertNull($existingVendor->fresh()->application);
        $this->assertSame(0, VendorApplication::where('vendor_id', $existingVendor->id)->count());

        $newApplication = VendorApplication::query()->sole();
        $this->assertNotSame($existingVendor->id, $newApplication->vendor_id);
        $this->assertSame(2, Vendor::count());
    }

    private function fileNameOnly(?string $path): string
    {
        return basename((string) $path);
    }
}
