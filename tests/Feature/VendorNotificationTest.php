<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorActivationCheck;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Models\VendorInquiry;
use App\Notifications\BookingUpdatedNotification;
use App\Notifications\InquiryReceived;
use App\Notifications\InquiryResponded;
use App\Notifications\SystemAlert;
use App\Notifications\VendorActivated;
use App\Notifications\VendorApplicationUpdated;
use App\Services\VendorActivationService;
use App\Services\VendorApplicationDecisionService;
use App\Services\VendorApplicationDocumentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VendorNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function makeVendor(array $overrides = []): array
    {
        $owner = User::factory()->create(['role' => 'vendor']);

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => 'Lotus Frame Studio',
            'slug' => 'lotus-frame-studio-'.Str::lower(Str::random(5)),
            'verification_status' => 'approved',
            'activation_status' => 'active',
        ], $overrides));

        return [$owner, $vendor];
    }

    private function makeInquiry(Vendor $vendor, ?User $couple = null, array $overrides = []): VendorInquiry
    {
        return VendorInquiry::create(array_merge([
            'reference_code' => 'WS-INQ-2026-'.Str::upper(Str::random(4)),
            'vendor_id' => $vendor->id,
            'user_id' => $couple?->id,
            'couple_name' => 'Nimali & Kasun',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 123 4567',
            'wedding_date' => now()->addMonths(4)->toDateString(),
            'event_venue' => 'Cinnamon Grand Colombo',
            'package_tier' => 'Signature',
            'package_name' => 'Signature Photography Package',
            'package_price' => 180000,
            'deposit_amount' => 36000,
            'message' => 'We would love to check your availability for our Poruwa ceremony.',
            'status' => 'new',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeNotification(User $user, array $data = [], ?string $readAt = null): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InquiryReceived::class,
            'data' => array_merge([
                'category' => 'inquiries',
                'tone' => 'gold',
                'icon' => 'calendar-check',
                'tag' => 'New Inquiry',
                'title' => 'Test vendor notification',
                'body' => 'Test vendor body',
                'reference' => 'WS-INQ-TEST',
                'action_label' => 'View inquiry',
                'action_url' => route('vendor.notifications'),
                'wedding_id' => null,
                'meta' => [],
            ], $data),
            'read_at' => $readAt,
        ]);
    }

    private function makeApplication(User $owner, Vendor $vendor, array $overrides = [], string $status = 'pending'): VendorApplication
    {
        return VendorApplication::factory()
            ->forVendor($vendor)
            ->create(array_merge([
                'status' => $status,
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => 'Photography',
                'location' => $vendor->location,
                'location_label' => 'Colombo',
            ], $overrides));
    }

    public function test_submitting_a_couple_booking_request_notifies_the_vendor_owner(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        $couple = User::factory()->create(['role' => 'couple']);

        $response = $this->actingAs($couple)->postJson(route('vendors.inquire', $vendor), [
            'couple_name' => 'Nimali & Kasun',
            'email' => 'nimali@example.lk',
            'phone' => '+94 77 123 4567',
            'wedding_date' => now()->addMonths(4)->toDateString(),
            'event_venue' => 'Cinnamon Grand Colombo',
            'package_tier' => 'Signature',
            'message' => 'We would love to check your availability for our Poruwa ceremony.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('redirect_url', fn ($url) => is_string($url) && str_contains($url, 'highlight=WS-BK-'));

        // Signed-in couples create a Booking and trigger the booking alert,
        // not the legacy guest-inquiry alert.
        $this->assertDatabaseCount('vendor_inquiries', 0);
        $booking = Booking::query()->where('vendor_id', $vendor->id)->sole();
        $notification = $owner->notifications()->sole();

        $this->assertSame(BookingUpdatedNotification::class, $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertSame('bookings', $notification->data['category']);
        $this->assertSame('gold', $notification->data['tone']);
        $this->assertSame('Pending Approval', $notification->data['tag']);
        $this->assertSame('New booking request: '.$booking->reference_code, $notification->data['title']);
        $this->assertStringContainsString('Nimali & Kasun requested Signature Photography Package', $notification->data['body']);
        $this->assertSame($booking->reference_code, $notification->data['reference']);
        $this->assertSame(route('vendor.bookings').'#vendor-booking-requests', $notification->data['action_url']);
        $this->assertSame(route('vendor.dashboard').'#vendor-booking-requests', $notification->data['action_url']);
        $this->assertSame($booking->id, $notification->data['meta']['booking_id']);
        $this->assertSame($booking->reference_code, $notification->data['meta']['reference_code']);
        $this->assertSame(Booking::STATUS_PENDING_APPROVAL, $notification->data['meta']['status']);
        $this->assertSame(0, $couple->notifications()->count());
    }

    public function test_vendor_response_notifies_the_couple_and_skips_unchanged_status(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        $couple = User::factory()->create(['role' => 'couple']);
        $inquiry = $this->makeInquiry($vendor, $couple);

        $this->actingAs($owner)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'confirmed'])
            ->assertRedirect();

        $notification = $couple->notifications()->sole();
        $this->assertSame(InquiryResponded::class, $notification->type);
        $this->assertSame('bookings', $notification->data['category']);
        $this->assertSame('green', $notification->data['tone']);
        $this->assertSame('Booking Confirmed', $notification->data['tag']);
        $this->assertSame('Lotus Frame Studio confirmed your booking request', $notification->data['title']);
        $this->assertSame($inquiry->reference_code, $notification->data['reference']);
        $this->assertStringContainsString($inquiry->wedding_date->format('M j, Y'), $notification->data['body']);
        $this->assertSame(route('workspace.bookings.index'), $notification->data['action_url']);
        $this->assertSame('confirmed', $notification->data['meta']['status']);

        // Repeating the same status must not create a duplicate alert.
        $this->actingAs($owner)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->assertSame(1, $couple->notifications()->count());

        $this->actingAs($owner)
            ->patch(route('vendor.inquiries.update', $inquiry), ['status' => 'declined'])
            ->assertRedirect();

        $declined = $couple->notifications()->get()
            ->first(fn ($item) => ($item->data['tag'] ?? null) === 'Booking Declined');
        $this->assertNotNull($declined);
        $this->assertSame('Booking Declined', $declined->data['tag']);
        $this->assertSame('wine', $declined->data['tone']);
        $this->assertSame(route('vendors.explore'), $declined->data['action_url']);
    }

    public function test_vendor_notifications_index_is_scoped_and_filterable(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        [, $otherVendor] = $this->makeVendor(['business_name' => 'Other Atelier']);
        $otherOwner = $otherVendor->user;

        $this->makeNotification($owner, ['category' => 'inquiries', 'title' => 'Vendor inquiry unread']);
        $this->makeNotification($owner, ['category' => 'application', 'title' => 'Vendor application unread', 'tone' => 'green']);
        $this->makeNotification($owner, ['category' => 'inquiries', 'title' => 'Vendor inquiry read'], now()->toDateTimeString());
        $this->makeNotification($otherOwner, ['category' => 'inquiries', 'title' => 'Another vendor private alert']);

        $all = $this->actingAs($owner)->get(route('vendor.notifications'));
        $all->assertOk()
            ->assertSee('Vendor inquiry unread')
            ->assertSee('Vendor application unread')
            ->assertSee('Vendor inquiry read')
            ->assertDontSee('Another vendor private alert')
            ->assertSee(route('vendor.notifications'), false);
        $this->assertSame(['all', 'inquiries', 'application'], $all->viewData('visibleCategories'));

        $inquiries = $this->actingAs($owner)->get(route('vendor.notifications', ['category' => 'inquiries']));
        $inquiries->assertOk();
        $this->assertSame(2, $inquiries->viewData('notifications')->total());
        $inquiries->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertSame('inquiries', $notification->data['category'])
        );

        $unread = $this->actingAs($owner)->get(route('vendor.notifications', ['unread' => 1]));
        $unread->assertOk();
        $this->assertSame(2, $unread->viewData('notifications')->total());
        $unread->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertNull($notification->read_at)
        );

        $this->actingAs($owner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('aria-label="Notifications (2 unread)"', false)
            ->assertSee('Vendor inquiry unread')
            ->assertSee(route('vendor.notifications'), false);

        $otherOwnerNotification = $otherOwner->notifications()->sole();
        $this->actingAs($owner)->patch(route('vendor.notifications.read', $otherOwnerNotification->id))->assertNotFound();
        $this->actingAs($owner)->post(route('vendor.notifications.open', $otherOwnerNotification->id))->assertNotFound();
    }

    public function test_vendor_notifications_can_be_marked_read_opened_and_redirect_safely(): void
    {
        [$owner] = $this->makeVendor();
        $first = $this->makeNotification($owner, ['title' => 'First vendor alert', 'action_url' => route('vendor.dashboard').'#incoming-inquiries-heading']);
        $this->makeNotification($owner, ['title' => 'Second vendor alert']);
        $external = $this->makeNotification($owner, ['title' => 'External vendor alert', 'action_url' => 'https://evil.example/phish']);

        $this->actingAs($owner)
            ->from(route('vendor.notifications'))
            ->patch(route('vendor.notifications.read', $first->id))
            ->assertRedirect(route('vendor.notifications'))
            ->assertSessionHas('status');

        $this->assertNotNull($first->fresh()->read_at);

        $this->actingAs($owner)
            ->post(route('vendor.notifications.open', $first->id))
            ->assertRedirect(route('vendor.dashboard').'#incoming-inquiries-heading');

        $this->actingAs($owner)
            ->post(route('vendor.notifications.open', $external->id))
            ->assertRedirect(route('vendor.notifications'));
        $this->assertNotNull($external->fresh()->read_at);

        $this->actingAs($owner)
            ->from(route('vendor.notifications'))
            ->post(route('vendor.notifications.read-all'))
            ->assertRedirect(route('vendor.notifications'));

        $this->assertSame(0, $owner->unreadNotifications()->count());

        auth()->logout();
        $this->get(route('vendor.notifications'))->assertRedirect(route('login'));
        $this->post(route('vendor.notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_application_decision_and_document_reviews_notify_the_vendor(): void
    {
        [$owner, $vendor] = $this->makeVendor();
        $application = $this->makeApplication($owner, $vendor);

        app(VendorApplicationDecisionService::class)
            ->requestDocuments($application, null, 'Please upload a clearer business registration scan.');

        $notification = $owner->notifications()->sole();
        $this->assertSame(VendorApplicationUpdated::class, $notification->type);
        $this->assertSame('application', $notification->data['category']);
        $this->assertSame('gold', $notification->data['tone']);
        $this->assertSame('Documents Requested', $notification->data['tag']);
        $this->assertStringContainsString('Please upload a clearer business registration scan.', $notification->data['body']);
        $this->assertSame(route('vendor.dashboard').'#verification-document-heading', $notification->data['action_url']);
        $this->assertSame($application->id, $notification->data['meta']['application_id']);

        app(VendorApplicationDecisionService::class)
            ->reject($application->fresh(), null, 'Business registration could not be verified.');

        $rejected = $owner->notifications()->get()
            ->first(fn ($item) => ($item->data['tag'] ?? null) === 'Not Approved');
        $this->assertNotNull($rejected);
        $this->assertSame('red', $rejected->data['tone']);
        $this->assertStringContainsString('Business registration could not be verified.', $rejected->data['body']);

        // Document review notifications.
        [$docOwner, $docVendor] = $this->makeVendor();
        $docApp = $this->makeApplication($docOwner, $docVendor);
        $path = 'vendor-docs/applications/'.$docApp->id.'/'.Str::uuid()->toString().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 private document');
        $document = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $docApp->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $path,
            'uploaded_by' => $docOwner->id,
            'review_status' => 'submitted',
        ]);

        app(VendorApplicationDocumentService::class)
            ->requestReplacement($docApp, $document, null, 'The scan is blurry.');

        $docAlert = $docOwner->notifications()->sole();
        $this->assertSame('Replacement Needed', $docAlert->data['tag']);
        $this->assertSame('application', $docAlert->data['category']);
        $this->assertStringContainsString('Version 1', $docAlert->data['body']);
        $this->assertStringContainsString('The scan is blurry.', $docAlert->data['body']);
        $this->assertSame(1, $docAlert->data['meta']['document_version']);

        [$acceptOwner, $acceptVendor] = $this->makeVendor();
        $acceptApp = $this->makeApplication($acceptOwner, $acceptVendor);
        $acceptPath = 'vendor-docs/applications/'.$acceptApp->id.'/'.Str::uuid()->toString().'.pdf';
        Storage::disk('local')->put($acceptPath, '%PDF-1.4 private document');
        $acceptDoc = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $acceptApp->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $acceptPath,
            'uploaded_by' => $acceptOwner->id,
            'review_status' => 'submitted',
        ]);

        app(VendorApplicationDocumentService::class)->accept($acceptApp, $acceptDoc);

        $accepted = $acceptOwner->notifications()->sole();
        $this->assertSame('Document Accepted', $accepted->data['tag']);
        $this->assertSame('green', $accepted->data['tone']);
        $this->assertStringContainsString('Version 1', $accepted->data['body']);
    }

    public function test_activating_a_vendor_sends_a_storefront_live_notification(): void
    {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'email' => 'vendor-'.Str::lower(Str::random(8)).'@example.lk',
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'business_name' => 'Kandy Heritage Lens',
            'slug' => 'kandy-heritage-lens-'.Str::lower(Str::random(6)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'kandy',
            'description' => 'Editorial wedding photography across Sri Lanka.',
            'business_registration_no' => 'BR-123456',
            'contact_phone' => '+94 77 111 2222',
            'contact_email' => 'hello@kandyheritage.lk',
            'starting_price' => 150000,
            'cover_image_path' => null,
            'starter_samples' => [],
            'verification_status' => 'approved',
            'activation_status' => 'not_ready',
            'terms_accepted_at' => now(),
        ]);

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create([
                'status' => 'approved',
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => 'Photography',
                'location' => $vendor->location,
                'location_label' => 'Kandy',
            ]);

        $path = 'vendor-docs/applications/'.$application->id.'/'.Str::uuid()->toString().'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 valid private document');
        VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'document_type' => 'verification_document',
            'version' => 1,
            'disk' => 'local',
            'path' => $path,
            'original_name' => 'br-certificate-private.pdf',
            'mime' => 'application/pdf',
            'size' => 31,
            'uploaded_by' => $owner->id,
            'review_status' => 'accepted',
            'reviewed_at' => now(),
        ]);

        $admin = User::factory()->create([
            'name' => 'Lead Activation Reviewer',
            'role' => 'admin',
        ]);

        $service = app(VendorActivationService::class);

        foreach (array_keys(VendorActivationCheck::AREAS) as $area) {
            $service->updateCheck($application, $area, true, null);
        }

        $service->activate($application->fresh(), null, 'All checks complete.');

        $notification = $owner->notifications()->sole();
        $this->assertSame(VendorActivated::class, $notification->type);
        $this->assertSame('application', $notification->data['category']);
        $this->assertSame('green', $notification->data['tone']);
        $this->assertSame('Storefront Live', $notification->data['tag']);
        $this->assertSame('Kandy Heritage Lens is now live', $notification->data['title']);
        $this->assertSame(route('vendors.show', ['vendor' => $vendor->slug]), $notification->data['action_url']);
        $this->assertSame($vendor->id, $notification->data['meta']['vendor_id']);

        $adminNotification = $admin->notifications()->sole();
        $this->assertSame(SystemAlert::class, $adminNotification->type);
        $this->assertSame('system', $adminNotification->data['category']);
        $this->assertSame('green', $adminNotification->data['tone']);
        $this->assertSame('Vendor Live', $adminNotification->data['tag']);
        $this->assertSame('Vendor storefront went live: Kandy Heritage Lens', $adminNotification->data['title']);
        $this->assertStringContainsString('passed activation checks', $adminNotification->data['body']);
        $this->assertSame('Application #'.$application->id, $adminNotification->data['reference']);
        $this->assertSame(
            route('admin.vendor-applications.show', $application->id),
            $adminNotification->data['action_url']
        );
        $this->assertSame('vendor_activated', $adminNotification->data['meta']['alert']);
    }

    public function test_vendor_bell_live_endpoint_is_scoped_and_forbidden_to_non_vendors(): void
    {
        [$owner] = $this->makeVendor();
        $otherOwner = User::factory()->create(['role' => 'vendor']);
        $otherVendor = Vendor::factory()->create([
            'user_id' => $otherOwner->id,
            'slug' => 'other-lotus-frame-'.Str::lower(Str::random(5)),
        ]);
        $couple = User::factory()->create(['role' => 'couple']);

        $this->makeNotification($owner, ['title' => 'Vendor live inquiry']);
        $this->makeNotification($otherOwner, ['title' => 'Other vendor private inquiry']);

        $response = $this->actingAs($owner)->getJson(route('vendor.notifications.live'));

        $response->assertOk()->assertJson([
            'unread' => 1,
            'count_label' => '1',
        ]);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $html = (string) $response->json('popover_html');
        $this->assertStringContainsString('Vendor live inquiry', $html);
        $this->assertStringNotContainsString('Other vendor private inquiry', $html);
        $this->assertStringContainsString(route('vendor.notifications'), $html);

        $this->actingAs($couple)->getJson(route('vendor.notifications.live'))->assertForbidden();
        $this->actingAs($otherOwner)->getJson(route('vendor.notifications.live'))->assertOk();

        auth()->logout();
        $this->get(route('vendor.notifications.live'))->assertRedirect(route('login'));
    }
}
