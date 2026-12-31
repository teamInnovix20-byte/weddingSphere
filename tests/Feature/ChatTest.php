<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Notifications\ChatMessageReceived;
use App\Services\ChatService;
use App\Support\NotificationPreferences;
use Database\Seeders\ChatSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    /**
     * @return array{0: User, 1: Vendor}
     */
    private function makeVendor(array $overrides = []): array
    {
        $owner = User::factory()->create(array_merge([
            'name' => 'Vendor Owner '.Str::lower(Str::random(4)),
            'role' => 'vendor',
        ], $overrides['user'] ?? []));

        $name = $overrides['vendor']['business_name'] ?? 'Studio '.Str::title(Str::random(5));

        $vendor = Vendor::factory()->create(array_merge([
            'user_id' => $owner->id,
            'business_name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'category' => 'photography',
            'location' => 'colombo',
        ], $overrides['vendor'] ?? []));

        return [$owner, $vendor];
    }

    private function makeCouple(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'name' => 'Couple '.Str::title(Str::random(4)),
            'role' => 'couple',
        ], $attrs));
    }

    private function makeConversation(User $couple, Vendor $vendor): Conversation
    {
        return Conversation::query()->create([
            'couple_id' => $couple->id,
            'vendor_id' => $vendor->id,
        ]);
    }

    private function makeInquiry(User $couple, Vendor $vendor, array $extra = []): VendorInquiry
    {
        return VendorInquiry::query()->create(array_merge([
            'vendor_id' => $vendor->id,
            'user_id' => $couple->id,
            'couple_name' => $couple->name,
            'email' => $couple->email,
            'phone' => '+94 77 123 4567',
            'wedding_date' => now()->addMonths(3)->toDateString(),
            'event_venue' => 'Heritance Kandalama',
            'package_tier' => 'Signature',
            'package_name' => 'Signature Poruwa Suite',
            'package_price' => 225000,
            'message' => 'We would love a quote for our Poruwa and reception.',
            'status' => 'new',
            'reference_code' => 'WS-INQ-'.Str::upper(Str::random(8)),
        ], $extra));
    }

    public function test_guests_are_redirected_from_chat_pages_and_endpoints(): void
    {
        $this->get(route('workspace.messages'))->assertRedirect(route('login'));
        $this->get(route('workspace.messages.live'))->assertRedirect(route('login'));
        $this->get(route('vendor.messages'))->assertRedirect(route('login'));
        $this->get(route('vendor.messages.live'))->assertRedirect(route('login'));
        $this->post(route('workspace.messages.start'))->assertRedirect(route('login'));
        $this->post(route('vendor.messages.start'))->assertRedirect(route('login'));
    }

    public function test_couple_can_start_a_conversation_send_messages_and_view_the_full_page(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        $couple = $this->makeCouple(['name' => 'Shenali & Dinuka']);

        $this->actingAs($couple)
            ->get(route('workspace.messages'))
            ->assertOk()
            ->assertSee('Messages')
            ->assertSee('No conversation selected')
            ->assertDontSee('data-chat-dock', false);

        $this->actingAs($couple)
            ->getJson(route('workspace.messages.draft', ['vendor' => $vendor->slug]))
            ->assertOk()
            ->assertJsonPath('title', $vendor->business_name)
            ->assertJsonStructure(['title', 'subtitle', 'html']);

        $start = $this->actingAs($couple)
            ->postJson(route('workspace.messages.start'), [
                'vendor' => $vendor->slug,
                'body' => 'Hello! Are you available for our Poruwa ceremony?',
            ]);

        $start->assertCreated()
            ->assertJsonPath('title', $vendor->business_name)
            ->assertJsonPath('unread', 0)
            ->assertJsonStructure([
                'ok',
                'conversation_id',
                'message_id',
                'html',
                'messages_html',
                'latest_message_id',
                'list_html',
                'unread',
                'count_label',
            ]);

        $conversation = Conversation::query()->sole();
        $this->assertSame($couple->id, $conversation->couple_id);
        $this->assertSame($vendor->id, $conversation->vendor_id);
        $this->assertNotNull($conversation->last_message_at);
        $this->assertSame(1, $conversation->messages()->count());
        $message = $conversation->messages()->firstOrFail();
        $this->assertSame($couple->id, $message->sender_id);
        $this->assertSame('Hello! Are you available for our Poruwa ceremony?', $message->body);
        $this->assertSame((int) $message->id, (int) $conversation->fresh()->couple_last_read_message_id);

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'body' => 'We are expecting around 200 guests.',
            ])
            ->assertCreated()
            ->assertJsonPath('conversation_id', $conversation->id);

        $this->assertSame(2, $conversation->messages()->count());
        $this->assertSame(2, (int) $conversation->fresh()->couple_last_read_message_id);

        $this->actingAs($couple)
            ->get(route('workspace.messages', ['conversation' => $conversation->id]))
            ->assertOk()
            ->assertSee('Hello! Are you available for our Poruwa ceremony?')
            ->assertSee('We are expecting around 200 guests.')
            ->assertSee($vendor->business_name)
            ->assertSee('data-chat-page', false)
            ->assertSee('data-conversation-id="'.$conversation->id.'"', false)
            ->assertSee('data-latest-message-id="'.(int) $conversation->messages()->max('id').'"', false)
            ->assertSee(route('workspace.messages.live'), false)
            ->assertSee(route('workspace.messages.list'), false)
            ->assertSee(route('workspace.messages.thread', ['conversation' => '__ID__']), false)
            ->assertSee(route('workspace.messages.read', ['conversation' => '__ID__']), false)
            ->assertDontSee('data-chat-dock', false);

        // Starting again with the same vendor reuses the single conversation.
        $this->actingAs($couple)
            ->postJson(route('workspace.messages.start'), [
                'vendor' => $vendor->slug,
                'body' => 'One more question.',
            ])
            ->assertCreated()
            ->assertJsonPath('conversation_id', $conversation->id);
        $this->assertSame(1, Conversation::query()->count());
    }

    public function test_couple_draft_page_fallback_renders_without_javascript(): void
    {
        [, $vendor] = $this->makeVendor(['vendor' => ['business_name' => 'Golden Moments Cinema']]);
        $couple = $this->makeCouple();

        $this->actingAs($couple)
            ->get(route('workspace.messages', ['vendor' => $vendor->slug]))
            ->assertOk()
            ->assertSee('New message to Golden Moments Cinema')
            ->assertSee(route('workspace.messages.start'), false);
    }

    public function test_vendor_can_only_start_a_chat_from_an_owned_inquiry_linked_to_the_couple(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        [, $otherVendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        [, $unrelatedVendor] = $this->makeVendor();

        // No inquiry at all.
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'body' => 'Hello there',
            ])
            ->assertStatus(422);

        // Inquiry without a linked couple account (guest inquiry).
        $this->makeInquiry($couple, $vendor, ['user_id' => null]);
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'body' => 'Hello there',
            ])
            ->assertStatus(422);

        // Inquiry linked to the couple but for a storefront this vendor does not own.
        VendorInquiry::query()->delete();
        $this->makeInquiry($couple, $unrelatedVendor);
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'body' => 'Hello there',
            ])
            ->assertStatus(422);

        $this->assertSame(0, Conversation::query()->count());

        // Valid owned inquiry linked to the couple.
        $inquiry = $this->makeInquiry($couple, $vendor);

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.draft', ['couple' => $couple->id, 'inquiry' => $inquiry->id]))
            ->assertOk()
            ->assertJsonPath('title', $couple->name)
            ->assertJsonPath('subtitle', 'Inquiry '.$inquiry->reference_code);

        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'inquiry' => $inquiry->id,
                'body' => 'Thanks for your inquiry! We have morning slots open.',
            ])
            ->assertCreated()
            ->assertJsonPath('title', $couple->name);

        $conversation = Conversation::query()->sole();
        $this->assertSame($couple->id, $conversation->couple_id);
        $this->assertSame($vendor->id, $conversation->vendor_id);
        $this->assertSame($vendorOwner->id, $conversation->messages()->sole()->sender_id);

        // A different storefront owner cannot use that inquiry.
        [, $otherOwner] = $this->makeVendor(['vendor' => ['user_id' => $otherVendor->id]]);
        $this->actingAs($otherVendor->user)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'inquiry' => $inquiry->id,
                'body' => 'Wrong storefront',
            ])
            ->assertStatus(422);
    }

    public function test_vendor_full_page_marks_the_thread_read_and_sends_messages(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        $conversation = $this->makeConversation($couple, $vendor);

        $first = $conversation->messages()->create([
            'sender_id' => $couple->id,
            'body' => 'Hello from the couple',
        ]);
        $second = $conversation->messages()->create([
            'sender_id' => $couple->id,
            'body' => 'Following up on our date',
        ]);
        $conversation->update(['last_message_at' => $second->created_at]);

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.live'))
            ->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('count_label', '2');

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.thread', $conversation))
            ->assertOk()
            ->assertJsonPath('conversation_id', $conversation->id)
            ->assertJsonPath('unread_in_conversation', 2)
            ->assertJsonPath('unread', 2)
            ->assertJsonStructure(['title', 'subtitle', 'html', 'messages_html', 'list_html', 'latest_message_id']);

        $response = $this->actingAs($vendorOwner)
            ->get(route('vendor.messages', ['conversation' => $conversation->id]));
        $response->assertOk()
            ->assertSee('Hello from the couple')
            ->assertSee('Following up on our date')
            ->assertSee('data-chat-page', false)
            ->assertSee('data-conversation-id="'.$conversation->id.'"', false)
            ->assertSee('data-latest-message-id="'.(int) $second->id.'"', false)
            ->assertSee(route('vendor.messages.live'), false)
            ->assertSee(route('vendor.messages.list'), false)
            ->assertSee(route('vendor.messages.thread', ['conversation' => '__ID__']), false)
            ->assertSee(route('vendor.messages.read', ['conversation' => '__ID__']), false)
            ->assertDontSee('data-chat-dock', false);

        $this->assertSame((int) $second->id, (int) $conversation->fresh()->vendor_last_read_message_id);

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.live'))
            ->assertJsonPath('unread', 0);

        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.send', $conversation), [
                'body' => 'We are available that morning.',
            ])
            ->assertCreated();

        $this->assertSame(3, $conversation->messages()->count());
    }

    public function test_non_participants_and_wrong_roles_are_blocked(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        [$otherOwner, $otherVendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        $otherCouple = $this->makeCouple();
        $admin = User::factory()->create(['role' => 'admin']);

        $conversation = $this->makeConversation($couple, $vendor);
        $message = $conversation->messages()->create([
            'sender_id' => $couple->id,
            'body' => 'Private note',
        ]);

        $upload = UploadedFile::fake()->create('brief.pdf', 120, 'application/pdf');
        $attachment = $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'body' => 'With a file',
                'attachments' => [$upload],
            ])
            ->assertCreated()
            ->json('message_id');

        $attachmentModel = MessageAttachment::query()->sole();

        // Another couple cannot see or touch the thread.
        $this->actingAs($otherCouple)
            ->getJson(route('workspace.messages.list'))
            ->assertOk()
            ->assertJsonPath('count', 0)
            ->assertJsonPath('unread', 0);

        $this->actingAs($otherCouple)
            ->getJson(route('workspace.messages.thread', $conversation))
            ->assertNotFound();

        $this->actingAs($otherCouple)
            ->postJson(route('workspace.messages.send', $conversation), ['body' => 'Intruder'])
            ->assertNotFound();

        $this->actingAs($otherCouple)
            ->postJson(route('workspace.messages.read', $conversation))
            ->assertNotFound();

        $this->actingAs($otherCouple)
            ->get(route('workspace.messages.attachments', $attachmentModel))
            ->assertNotFound();

        // A different vendor owner cannot reach that conversation.
        $this->actingAs($otherOwner)
            ->getJson(route('vendor.messages.thread', $conversation))
            ->assertNotFound();

        $this->actingAs($otherOwner)
            ->get(route('vendor.messages.attachments', $attachmentModel))
            ->assertNotFound();

        // Portal roles are kept apart.
        $this->actingAs($vendorOwner)
            ->get(route('workspace.messages'))
            ->assertForbidden();

        $this->actingAs($couple)
            ->get(route('vendor.messages'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('workspace.messages'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('vendor.messages'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->getJson(route('workspace.messages.live'))
            ->assertForbidden();

        // Policy matches the same participant rule.
        $this->assertTrue($vendorOwner->can('view', $conversation));
        $this->assertTrue($couple->can('send', $conversation));
        $this->assertFalse($otherCouple->can('view', $conversation));
        $this->assertFalse($admin->can('view', $conversation));
    }

    public function test_message_validation_and_private_attachments(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        $conversation = $this->makeConversation($couple, $vendor);

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('body');

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'body' => str_repeat('a', 4001),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('body');

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'attachments' => [
                    UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachments.0');

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'body' => 'Too large',
                'attachments' => [
                    UploadedFile::fake()->create('huge.pdf', 10241, 'application/pdf'),
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachments.0');

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'body' => 'Too many',
                'attachments' => [
                    UploadedFile::fake()->create('one.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('two.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('three.pdf', 20, 'application/pdf'),
                    UploadedFile::fake()->create('four.pdf', 20, 'application/pdf'),
                ],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('attachments');

        $this->assertSame(0, $conversation->messages()->count());

        $file = UploadedFile::fake()->create('Poruwa_Brief.pdf', 256, 'application/pdf');
        $image = UploadedFile::fake()->create('moodboard.jpg', 128, 'image/jpeg');

        $response = $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'attachments' => [$file, $image],
            ]);

        $response->assertCreated()
            ->assertJsonMissingValidationErrors(['body']);

        $message = $conversation->messages()->with('attachments')->sole();
        $this->assertNull($message->body);
        $this->assertCount(2, $message->attachments);

        $attachments = $message->attachments->keyBy('original_name');
        $pdf = $attachments['Poruwa_Brief.pdf'];
        $jpg = $attachments['moodboard.jpg'];

        $this->assertSame('application/pdf', $pdf->mime_type);
        $this->assertSame('local', $pdf->disk);
        $this->assertSame('image/jpeg', $jpg->mime_type);
        $this->assertTrue($jpg->isImage());
        $this->assertFalse($pdf->isImage());
        $this->assertStringStartsWith('chat/'.$conversation->id.'/', $pdf->path);
        $this->assertStringEndsWith('.pdf', $pdf->path);
        Storage::disk('local')->assertExists($pdf->path);
        Storage::disk('local')->assertExists($jpg->path);
        // No public-disk copy is created.
        $this->assertSame([], Storage::disk('public')->allFiles('chat'));

        // Attachment routes are authenticated and scoped to participants.
        $this->actingAs($vendorOwner)
            ->get(route('vendor.messages.attachments', $pdf))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($vendorOwner)
            ->get(route('vendor.messages.attachments', ['attachment' => $pdf, 'download' => 1]))
            ->assertOk()
            ->assertDownload('Poruwa_Brief.pdf');

        $this->actingAs($couple)
            ->get(route('workspace.messages.attachments', ['attachment' => $pdf, 'download' => 1]))
            ->assertOk()
            ->assertDownload('Poruwa_Brief.pdf');

        $this->actingAs($vendorOwner)
            ->get(route('workspace.messages.attachments', $pdf))
            ->assertForbidden();

        auth()->logout();
        $this->get(route('vendor.messages.attachments', $pdf))->assertRedirect(route('login'));
    }

    public function test_new_messages_notify_the_other_side_dedupe_and_respect_preferences(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        $conversation = $this->makeConversation($couple, $vendor);

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), ['body' => 'First message'])
            ->assertCreated();

        $this->assertSame(1, $vendorOwner->notifications()->count());
        $vendorNotification = $vendorOwner->notifications()->firstOrFail();
        $this->assertSame(ChatMessageReceived::class, $vendorNotification->type);
        $this->assertNull($vendorNotification->read_at);
        $this->assertSame('messages', $vendorNotification->data['category']);
        $this->assertSame($conversation->id, $vendorNotification->data['meta']['conversation_id']);
        $this->assertSame(
            route('vendor.messages', ['conversation' => $conversation->id]),
            $vendorNotification->data['action_url']
        );
        $this->assertStringNotContainsString('encrypted', strtolower(json_encode($vendorNotification->data)));

        // A second unread message in the same conversation does not duplicate the alert.
        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), ['body' => 'Second message'])
            ->assertCreated();
        $this->assertSame(1, $vendorOwner->notifications()->count());

        // Once the alert is read, the next message creates a new one.
        $vendorNotification->markAsRead();
        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), ['body' => 'Third message'])
            ->assertCreated();
        $this->assertSame(2, $vendorOwner->notifications()->count());

        // The vendor reply alerts the couple and links to the couple portal.
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.send', $conversation), ['body' => 'Hello back!'])
            ->assertCreated();

        $this->assertSame(1, $couple->notifications()->count());
        $coupleNotification = $couple->notifications()->firstOrFail();
        $this->assertSame(ChatMessageReceived::class, $coupleNotification->type);
        $this->assertSame('messages', $coupleNotification->data['category']);
        $this->assertSame(
            route('workspace.messages', ['conversation' => $conversation->id]),
            $coupleNotification->data['action_url']
        );

        // Notification center shows the message category.
        $this->actingAs($couple)
            ->get(route('workspace.notifications', ['category' => 'messages']))
            ->assertOk()
            ->assertSee('Hello back!');

        // Recipient can mute the app channel for vendor messages.
        $channels = NotificationPreferences::defaults($vendorOwner)['channels'];
        $channels['vendor_messages']['app'] = false;
        NotificationPreferences::saveChannels($vendorOwner, $channels);

        $before = $vendorOwner->notifications()->count();
        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), ['body' => 'Muted alert'])
            ->assertCreated();
        $this->assertSame($before, $vendorOwner->notifications()->count());

        // Attachment-only messages also alert with an attachment preview.
        $channels['vendor_messages']['app'] = true;
        NotificationPreferences::saveChannels($vendorOwner, $channels);
        $vendorOwner->notifications()->delete();

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.send', $conversation), [
                'attachments' => [UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')],
            ])
            ->assertCreated();

        $attachmentNotification = $vendorOwner->notifications()->firstOrFail();
        $this->assertSame('Sent an attachment', $attachmentNotification->data['body']);
    }

    public function test_polling_endpoints_return_unread_state_and_mark_read(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor();
        $couple = $this->makeCouple();
        $conversation = $this->makeConversation($couple, $vendor);

        $first = $conversation->messages()->create([
            'sender_id' => $couple->id,
            'body' => 'Are you free on June 18?',
        ]);
        $second = $conversation->messages()->create([
            'sender_id' => $couple->id,
            'body' => 'We are flexible in the morning.',
        ]);
        $conversation->update(['last_message_at' => $second->created_at]);

        $live = $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.live'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('count_label', '2');
        $this->assertArrayHasKey('unread', $live->json());

        $list = $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.list'))
            ->assertOk()
            ->assertJsonPath('unread', 2)
            ->assertJsonPath('count', 1);
        $this->assertStringContainsString('data-chat-conversation="'.$conversation->id.'"', $list->json('html'));
        $this->assertStringContainsString('We are flexible in the morning.', $list->json('html'));

        $read = $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.read', $conversation))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('unread', 0)
            ->assertJsonPath('unread_count', 0);

        $this->assertStringContainsString('data-chat-conversation="'.$conversation->id.'"', $read->json('list_html'));
        $this->assertSame((int) $second->id, (int) $conversation->fresh()->vendor_last_read_message_id);

        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.live'))
            ->assertJsonPath('unread', 0)
            ->assertJsonPath('count_label', '0');

        // Couple unread counts only messages from the other side.
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.send', $conversation), ['body' => 'Yes, June 18 works.'])
            ->assertCreated();

        $this->actingAs($couple)
            ->getJson(route('workspace.messages.live'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('count_label', '1');

        $this->actingAs($couple)
            ->getJson(route('workspace.messages.list'))
            ->assertOk()
            ->assertJsonPath('unread', 1)
            ->assertJsonPath('count', 1);

        $this->actingAs($couple)
            ->getJson(route('workspace.messages.thread', $conversation))
            ->assertOk()
            ->assertJsonPath('unread_in_conversation', 1)
            ->assertJsonPath('title', $vendor->business_name);

        $this->actingAs($couple)
            ->postJson(route('workspace.messages.read', $conversation))
            ->assertOk()
            ->assertJsonPath('unread', 0);

        $this->assertSame(3, $conversation->messages()->count());
    }

    public function test_dock_is_mounted_on_couple_and_vendor_portals_only_and_entry_points_link_correctly(): void
    {
        [$vendorOwner, $vendor] = $this->makeVendor(['vendor' => ['business_name' => 'Serendib Florals']]);
        $couple = $this->makeCouple();
        $inquiry = $this->makeInquiry($couple, $vendor);

        // Couple dashboard has the dock with couple endpoints.
        $this->actingAs($couple)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('data-chat-dock', false)
            ->assertSee('data-portal="couple"', false)
            ->assertSee(route('workspace.messages.live'), false)
            ->assertSee(route('workspace.messages.start'), false)
            ->assertSee('data-chat-nav-badge', false);

        // Vendor portal has the dock with vendor endpoints.
        $this->actingAs($vendorOwner)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('data-chat-dock', false)
            ->assertSee('data-portal="vendor"', false)
            ->assertSee(route('vendor.messages.live'), false)
            ->assertSee(route('vendor.messages.start'), false);

        // Legacy inquiries URL redirects to Booking Requests (legacy inquiry dossiers are no longer surfaced).
        $this->actingAs($vendorOwner)
            ->get(route('vendor.inquiries', ['inquiry' => $inquiry->id]))
            ->assertRedirect(route('vendor.bookings'));

        // A couple booking request on the Booking Requests page links to the draft chat.
        $this->actingAs($couple)
            ->post(route('vendors.inquire', $vendor), [
                'couple_name' => 'Amaya & Kavinda',
                'email' => 'amaya@example.lk',
                'phone' => '+94 77 111 2222',
                'wedding_date' => now()->addMonths(4)->toDateString(),
                'event_venue' => 'Heritance Kandalama',
                'package_tier' => 'Complete',
                'message' => 'Looking forward to booking your studio for our morning Poruwa.',
            ])
            ->assertRedirect();

        $this->actingAs($vendorOwner)
            ->get(route('vendor.bookings'))
            ->assertOk()
            ->assertSee('Booking Requests')
            ->assertSee('Message couple')
            ->assertSee('data-chat-open-couple="'.$couple->id.'"', false)
            ->assertDontSee('data-chat-open-inquiry', false)
            ->assertDontSee('Booking Requests &amp; Inquiries', false);

        // Public vendor profile exposes the full-page fallback and no dock.
        auth()->logout();
        $this->get(route('vendors.show', $vendor))
            ->assertOk()
            ->assertSee('Message Artisan')
            ->assertSee('data-chat-open-vendor="'.$vendor->slug.'"', false)
            ->assertSee(route('workspace.messages', ['vendor' => $vendor->slug]), false)
            ->assertDontSee('data-chat-dock', false);
    }

    public function test_chat_seeder_creates_idempotent_demo_conversations_for_both_portals(): void
    {
        $couple = $this->makeCouple([
            'email' => 'couple@weddingsphere.lk',
            'name' => 'Shenali & Dinuka',
        ]);
        [$vendorOwner] = $this->makeVendor(['vendor' => ['business_name' => 'Silver Frame Studios']]);
        $this->makeVendor(['vendor' => ['business_name' => 'Serendib Florals', 'user_id' => $vendorOwner->id]]);

        $this->seed(ChatSeeder::class);

        $conversations = Conversation::query()->withCount('messages')->get();
        $this->assertCount(2, $conversations);
        $this->assertSame(3, $conversations->firstWhere('vendor_id', Vendor::query()->orderBy('id')->first()->id)->messages_count);
        $this->assertSame(2, $conversations->last()->messages_count);

        $chat = app(ChatService::class);
        $this->assertGreaterThan(0, $chat->unreadTotal($couple));
        $this->assertGreaterThan(0, $chat->unreadTotal($vendorOwner));

        $messageCount = Message::query()->count();

        // Re-running the seeder must not duplicate threads or messages.
        $this->seed(ChatSeeder::class);
        $this->assertSame(2, Conversation::query()->count());
        $this->assertSame($messageCount, Message::query()->count());
    }

    public function test_all_three_vendor_categories_can_start_and_sync_conversations_from_booking_requests(): void
    {
        $categories = [
            ['vendor_type' => 'portfolio', 'category' => 'photography', 'business_name' => 'Serendib Portfolio Studio'],
            ['vendor_type' => 'service', 'category' => 'music-bands', 'business_name' => 'Ceylon Brass Ensemble'],
            ['vendor_type' => 'rental', 'category' => 'tent-rental', 'business_name' => 'Lanka Royal Marquee Hire'],
        ];

        $otherCouple = $this->makeCouple(['name' => 'Unrelated Couple']);

        foreach ($categories as $index => $spec) {
            [$vendorOwner, $vendor] = $this->makeVendor([
                'vendor' => [
                    'vendor_type' => $spec['vendor_type'],
                    'category' => $spec['category'],
                    'business_name' => $spec['business_name'],
                ],
            ]);
            $couple = $this->makeCouple(['name' => 'Couple Cat '.($index + 1)]);

            // Couple submits a formal booking request through the unified Explore Vendors workflow (no VendorInquiry row).
            $this->actingAs($couple)
                ->post(route('vendors.inquire', $vendor), [
                    'couple_name' => $couple->name,
                    'email' => $couple->email,
                    'phone' => '+94 77 200 000'.($index + 1),
                    'wedding_date' => now()->addMonths(4 + $index)->toDateString(),
                    'event_venue' => 'Heritance Tea Factory',
                    'package_tier' => 'Signature',
                    'message' => 'Booking request for '.$spec['business_name'],
                ])
                ->assertRedirect();

            $booking = Booking::query()
                ->where('vendor_id', $vendor->id)
                ->where('user_id', $couple->id)
                ->firstOrFail();

            $this->assertSame(
                0,
                VendorInquiry::query()->where('vendor_id', $vendor->id)->where('user_id', $couple->id)->count()
            );

            // Booking Requests page renders the shared chat entry point with couple + booking context.
            $this->actingAs($vendorOwner)
                ->get(route('vendor.bookings'))
                ->assertOk()
                ->assertSee('data-chat-open-couple="'.$couple->id.'"', false)
                ->assertSee('data-chat-open-booking="'.$booking->id.'"', false);

            // Unauthorized couple without a booking or inquiry for this vendor is still blocked.
            $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.draft', ['couple' => $otherCouple->id]))
                ->assertNotFound();

            $this->actingAs($vendorOwner)
                ->postJson(route('vendor.messages.start'), [
                    'couple' => $otherCouple->id,
                    'body' => 'Should be rejected',
                ])
                ->assertStatus(422);

            // Vendor opens draft from booking request (both with explicit booking ID and couple-only fallback).
            $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.draft', ['couple' => $couple->id, 'booking' => $booking->id]))
                ->assertOk()
                ->assertJsonPath('existing', false)
                ->assertJsonPath('title', $couple->name)
                ->assertJsonPath('subtitle', 'Booking '.$booking->reference_code);

            $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.draft', ['couple' => $couple->id]))
                ->assertOk()
                ->assertJsonPath('existing', false)
                ->assertJsonPath('subtitle', 'Booking '.$booking->reference_code);

            // Full Messages page draft fallback works without JS before any message is sent.
            $this->actingAs($vendorOwner)
                ->get(route('vendor.messages', ['couple' => $couple->id, 'booking' => $booking->id]))
                ->assertOk()
                ->assertSee('New message to '.$couple->name)
                ->assertSee('Booking '.$booking->reference_code);

            // Vendor sends first message -> creates single conversation, updates counts & notifies couple.
            $vendorMessage = 'Hello from '.$spec['business_name'].' regarding '.$booking->reference_code;
            $startResponse = $this->actingAs($vendorOwner)
                ->postJson(route('vendor.messages.start'), [
                    'couple' => $couple->id,
                    'booking' => $booking->id,
                    'body' => $vendorMessage,
                ])
                ->assertCreated()
                ->assertJsonPath('title', $couple->name)
                ->assertJsonPath('unread', 0)
                ->assertJsonPath('count', 1);

            $conversationId = (int) $startResponse->json('conversation_id');
            $this->assertGreaterThan(0, $conversationId);

            // Couple sees unread count = 1, receives notification, and finds conversation in list search data.
            $this->actingAs($couple)
                ->getJson(route('workspace.messages.live'))
                ->assertOk()
                ->assertJsonPath('unread', 1);

            $coupleList = $this->actingAs($couple)
                ->getJson(route('workspace.messages.list'))
                ->assertOk()
                ->assertJsonPath('count', 1)
                ->assertJsonPath('unread', 1);
            $this->assertStringContainsString(strtolower($spec['business_name']), (string) $coupleList->json('html'));
            $this->assertStringContainsString('data-chat-search=', (string) $coupleList->json('html'));

            $this->assertTrue(
                $couple->notifications()->where('type', ChatMessageReceived::class)->exists()
            );

            // Couple opens existing conversation via draft endpoint (dock sync) -> reuses existing thread, no blank draft.
            $this->actingAs($couple)
                ->getJson(route('workspace.messages.draft', ['vendor' => $vendor->slug]))
                ->assertOk()
                ->assertJsonPath('existing', true)
                ->assertJsonPath('conversation_id', $conversationId)
                ->assertJsonPath('unread_in_conversation', 1)
                ->assertJsonPath('count', 1);

            // Couple replies -> two-way messaging updates vendor unread count and notification.
            $coupleReply = 'Thank you! Looking forward to working with '.$spec['business_name'];
            $this->actingAs($couple)
                ->postJson(route('workspace.messages.send', $conversationId), [
                    'body' => $coupleReply,
                ])
                ->assertCreated()
                ->assertJsonPath('conversation_id', $conversationId)
                ->assertJsonPath('count', 1);

            $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.live'))
                ->assertOk()
                ->assertJsonPath('unread', 1);

            $this->assertTrue(
                $vendorOwner->notifications()->where('type', ChatMessageReceived::class)->exists()
            );

            // Vendor clicking "Message couple" again reuses the existing conversation in both dock and full page.
            $reopenDock = $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.draft', ['couple' => $couple->id, 'booking' => $booking->id]))
                ->assertOk()
                ->assertJsonPath('existing', true)
                ->assertJsonPath('conversation_id', $conversationId)
                ->assertJsonPath('unread_in_conversation', 1)
                ->assertJsonPath('count', 1);
            $this->assertStringContainsString($coupleReply, (string) $reopenDock->json('messages_html'));

            // Full Messages page opened with ?couple=&booking= opens the existing thread directly and marks it read.
            $this->actingAs($vendorOwner)
                ->get(route('vendor.messages', ['couple' => $couple->id, 'booking' => $booking->id]))
                ->assertOk()
                ->assertSee($vendorMessage)
                ->assertSee($coupleReply)
                ->assertDontSee('New message to '.$couple->name);

            $this->actingAs($vendorOwner)
                ->getJson(route('vendor.messages.live'))
                ->assertOk()
                ->assertJsonPath('unread', 0);

            // Posting start again never creates a duplicate conversation.
            $this->actingAs($vendorOwner)
                ->postJson(route('vendor.messages.start'), [
                    'couple' => $couple->id,
                    'booking' => $booking->id,
                    'body' => 'Follow-up note.',
                ])
                ->assertCreated()
                ->assertJsonPath('conversation_id', $conversationId);

            $this->assertSame(
                1,
                Conversation::query()
                    ->where('couple_id', $couple->id)
                    ->where('vendor_id', $vendor->id)
                    ->count()
            );
        }
    }

    public function test_vendor_cannot_start_chat_using_another_vendors_booking_and_multi_storefront_owners_scope_correctly(): void
    {
        [$vendorOwner, $portfolioStorefront] = $this->makeVendor([
            'vendor' => [
                'vendor_type' => 'portfolio',
                'category' => 'photography',
                'business_name' => 'Multi-Storefront Photo',
            ],
        ]);
        $rentalStorefront = Vendor::factory()->create([
            'user_id' => $vendorOwner->id,
            'vendor_type' => 'rental',
            'category' => 'tent-rental',
            'business_name' => 'Multi-Storefront Rental',
            'slug' => 'multi-storefront-rental-'.Str::lower(Str::random(5)),
            'verification_status' => 'approved',
            'activation_status' => 'active',
            'location' => 'colombo',
        ]);
        [$otherVendorOwner, $otherVendor] = $this->makeVendor([
            'vendor' => [
                'vendor_type' => 'service',
                'category' => 'music-bands',
                'business_name' => 'Other Storefront Band',
            ],
        ]);

        $couple = $this->makeCouple(['name' => 'Scoped Couple']);

        // Couple books the rental storefront and also books an unrelated vendor's storefront.
        $this->actingAs($couple)
            ->post(route('vendors.inquire', $rentalStorefront), [
                'couple_name' => $couple->name,
                'email' => $couple->email,
                'phone' => '+94 77 333 4444',
                'wedding_date' => now()->addMonths(5)->toDateString(),
                'event_venue' => 'Cinnamon Grand',
                'package_tier' => 'Signature',
                'message' => 'Rental tent booking request.',
            ])
            ->assertRedirect();

        $this->actingAs($couple)
            ->post(route('vendors.inquire', $otherVendor), [
                'couple_name' => $couple->name,
                'email' => $couple->email,
                'phone' => '+94 77 333 4444',
                'wedding_date' => now()->addMonths(6)->toDateString(),
                'event_venue' => 'Cinnamon Grand',
                'package_tier' => 'Signature',
                'message' => 'Band booking request.',
            ])
            ->assertRedirect();

        $rentalBooking = Booking::query()->where('vendor_id', $rentalStorefront->id)->firstOrFail();
        $otherBooking = Booking::query()->where('vendor_id', $otherVendor->id)->firstOrFail();

        // Multi-storefront owner cannot open chat with another vendor's booking ID.
        $this->actingAs($vendorOwner)
            ->getJson(route('vendor.messages.draft', ['couple' => $couple->id, 'booking' => $otherBooking->id]))
            ->assertNotFound();

        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'booking' => $otherBooking->id,
                'body' => 'Should fail',
            ])
            ->assertStatus(422);

        // Other vendor owner cannot hijack the rental storefront's booking ID.
        $this->actingAs($otherVendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'booking' => $rentalBooking->id,
                'body' => 'Should fail',
            ])
            ->assertStatus(422);

        // Multi-storefront owner starting chat from the rental booking attaches the conversation to the rental storefront.
        $this->actingAs($vendorOwner)
            ->postJson(route('vendor.messages.start'), [
                'couple' => $couple->id,
                'booking' => $rentalBooking->id,
                'body' => 'Confirming your tent delivery details.',
            ])
            ->assertCreated();

        $conversation = Conversation::query()->sole();
        $this->assertSame($rentalStorefront->id, $conversation->vendor_id);
        $this->assertNotSame($portfolioStorefront->id, $conversation->vendor_id);
    }
}
