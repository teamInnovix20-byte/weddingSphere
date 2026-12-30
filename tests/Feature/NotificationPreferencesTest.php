<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TestNotification;
use App\Notifications\WorkspaceNotification;
use App\Support\NotificationPreferences;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotificationPreferencesTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_guests_cannot_view_or_save_notification_preferences(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->get(route('settings.show', 'notifications'))->assertRedirect(route('login'));
        $this->post(route('settings.notifications.channels'), [])->assertRedirect(route('login'));
        $this->post(route('settings.notifications.quiet-hours'), [])->assertRedirect(route('login'));
        $this->post(route('settings.notifications.contact'), [])->assertRedirect(route('login'));
        $this->post(route('settings.notifications.test'))->assertRedirect(route('login'));
    }

    public function test_notification_preferences_page_renders_saved_values(): void
    {
        $user = User::factory()->create([
            'role' => 'couple',
            'email' => 'couple@example.lk',
            'phone' => '+94 77 123 4567',
        ]);

        $channels = NotificationPreferences::defaults($user)['channels'];
        $channels['guest_replies']['app'] = false;
        $channels['payments']['whatsapp'] = false;

        NotificationPreferences::saveChannels($user, $channels);
        NotificationPreferences::saveQuietHours($user, true, '23:00', '06:00');
        NotificationPreferences::saveContact($user, [
            'email' => 'alerts@example.lk',
            'phone' => '+94 71 234 5678',
            'whatsapp' => '+94 76 345 6789',
            'backup_email' => 'backup@example.lk',
        ]);

        $response = $this->actingAs($user->fresh())
            ->get(route('settings.show', 'notifications'));

        $response->assertOk()
            ->assertSee('Notification Preferences')
            ->assertSee('Quiet Hours On')
            ->assertSee('In-app alerts on')
            ->assertSee('alerts@example.lk')
            ->assertSee('+94 71 234 5678')
            ->assertDontSee('+94 76 345 6789')
            ->assertDontSee('WhatsApp')
            ->assertSee('backup@example.lk')
            ->assertSee('23:00', false)
            ->assertSee('06:00', false);
    }

    public function test_channel_matrix_is_saved_per_user(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $channels = NotificationPreferences::defaults($user)['channels'];
        $channels['guest_replies']['app'] = false;
        $channels['guest_replies']['email'] = true;
        $channels['vendor_messages']['whatsapp'] = false;
        $channels['payments']['app'] = true;

        $this->actingAs($user)
            ->post(route('settings.notifications.channels'), ['channels' => $channels])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHas('status', 'Notification preferences saved.');

        $saved = NotificationPreferences::forUser($user->fresh());

        $this->assertFalse($saved['channels']['guest_replies']['app']);
        $this->assertTrue($saved['channels']['guest_replies']['email']);
        $this->assertFalse($saved['channels']['vendor_messages']['whatsapp']);
        $this->assertTrue($saved['channels']['payments']['app']);
        $this->assertTrue($saved['channels']['checklist_reminders']['app']);

        // Malformed nested input is normalised to unchecked booleans, not a 500.
        $this->actingAs($user)
            ->post(route('settings.notifications.channels'), [
                'channels' => [
                    'guest_replies' => 'not-an-array',
                    'payments' => ['app' => ['nested' => 'value']],
                ],
            ])
            ->assertRedirect(route('settings.show', 'notifications'));

        $malformed = NotificationPreferences::forUser($user->fresh());

        $this->assertFalse($malformed['channels']['guest_replies']['app']);
        $this->assertFalse($malformed['channels']['payments']['app']);
    }

    public function test_quiet_hours_are_saved_and_validated(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->post(route('settings.notifications.quiet-hours'), [
                'quiet_hours_enabled' => '1',
                'quiet_from' => '22:00',
                'quiet_to' => '07:00',
            ])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHas('status', 'Quiet hours saved.');

        $saved = NotificationPreferences::forUser($user->fresh());

        $this->assertTrue($saved['quiet_hours']['enabled']);
        $this->assertSame('22:00', $saved['quiet_hours']['from']);
        $this->assertSame('07:00', $saved['quiet_hours']['to']);

        $this->actingAs($user)
            ->from(route('settings.show', 'notifications'))
            ->post(route('settings.notifications.quiet-hours'), [
                'quiet_hours_enabled' => '1',
                'quiet_from' => '22:00',
                'quiet_to' => '22:00',
            ])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHasErrors('quiet_to');

        $this->actingAs($user)
            ->from(route('settings.show', 'notifications'))
            ->post(route('settings.notifications.quiet-hours'), [
                'quiet_hours_enabled' => '1',
                'quiet_from' => '25:00',
                'quiet_to' => '07:00',
            ])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHasErrors('quiet_from');

        $unchanged = NotificationPreferences::forUser($user->fresh());

        $this->assertTrue($unchanged['quiet_hours']['enabled']);
        $this->assertSame('22:00', $unchanged['quiet_hours']['from']);
        $this->assertSame('07:00', $unchanged['quiet_hours']['to']);
    }

    public function test_contact_details_are_saved_and_validated(): void
    {
        $user = User::factory()->create([
            'role' => 'couple',
            'email' => 'couple@example.lk',
            'phone' => '+94 77 123 4567',
        ]);

        $this->actingAs($user)
            ->post(route('settings.notifications.contact'), [
                'notify_email' => 'alerts@example.lk',
                'notify_phone' => '+94 71 234 5678',
                'notify_whatsapp' => '+94 76 345 6789',
                'notify_backup_email' => 'backup@example.lk',
            ])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHas('status', 'Notification contact details saved.');

        $saved = NotificationPreferences::forUser($user->fresh());

        $this->assertSame('alerts@example.lk', $saved['contact']['email']);
        $this->assertSame('+94 71 234 5678', $saved['contact']['phone']);
        $this->assertSame('+94 76 345 6789', $saved['contact']['whatsapp']);
        $this->assertSame('backup@example.lk', $saved['contact']['backup_email']);

        $this->actingAs($user)
            ->from(route('settings.show', 'notifications'))
            ->post(route('settings.notifications.contact'), [
                'notify_email' => 'not-an-email',
                'notify_backup_email' => 'also-not-an-email',
            ])
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHasErrors(['notify_email', 'notify_backup_email']);

        $unchanged = NotificationPreferences::forUser($user->fresh());

        $this->assertSame('alerts@example.lk', $unchanged['contact']['email']);
        $this->assertSame('backup@example.lk', $unchanged['contact']['backup_email']);
    }

    public function test_sending_a_test_alert_creates_a_real_in_app_notification_for_the_signed_in_user(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        $other = User::factory()->create(['role' => 'couple']);

        $this->actingAs($user)
            ->post(route('settings.notifications.test'))
            ->assertRedirect(route('settings.show', 'notifications'))
            ->assertSessionHas('status', 'Test alert sent to your notification bell.');

        $notification = $user->notifications()->sole();

        $this->assertSame(TestNotification::class, $notification->type);
        $this->assertNull($notification->read_at);
        $this->assertSame('system', $notification->data['category']);
        $this->assertSame('Test Alert', $notification->data['tag']);
        $this->assertSame('Your in-app notifications are working', $notification->data['title']);
        $this->assertSame(route('settings.show', 'notifications'), $notification->data['action_url']);
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_disabling_the_app_channel_suppresses_matching_in_app_notifications(): void
    {
        $user = User::factory()->create(['role' => 'couple']);

        $channels = NotificationPreferences::defaults($user)['channels'];
        $channels['guest_replies']['app'] = false;
        $channels['vendor_messages']['app'] = false;
        NotificationPreferences::saveChannels($user, $channels);

        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_GUESTS));
        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_INQUIRIES));
        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_BOOKINGS));

        $this->assertSame(1, $user->notifications()->count());
        $this->assertSame('bookings', $user->notifications()->sole()->data['category']);
    }

    public function test_quiet_hours_suppress_non_urgent_categories_but_allow_urgent_and_system(): void
    {
        $user = User::factory()->create(['role' => 'couple']);
        NotificationPreferences::saveQuietHours($user, true, '22:00', '07:00');
        $user->refresh();

        // 20:00 UTC is 01:30 in Colombo (Asia/Colombo, UTC+5:30).
        Carbon::setTestNow(Carbon::parse('2026-12-22 20:00:00', 'UTC'));

        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_GUESTS));
        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_BOOKINGS));
        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_SYSTEM));

        $categories = $user->notifications()->get()->pluck('data.category')->all();
        sort($categories);

        $this->assertSame(['bookings', 'system'], $categories);
        $this->assertFalse(NotificationPreferences::allowsInApp($user, WorkspaceNotification::CATEGORY_GUESTS));

        // 06:00 UTC is 11:30 in Colombo, outside quiet hours.
        Carbon::setTestNow(Carbon::parse('2026-12-22 06:00:00', 'UTC'));
        $this->assertTrue(NotificationPreferences::allowsInApp($user, WorkspaceNotification::CATEGORY_GUESTS));

        $user->notify(new PreferenceProbeNotification(WorkspaceNotification::CATEGORY_GUESTS));
        $this->assertSame(3, $user->notifications()->count());
    }
}

class PreferenceProbeNotification extends WorkspaceNotification
{
    public function __construct(private readonly string $category) {}

    /**
     * @return array<string, mixed>
     */
    protected function payload(): array
    {
        return [
            'category' => $this->category,
            'tone' => 'gold',
            'icon' => 'bell',
            'tag' => 'Probe',
            'title' => 'Preference probe notification',
            'body' => 'Used to verify channel and quiet-hours gating.',
            'reference' => 'Probe',
            'action_label' => 'Open notifications',
            'action_url' => route('workspace.notifications'),
            'wedding_id' => null,
            'meta' => [],
        ];
    }
}
