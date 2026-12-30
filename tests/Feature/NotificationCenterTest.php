<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use App\Notifications\RsvpReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationCenterTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: Wedding, 2: GuestParty, 3: Guest, 4: Guest}
     */
    private function invitation(): array
    {
        $user = User::factory()->create(['role' => 'couple']);
        $wedding = Wedding::factory()->create([
            'user_id' => $user->id,
            'bride_name' => 'Claire',
            'groom_name' => 'Julian',
        ]);

        $party = $wedding->guestParties()->create([
            'display_name' => 'The Ratnayake Household',
            'side' => 'bride',
            'ceremonies' => 'both',
            'dispatch_status' => 'delivered',
        ]);

        $mohan = $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Mohan Ratnayake',
            'role' => 'primary',
            'age_group' => 'adult',
            'is_primary_contact' => true,
            'rsvp_status' => 'pending',
            'sort_order' => 0,
        ]);

        $swarna = $party->guests()->create([
            'wedding_id' => $wedding->id,
            'name' => 'Swarna Ratnayake',
            'role' => 'companion',
            'age_group' => 'adult',
            'rsvp_status' => 'pending',
            'sort_order' => 1,
        ]);

        return [$user, $wedding, $party, $mohan, $swarna];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function makeNotification(User $user, array $data = [], ?string $readAt = null): DatabaseNotification
    {
        return $user->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => RsvpReceived::class,
            'data' => array_merge([
                'category' => 'guests',
                'tone' => 'green',
                'icon' => 'users',
                'tag' => 'Attending',
                'title' => 'Test notification',
                'body' => 'Test body',
                'reference' => '1 guest',
                'action_label' => 'View guest list',
                'action_url' => route('workspace.guests'),
                'wedding_id' => null,
                'meta' => [],
            ], $data),
            'read_at' => $readAt,
        ]);
    }

    public function test_submitting_an_rsvp_notifies_the_wedding_owner_with_a_plain_summary(): void
    {
        [$owner, , $party, $mohan, $swarna] = $this->invitation();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending', 'dietary_requirements' => ['diabetic']],
                $swarna->id => ['status' => 'declined'],
            ],
            'wishes' => 'May the Triple Gem bless your union.',
        ])->assertRedirect();

        $notifications = $owner->notifications()->get();
        $this->assertCount(1, $notifications);

        $notification = $notifications->first();
        $this->assertSame(RsvpReceived::class, $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertSame('guests', $notification->data['category']);
        $this->assertSame('green', $notification->data['tone']);
        $this->assertSame('Attending', $notification->data['tag']);
        $this->assertSame('The Ratnayake Household is attending', $notification->data['title']);
        $this->assertStringContainsString('1 attending, 1 declined.', $notification->data['body']);
        $this->assertStringContainsString('Dietary: Diabetic / Low Sugar.', $notification->data['body']);
        $this->assertStringContainsString('May the Triple Gem bless your union.', $notification->data['body']);
        $this->assertSame('2 guests', $notification->data['reference']);
        $this->assertSame(route('workspace.guests', ['q' => 'The Ratnayake Household']), $notification->data['action_url']);
        $this->assertSame($party->id, $notification->data['meta']['party_id']);
    }

    public function test_declining_creates_a_declined_notification(): void
    {
        [$owner, , $party, $mohan, $swarna] = $this->invitation();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'no',
            'guests' => [
                $mohan->id => ['status' => 'attending'],
                $swarna->id => ['status' => 'attending'],
            ],
        ])->assertRedirect();

        $notification = $owner->notifications()->sole();
        $this->assertSame('Declined', $notification->data['tag']);
        $this->assertSame('wine', $notification->data['tone']);
        $this->assertSame('The Ratnayake Household declined', $notification->data['title']);
        $this->assertStringStartsWith('0 attending, 2 declined.', $notification->data['body']);
    }

    public function test_an_identical_resubmission_does_not_create_a_duplicate(): void
    {
        [$owner, , $party, $mohan, $swarna] = $this->invitation();

        $payload = [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending', 'dietary_requirements' => ['diabetic']],
                $swarna->id => ['status' => 'attending'],
            ],
            'wishes' => 'Congratulations!',
        ];

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), $payload)->assertRedirect();
        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), $payload)->assertRedirect();

        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_a_changed_resubmission_creates_an_updated_notification(): void
    {
        [$owner, , $party, $mohan, $swarna] = $this->invitation();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending'],
                $swarna->id => ['status' => 'attending'],
            ],
        ])->assertRedirect();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending'],
                $swarna->id => ['status' => 'declined'],
            ],
        ])->assertRedirect();

        $this->assertSame(2, $owner->notifications()->count());

        $latest = $owner->notifications()->get()->first(
            fn ($notification) => ($notification->data['tag'] ?? null) === 'RSVP Updated'
        );

        $this->assertNotNull($latest);
        $this->assertSame('gold', $latest->data['tone']);
        $this->assertSame('The Ratnayake Household updated their RSVP', $latest->data['title']);
        $this->assertStringContainsString('1 attending, 1 declined.', $latest->data['body']);
    }

    public function test_notifications_index_only_shows_the_signed_in_users_notifications(): void
    {
        [$owner, , $party] = $this->invitation();
        $other = User::factory()->create(['role' => 'couple']);

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'no',
            'guests' => $party->guests()->pluck('id')->mapWithKeys(fn ($id) => [$id => ['status' => 'attending']])->all(),
        ])->assertRedirect();

        $this->actingAs($other)
            ->get(route('workspace.notifications'))
            ->assertOk()
            ->assertDontSee('The Ratnayake Household');

        $this->actingAs($owner)
            ->get(route('workspace.notifications'))
            ->assertOk()
            ->assertSee('The Ratnayake Household declined')
            ->assertSee('Claire &amp; Julian', false);
    }

    public function test_category_and_unread_filters_work(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->makeNotification($user, ['category' => 'guests', 'title' => 'Guest reply unread']);
        $this->makeNotification($user, ['category' => 'bookings', 'title' => 'Booking update unread', 'tone' => 'gold']);
        $this->makeNotification($user, ['category' => 'guests', 'title' => 'Guest reply read'], now()->toDateTimeString());

        $all = $this->actingAs($user)->get(route('workspace.notifications'));
        $all->assertOk()->assertSee('Guest reply unread')->assertSee('Booking update unread')->assertSee('Guest reply read');
        $this->assertSame(['all', 'guests', 'bookings'], $all->viewData('visibleCategories'));

        $guests = $this->actingAs($user)->get(route('workspace.notifications', ['category' => 'guests']));
        $guests->assertOk()->assertSee('Guest reply unread');
        $guests->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertSame('guests', $notification->data['category'])
        );

        $bookings = $this->actingAs($user)->get(route('workspace.notifications', ['category' => 'bookings']));
        $bookings->assertOk()->assertSee('Booking update unread');
        $bookings->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertSame('bookings', $notification->data['category'])
        );

        $unread = $this->actingAs($user)->get(route('workspace.notifications', ['unread' => 1]));
        $unread->assertOk()->assertSee('Guest reply unread');
        $unread->viewData('notifications')->getCollection()->each(
            fn ($notification) => $this->assertNull($notification->read_at)
        );
        $this->assertSame(2, $unread->viewData('notifications')->total());
    }

    public function test_the_bell_opens_a_recent_notifications_popover_with_a_view_all_link(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        Wedding::factory()->create(['user_id' => $user->id]);
        $this->makeNotification($user, ['title' => 'Popover reply one']);
        $this->makeNotification($user, ['title' => 'Popover reply two'], now()->toDateTimeString());

        $this->actingAs($user)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('data-notification-popover hidden', false)
            ->assertSee('Popover reply one')
            ->assertSee('Popover reply two')
            ->assertSee('Mark all as read')
            ->assertSee('View all notifications')
            ->assertSee(route('workspace.notifications'), false);
    }

    public function test_the_bell_component_is_reused_on_vendor_and_admin_layouts(): void
    {
        $vendorUser = User::factory()->create(['role' => 'vendor']);
        $vendor = Vendor::factory()->create(['user_id' => $vendorUser->id]);
        $this->makeNotification($vendorUser, ['title' => 'Vendor portal update']);

        $this->actingAs($vendorUser)
            ->get(route('vendor.dashboard'))
            ->assertOk()
            ->assertSee('data-notification-bell', false)
            ->assertSee('Vendor portal update')
            ->assertSee('View all notifications')
            ->assertSee(route('vendor.notifications'), false);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.overview'))
            ->assertOk()
            ->assertSee('data-notification-bell', false)
            ->assertSee('data-notification-popover hidden', false)
            ->assertDontSee('data-bell-count', false);
    }

    public function test_notifications_are_paginated(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        foreach (range(1, 9) as $i) {
            $this->makeNotification($user, ['title' => "Reply number {$i}"]);
        }

        $pageOne = $this->actingAs($user)->get(route('workspace.notifications'));
        $pageOne->assertOk();
        $this->assertSame(8, $pageOne->viewData('notifications')->count());
        $this->assertSame(9, $pageOne->viewData('notifications')->total());

        $pageTwo = $this->actingAs($user)->get(route('workspace.notifications', ['page' => 2]));
        $pageTwo->assertOk();
        $this->assertSame(1, $pageTwo->viewData('notifications')->count());
    }

    public function test_marking_a_notification_and_all_notifications_as_read(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        $first = $this->makeNotification($user, ['title' => 'First reply']);
        $this->makeNotification($user, ['title' => 'Second reply']);

        $this->actingAs($user)
            ->from(route('workspace.notifications'))
            ->patch(route('workspace.notifications.read', $first->id))
            ->assertRedirect(route('workspace.notifications'))
            ->assertSessionHas('status');

        $this->assertNotNull($first->fresh()->read_at);
        $this->assertSame(1, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->from(route('workspace.notifications'))
            ->post(route('workspace.notifications.read-all'))
            ->assertRedirect(route('workspace.notifications'));

        $this->assertSame(0, $user->unreadNotifications()->count());
    }

    public function test_opening_a_notification_marks_it_read_and_redirects_to_its_action_url(): void
    {
        [$owner, , $party, $mohan, $swarna] = $this->invitation();

        $this->post(route('guest.invitation.rsvp', ['token' => $party->invitation_token]), [
            'attending' => 'yes',
            'guests' => [
                $mohan->id => ['status' => 'attending'],
                $swarna->id => ['status' => 'attending'],
            ],
        ])->assertRedirect();

        $notification = $owner->notifications()->sole();

        $this->actingAs($owner)
            ->post(route('workspace.notifications.open', $notification->id))
            ->assertRedirect(route('workspace.guests', ['q' => 'The Ratnayake Household']));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_opening_a_notification_rejects_an_external_action_url(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        $notification = $this->makeNotification($user, ['action_url' => 'https://evil.example/phish']);

        $this->actingAs($user)
            ->post(route('workspace.notifications.open', $notification->id))
            ->assertRedirect(route('workspace.notifications'));

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_another_user_cannot_read_or_open_someone_elses_notification(): void
    {
        $owner = User::factory()->create(['role' => 'couple']);
        $other = User::factory()->create(['role' => 'couple']);
        $notification = $this->makeNotification($owner, ['title' => 'Private reply']);

        $this->actingAs($other)->patch(route('workspace.notifications.read', $notification->id))->assertNotFound();
        $this->actingAs($other)->post(route('workspace.notifications.open', $notification->id))->assertNotFound();

        $this->actingAs($other)->post(route('workspace.notifications.read-all'))->assertRedirect();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_topbar_bell_shows_the_real_unread_count(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        Wedding::factory()->create(['user_id' => $user->id]);
        $first = $this->makeNotification($user, ['title' => 'Unread one']);
        $this->makeNotification($user, ['title' => 'Unread two']);
        $this->makeNotification($user, ['title' => 'Already read'], now()->toDateTimeString());

        $this->actingAs($user)
            ->get(route('workspace.notifications'))
            ->assertOk()
            ->assertSee('data-bell-count', false)
            ->assertDontSee('data-sidebar-unread', false)
            ->assertDontSee('data-nav-name="Notifications"', false)
            ->assertSee('aria-label="Notifications (2 unread)"', false);

        $first->markAsRead();
        $this->actingAs($user)->post(route('workspace.notifications.read-all'))->assertRedirect();

        $this->actingAs($user)
            ->get(route('workspace.notifications'))
            ->assertOk()
            ->assertDontSee('data-bell-count', false)
            ->assertDontSee('data-sidebar-unread', false)
            ->assertSee('aria-label="Notifications"', false);
    }

    public function test_guest_routes_remain_public_but_notification_routes_require_login(): void
    {
        $this->get(route('workspace.notifications'))->assertRedirect(route('login'));
        $this->post(route('workspace.notifications.read-all'))->assertRedirect(route('login'));

        [$owner] = $this->invitation();
        $notification = $this->makeNotification($owner);

        $this->patch(route('workspace.notifications.read', $notification->id))->assertRedirect(route('login'));
        $this->post(route('workspace.notifications.open', $notification->id))->assertRedirect(route('login'));
        $this->get(route('workspace.notifications.live'))->assertRedirect(route('login'));
    }

    public function test_public_pages_do_not_render_a_notification_bell_for_guests(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('data-notification-bell', false)
            ->assertDontSee('aria-label="Notifications"', false);

        $this->get(route('vendors.explore'))
            ->assertOk()
            ->assertDontSee('data-notification-bell', false)
            ->assertDontSee('aria-label="Notifications"', false);
    }

    public function test_the_bell_live_endpoint_returns_scoped_unread_state_and_escaped_popover_html(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        $other = User::factory()->create(['role' => 'couple']);
        Wedding::factory()->create(['user_id' => $user->id]);

        $this->makeNotification($user, ['title' => 'Live unread reply']);
        $this->makeNotification($user, ['title' => 'Live read reply'], now()->toDateTimeString());
        $this->makeNotification($user, ['title' => '<script>alert(1)</script>']);
        $this->makeNotification($other, ['title' => 'Other user private reply']);

        $this->actingAs($user)
            ->get(route('workspace.overview'))
            ->assertOk()
            ->assertSee('data-notification-poll-url="'.route('workspace.notifications.live').'"', false)
            ->assertSee('data-notification-poll-interval="30000"', false);

        $response = $this->actingAs($user)->getJson(route('workspace.notifications.live', [
            'empty_title' => 'Nothing new right now',
            'empty_message' => 'New guest replies will land here.',
        ]));

        $response->assertOk()
            ->assertJson([
                'unread' => 2,
                'count_label' => '2',
            ]);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        $html = (string) $response->json('popover_html');
        $this->assertStringContainsString('Live unread reply', $html);
        $this->assertStringContainsString('Live read reply', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringNotContainsString('Other user private reply', $html);
        $this->assertStringContainsString(route('workspace.notifications'), $html);
    }

    public function test_the_bell_live_endpoint_uses_the_requested_empty_state_copy(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $response = $this->actingAs($user)->getJson(route('workspace.notifications.live', [
            'empty_title' => 'All quiet for now',
            'empty_message' => 'RSVP replies will show up here.',
        ]));

        $response->assertOk()->assertJson([
            'unread' => 0,
            'count_label' => '0',
        ]);

        $html = (string) $response->json('popover_html');
        $this->assertStringContainsString('All quiet for now', $html);
        $this->assertStringContainsString('RSVP replies will show up here.', $html);
    }

    public function test_default_empty_notification_panels_do_not_mention_rsvp(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $page = $this->actingAs($user)->get(route('workspace.notifications'));

        $page->assertOk()
            ->assertSee('New updates will show up here.')
            ->assertSee('data-notification-empty-message="New updates will show up here."', false)
            ->assertDontSee('New guest RSVP replies will show up here.');

        $live = $this->actingAs($user)->getJson(route('workspace.notifications.live'));

        $live->assertOk();
        $html = (string) $live->json('popover_html');
        $this->assertStringContainsString('New updates will show up here.', $html);
        $this->assertStringNotContainsString('New guest RSVP replies will show up here.', $html);
    }
}
