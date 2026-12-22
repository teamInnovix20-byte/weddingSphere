<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Notifications\InquiryReceived;
use App\Notifications\RsvpReceived;
use App\Notifications\SystemAlert;
use Database\Seeders\NotificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationSeederTest extends TestCase
{
    use RefreshDatabase;

    private function seedPortalFixtures(): array
    {
        $couple = User::factory()->create([
            'name' => 'Shenali & Dinuka',
            'email' => 'couple@weddingsphere.lk',
            'role' => 'couple',
            'phone' => '+94 77 123 4567',
        ]);

        $wedding = Wedding::factory()->create([
            'user_id' => $couple->id,
            'bride_name' => 'Shenali',
            'groom_name' => 'Dinuka',
        ]);

        $party = $wedding->guestParties()->create([
            'display_name' => 'The Perera Household',
            'side' => 'bride',
            'ceremonies' => 'both',
            'dispatch_status' => 'delivered',
        ]);

        $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Mohan Perera',
            'role' => 'primary',
            'age_group' => 'adult',
            'is_primary_contact' => true,
            'rsvp_status' => 'attending',
            'responded_at' => now()->subHour(),
            'sort_order' => 0,
        ]);

        $vendorOwner = User::factory()->create([
            'name' => 'WeddingSphere Partner Studio',
            'email' => 'vendor@weddingsphere.lk',
            'role' => 'vendor',
        ]);

        $vendor = Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'business_name' => 'Silver Frame Studios',
            'slug' => 'silver-frame-studios',
            'starting_price' => 185000,
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'is_featured' => true,
        ]);

        $admin = User::factory()->create([
            'name' => 'WeddingSphere Admin',
            'email' => 'admin@weddingsphere.lk',
            'role' => 'admin',
        ]);

        return [$couple, $wedding, $vendorOwner, $vendor, $admin];
    }

    public function test_seeder_builds_vendor_and_admin_notifications_from_real_seeded_records_and_is_idempotent(): void
    {
        [$couple, , $vendorOwner, $vendor, $admin] = $this->seedPortalFixtures();

        $this->seed(NotificationSeeder::class);

        $coupleNotification = $couple->notifications()->sole();
        $this->assertSame(RsvpReceived::class, $coupleNotification->type);
        $this->assertSame('guests', $coupleNotification->data['category']);

        $inquiry = VendorInquiry::query()->sole();
        $this->assertSame($vendor->id, $inquiry->vendor_id);
        $this->assertSame($couple->id, $inquiry->user_id);
        $this->assertSame('new', $inquiry->status);
        $this->assertStringStartsWith('WS-INQ-', (string) $inquiry->reference_code);

        $vendorNotification = $vendorOwner->notifications()->sole();
        $this->assertSame(InquiryReceived::class, $vendorNotification->type);
        $this->assertNull($vendorNotification->read_at);
        $this->assertSame('inquiries', $vendorNotification->data['category']);
        $this->assertSame($inquiry->id, $vendorNotification->data['meta']['inquiry_id']);
        $this->assertSame($inquiry->reference_code, $vendorNotification->data['reference']);
        $this->assertStringContainsString($inquiry->message, $vendorNotification->data['body']);

        $adminNotification = $admin->notifications()->sole();
        $this->assertSame(SystemAlert::class, $adminNotification->type);
        $this->assertSame('system', $adminNotification->data['category']);
        $this->assertSame('vendor_activated', $adminNotification->data['meta']['alert']);
        $this->assertSame($vendor->id, $adminNotification->data['meta']['vendor_id']);
        $this->assertSame(
            'Vendor storefront went live: Silver Frame Studios',
            $adminNotification->data['title']
        );

        $this->seed(NotificationSeeder::class);

        $this->assertSame(1, $couple->notifications()->count());
        $this->assertSame(1, $vendorOwner->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(1, VendorInquiry::query()->count());
    }

    public function test_existing_couple_notifications_do_not_block_vendor_and_admin_seeding(): void
    {
        [$couple, , $vendorOwner, , $admin] = $this->seedPortalFixtures();

        $couple->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => RsvpReceived::class,
            'data' => [
                'category' => 'guests',
                'tone' => 'green',
                'icon' => 'users',
                'tag' => 'Attending',
                'title' => 'Existing real reply',
                'body' => 'Already present before seeding.',
                'reference' => '1 guest',
                'action_label' => 'View guest list',
                'action_url' => route('workspace.guests'),
                'wedding_id' => null,
                'meta' => [],
            ],
        ]);

        $this->seed(NotificationSeeder::class);

        $this->assertSame(1, $couple->notifications()->count());
        $this->assertSame('Existing real reply', $couple->notifications()->sole()->data['title']);
        $this->assertSame(1, $vendorOwner->notifications()->count());
        $this->assertSame(1, $admin->notifications()->count());
    }
}
