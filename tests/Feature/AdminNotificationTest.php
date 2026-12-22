<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use App\Notifications\VendorApplicationSubmitted;
use App\Notifications\VendorDocumentUploaded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    private function makeAdmin(array $overrides = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Lead Admin Reviewer',
            'role' => 'admin',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeNotification(User $user, array $data = [], ?string $readAt = null): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => VendorApplicationSubmitted::class,
            'data' => array_merge([
                'category' => 'application',
                'tone' => 'gold',
                'icon' => 'clipboard-clock',
                'tag' => 'New Application',
                'title' => 'Test admin notification',
                'body' => 'Test admin body',
                'reference' => 'Application #1',
                'action_label' => 'Review application',
                'action_url' => route('admin.vendor-applications'),
                'wedding_id' => null,
                'meta' => [],
            ], $data),
            'read_at' => $readAt,
        ]);
    }

    /**
     * @return array{0: VendorApplication, 1: Vendor, 2: User}
     */
    private function makeLive(array $snapshot = []): array
    {
        $owner = User::factory()->create([
            'name' => 'Owner '.Str::title(Str::random(6)),
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $owner->id,
            'business_name' => 'Serendib Lens Studio',
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
        ]);

        $application = VendorApplication::factory()
            ->forVendor($vendor)
            ->create(array_merge([
                'status' => 'pending',
                'business_name' => $vendor->business_name,
                'owner_name' => $owner->name,
                'vendor_type' => $vendor->vendor_type,
                'category' => $vendor->category,
                'category_label' => $vendor->category_label,
                'location' => $vendor->location,
                'location_label' => $vendor->location_label,
            ], $snapshot));

        return [$application, $vendor, $owner];
    }

    public function test_new_vendor_application_notifies_every_admin(): void
    {
        $firstAdmin = $this->makeAdmin(['name' => 'Admin One']);
        $secondAdmin = $this->makeAdmin(['name' => 'Admin Two']);
        $couple = User::factory()->create(['role' => 'couple']);

        $response = $this->post(route('vendor.register.store'), [
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'business_name' => 'Serendib Heritage Photography',
            'name' => 'Kanishka Alahakoon',
            'location' => 'colombo',
            'price_min' => 125000,
            'phone' => '+94 77 123 4567',
            'br_number' => 'PV 00293481',
            'verification_doc' => UploadedFile::fake()->create('br-cert.pdf', 200, 'application/pdf'),
            'description' => 'Editorial Poruwa and destination wedding photography across Sri Lanka.',
            'specialties' => ['Kandyan Tradition', 'Destination Weddings'],
            'email' => 'bookings@serendibmedia.lk',
            'password' => 'ArtisanPass123!',
            'password_confirmation' => 'ArtisanPass123!',
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect(route('vendor.dashboard'));

        $application = VendorApplication::query()->sole();

        foreach ([$firstAdmin, $secondAdmin] as $admin) {
            $notification = $admin->notifications()->sole();

            $this->assertSame(VendorApplicationSubmitted::class, $notification->type);
            $this->assertNull($notification->read_at);
            $this->assertSame('application', $notification->data['category']);
            $this->assertSame('gold', $notification->data['tone']);
            $this->assertSame('clipboard-clock', $notification->data['icon']);
            $this->assertSame('New Application', $notification->data['tag']);
            $this->assertSame('New vendor application: Serendib Heritage Photography', $notification->data['title']);
            $this->assertStringContainsString('Owner: Kanishka Alahakoon.', $notification->data['body']);
            $this->assertStringContainsString('Category: Photography.', $notification->data['body']);
            $this->assertStringContainsString('Location: Colombo.', $notification->data['body']);
            $this->assertStringContainsString('A verification document was attached.', $notification->data['body']);
            $this->assertSame('Application #'.$application->id, $notification->data['reference']);
            $this->assertSame(route('admin.vendor-applications.show', $application->id), $notification->data['action_url']);
            $this->assertSame($application->id, $notification->data['meta']['application_id']);
            $this->assertTrue($notification->data['meta']['document_attached']);
        }

        $this->assertSame(0, $couple->notifications()->count());
    }

    public function test_vendor_document_upload_notifies_every_admin(): void
    {
        $firstAdmin = $this->makeAdmin(['name' => 'Admin One']);
        $secondAdmin = $this->makeAdmin(['name' => 'Admin Two']);
        [$application, , $owner] = $this->makeLive(['status' => 'documents_requested']);

        $v1Path = 'vendor-docs/applications/'.$application->id.'/initial-secret-uuid.pdf';
        Storage::disk('local')->put($v1Path, 'v1-body');

        $v1 = VendorApplicationDocument::factory()->create([
            'vendor_application_id' => $application->id,
            'version' => 1,
            'disk' => 'local',
            'path' => $v1Path,
            'original_name' => 'old-private-cert.pdf',
            'uploaded_by' => $owner->id,
            'review_status' => 'changes_requested',
        ]);

        $this->actingAs($owner)
            ->from(route('vendor.dashboard'))
            ->post(route('vendor.application.documents.store', $application), [
                'verification_doc' => UploadedFile::fake()->create('new-private-cert.pdf', 200, 'application/pdf'),
                'note' => 'Uploaded a clearer scan.',
            ])
            ->assertRedirect(route('vendor.dashboard'));

        $document = VendorApplicationDocument::query()
            ->where('vendor_application_id', $application->id)
            ->where('version', 2)
            ->sole();

        foreach ([$firstAdmin, $secondAdmin] as $admin) {
            $notification = $admin->notifications()->sole();

            $this->assertSame(VendorDocumentUploaded::class, $notification->type);
            $this->assertSame('application', $notification->data['category']);
            $this->assertSame('gold', $notification->data['tone']);
            $this->assertSame('file-text', $notification->data['icon']);
            $this->assertSame('Document Uploaded', $notification->data['tag']);
            $this->assertSame('Verification document uploaded for Serendib Lens Studio', $notification->data['title']);
            $this->assertStringContainsString('uploaded version 2', $notification->data['body']);
            $this->assertStringContainsString('new-private-cert.pdf', $notification->data['body']);
            $this->assertStringContainsString($owner->name, $notification->data['body']);
            $this->assertSame('Application #'.$application->id, $notification->data['reference']);
            $this->assertSame(
                route('admin.vendor-applications.show', $application->id).'#documentsTitle',
                $notification->data['action_url']
            );
            $this->assertSame($document->id, $notification->data['meta']['document_id']);
            $this->assertSame(2, $notification->data['meta']['document_version']);
        }

        $this->assertNotNull($v1->fresh());
    }

    public function test_admin_notifications_index_is_scoped_filterable_and_forbidden_to_non_admins(): void
    {
        $admin = $this->makeAdmin();
        $otherAdmin = $this->makeAdmin(['name' => 'Other Admin']);
        $couple = User::factory()->create(['role' => 'couple']);

        $this->makeNotification($admin, ['category' => 'application', 'title' => 'Admin application unread']);
        $this->makeNotification($admin, ['category' => 'system', 'title' => 'Admin system unread', 'tone' => 'wine']);
        $this->makeNotification($admin, ['category' => 'application', 'title' => 'Admin application read'], now()->toDateTimeString());
        $this->makeNotification($otherAdmin, ['category' => 'application', 'title' => 'Another admin private alert']);

        $all = $this->actingAs($admin)->get(route('admin.notifications'));
        $all->assertOk()
            ->assertSee('Admin application unread')
            ->assertSee('Admin system unread')
            ->assertSee('Admin application read')
            ->assertDontSee('Another admin private alert')
            ->assertSee(route('admin.notifications'), false);
        $this->assertSame(['all', 'application', 'system'], $all->viewData('visibleCategories'));

        $applications = $this->actingAs($admin)->get(route('admin.notifications', ['category' => 'application']));
        $applications->assertOk();
        $this->assertSame(2, $applications->viewData('notifications')->total());
        $applications->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertSame('application', $notification->data['category'])
        );

        $unread = $this->actingAs($admin)->get(route('admin.notifications', ['unread' => 1]));
        $unread->assertOk();
        $this->assertSame(2, $unread->viewData('notifications')->total());
        $unread->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertNull($notification->read_at)
        );

        $this->actingAs($admin)
            ->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('aria-label="Notifications (2 unread)"', false)
            ->assertSee('Admin application unread')
            ->assertSee(route('admin.notifications'), false);

        $otherNotification = $otherAdmin->notifications()->sole();
        $this->actingAs($admin)->patch(route('admin.notifications.read', $otherNotification->id))->assertNotFound();
        $this->actingAs($admin)->post(route('admin.notifications.open', $otherNotification->id))->assertNotFound();

        $this->actingAs($couple)->get(route('admin.notifications'))->assertForbidden();
        $this->actingAs($couple)->post(route('admin.notifications.read-all'))->assertForbidden();
    }

    public function test_admin_notifications_can_be_marked_read_opened_and_redirect_safely(): void
    {
        $admin = $this->makeAdmin();
        $first = $this->makeNotification($admin, [
            'title' => 'First admin alert',
            'action_url' => route('admin.vendor-applications'),
        ]);
        $this->makeNotification($admin, ['title' => 'Second admin alert']);
        $external = $this->makeNotification($admin, [
            'title' => 'External admin alert',
            'action_url' => 'https://evil.example/phish',
        ]);

        $this->actingAs($admin)
            ->from(route('admin.notifications'))
            ->patch(route('admin.notifications.read', $first->id))
            ->assertRedirect(route('admin.notifications'))
            ->assertSessionHas('status');

        $this->assertNotNull($first->fresh()->read_at);

        $this->actingAs($admin)
            ->post(route('admin.notifications.open', $first->id))
            ->assertRedirect(route('admin.vendor-applications'));

        $this->actingAs($admin)
            ->post(route('admin.notifications.open', $external->id))
            ->assertRedirect(route('admin.notifications'));
        $this->assertNotNull($external->fresh()->read_at);

        $this->actingAs($admin)
            ->from(route('admin.notifications'))
            ->post(route('admin.notifications.read-all'))
            ->assertRedirect(route('admin.notifications'));

        $this->assertSame(0, $admin->unreadNotifications()->count());

        auth()->logout();
        $this->get(route('admin.notifications'))->assertRedirect(route('login'));
        $this->post(route('admin.notifications.read-all'))->assertRedirect(route('login'));
    }

    public function test_admin_notifications_are_paginated(): void
    {
        $admin = $this->makeAdmin();

        foreach (range(1, 9) as $i) {
            $this->makeNotification($admin, ['title' => "Admin alert {$i}"]);
        }

        $pageOne = $this->actingAs($admin)->get(route('admin.notifications'));
        $pageOne->assertOk();
        $this->assertSame(8, $pageOne->viewData('notifications')->count());
        $this->assertSame(9, $pageOne->viewData('notifications')->total());

        $pageTwo = $this->actingAs($admin)->get(route('admin.notifications', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertSame(1, $pageTwo->viewData('notifications')->count());
    }
}
