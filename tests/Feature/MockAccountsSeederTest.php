<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Services\ChatService;
use Database\Seeders\MockAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MockAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_an_independent_mock_couple_vendor_account_storefront_and_chat(): void
    {
        $this->seed(MockAccountsSeeder::class);
        $this->seed(MockAccountsSeeder::class);

        $couple = User::query()->where('email', MockAccountsSeeder::COUPLE_EMAIL)->sole();
        $this->assertSame('couple', $couple->role);
        $this->assertTrue(Hash::check('password', $couple->password));
        $this->assertSame(1, Wedding::query()->where('user_id', $couple->id)->count());

        $vendorOwner = User::query()->where('email', MockAccountsSeeder::VENDOR_EMAIL)->sole();
        $this->assertSame('vendor', $vendorOwner->role);
        $this->assertTrue(Hash::check('password', $vendorOwner->password));

        $vendor = Vendor::query()->where('slug', MockAccountsSeeder::VENDOR_SLUG)->sole();
        $this->assertSame($vendorOwner->id, $vendor->user_id);
        $this->assertSame('Aurelia Gardens', $vendor->business_name);
        $this->assertSame(MockAccountsSeeder::VENDOR_EMAIL, $vendor->contact_email);
        $this->assertTrue($vendor->isPubliclyVisible());
        $this->assertSame(1, $vendorOwner->vendor()->count());

        $conversation = Conversation::query()->sole();
        $this->assertSame($couple->id, $conversation->couple_id);
        $this->assertSame($vendor->id, $conversation->vendor_id);
        $this->assertSame(3, Message::query()->count());

        $chat = app(ChatService::class);
        $this->assertSame([$conversation->id], $chat->conversationsFor($couple)->pluck('id')->all());
        $this->assertSame([$conversation->id], $chat->conversationsFor($vendorOwner)->pluck('id')->all());
        $this->assertSame(2, $chat->unreadTotal($couple));
        $this->assertSame(0, $chat->unreadTotal($vendorOwner));
    }

    public function test_new_mock_accounts_can_use_their_portals_and_cannot_see_existing_conversations(): void
    {
        $legacyCouple = User::factory()->create([
            'email' => 'couple@weddingsphere.lk',
            'role' => 'couple',
        ]);
        $legacyOwner = User::factory()->create([
            'email' => 'vendor@weddingsphere.lk',
            'role' => 'vendor',
        ]);
        $legacyVendor = Vendor::factory()->create([
            'user_id' => $legacyOwner->id,
            'business_name' => 'Lotus Pavilion Grand Ballroom',
            'slug' => 'lotus-pavilion-grand-ballroom',
            'verification_status' => 'approved',
            'activation_status' => 'not_ready',
        ]);
        $legacyConversation = Conversation::query()->create([
            'couple_id' => $legacyCouple->id,
            'vendor_id' => $legacyVendor->id,
        ]);
        $legacyConversation->messages()->create([
            'sender_id' => $legacyCouple->id,
            'body' => 'Existing thread from the legacy demo couple.',
        ]);

        $this->seed(MockAccountsSeeder::class);

        $couple = User::query()->where('email', MockAccountsSeeder::COUPLE_EMAIL)->sole();
        $vendorOwner = User::query()->where('email', MockAccountsSeeder::VENDOR_EMAIL)->sole();
        $vendor = Vendor::query()->where('slug', MockAccountsSeeder::VENDOR_SLUG)->sole();

        $chat = app(ChatService::class);
        $this->assertNotContains($legacyConversation->id, $chat->conversationsFor($couple)->pluck('id')->all());
        $this->assertNotContains($legacyConversation->id, $chat->conversationsFor($vendorOwner)->pluck('id')->all());
        $this->assertSame(0, $chat->unreadTotal($legacyCouple));
        $this->assertSame(1, $chat->unreadTotal($legacyOwner));

        $this->actingAs($couple)
            ->get(route('workspace.overview'))
            ->assertOk();

        $this->actingAs($couple)
            ->get(route('workspace.messages'))
            ->assertOk()
            ->assertSee('Aurelia Gardens');

        $this->actingAs($couple)
            ->getJson(route('workspace.messages.thread', $legacyConversation))
            ->assertNotFound();

        $this->actingAs($vendorOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk();

        $this->actingAs($vendorOwner)
            ->get(route('vendor.messages'))
            ->assertOk()
            ->assertSeeText('Tharushi & Kavindu');

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.thread', $legacyConversation))
            ->assertNotFound();

        auth()->logout();

        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Aurelia Gardens');
    }
}
