<?php

namespace Database\Seeders;

use App\Models\GuestParty;
use App\Models\User;
use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\Wedding;
use App\Notifications\InquiryReceived;
use App\Notifications\RsvpReceived;
use App\Notifications\SystemAlert;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /**
     * Build demo notifications for every seeded portal from real seeded records:
     * guest RSVP replies for the couple, a real booking inquiry for the vendor,
     * and a live-storefront system alert for administrators.
     */
    public function run(): void
    {
        $this->seedCoupleNotifications();
        $this->seedVendorNotifications();
        $this->seedAdminNotifications();
    }

    private function seedCoupleNotifications(): void
    {
        $wedding = Wedding::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'couple@weddingsphere.lk'))
            ->first()
            ?? Wedding::query()->whereHas('user')->first();

        $owner = $wedding?->user;

        if (! $owner) {
            $this->command?->warn('NotificationSeeder skipped couple notifications: no wedding owner found.');

            return;
        }

        if ($owner->notifications()->exists()) {
            $this->command?->info('NotificationSeeder skipped couple notifications: notifications already exist.');

            return;
        }

        $parties = GuestParty::query()
            ->where('wedding_id', $wedding->id)
            ->whereHas('guests', fn ($query) => $query->where('rsvp_status', '!=', 'pending'))
            ->with(['guests' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->get()
            ->sortByDesc(fn (GuestParty $party) => $party->guests
                ->map(fn ($guest) => $guest->responded_at?->timestamp ?? 0)
                ->max() ?? 0)
            ->take(10)
            ->values();

        if ($parties->isEmpty()) {
            $this->command?->warn('NotificationSeeder skipped couple notifications: no RSVP replies found.');

            return;
        }

        foreach ($parties as $index => $party) {
            $guests = $party->guests;
            $attending = $guests->where('rsvp_status', 'attending')->count();
            $variant = $attending > 0 ? RsvpReceived::CONFIRMED : RsvpReceived::DECLINED;

            $notification = RsvpReceived::fromParty($party, $guests, $variant);

            $createdAt = now()->subHours(2 + $index * 6)->subMinutes(($index * 17) % 60);
            $readAt = $index % 3 === 2 ? $createdAt->copy()->addMinutes(40) : null;

            $owner->notifications()->create([
                'id' => (string) Str::uuid(),
                'type' => RsvpReceived::class,
                'data' => $notification->toDatabase($owner),
                'read_at' => $readAt,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);
        }

        $this->command?->info(sprintf('Seeded %d couple notifications from seeded RSVP replies.', $parties->count()));
    }

    private function seedVendorNotifications(): void
    {
        $owner = User::query()->where('email', 'vendor@weddingsphere.lk')->first();

        if (! $owner) {
            $this->command?->warn('NotificationSeeder skipped vendor notifications: no seeded vendor account found.');

            return;
        }

        if ($owner->notifications()->exists()) {
            $this->command?->info('NotificationSeeder skipped vendor notifications: notifications already exist.');

            return;
        }

        $vendor = Vendor::query()
            ->where('user_id', $owner->getKey())
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->first();

        if (! $vendor) {
            $this->command?->warn('NotificationSeeder skipped vendor notifications: seeded vendor has no storefront.');

            return;
        }

        $couple = User::query()->where('email', 'couple@weddingsphere.lk')->first();
        $wedding = $couple?->weddings()->orderByDesc('wedding_date')->first();
        $email = $couple?->email ?: 'couple@weddingsphere.lk';

        $inquiry = VendorInquiry::query()
            ->where('vendor_id', $vendor->getKey())
            ->where('email', $email)
            ->first();

        if (! $inquiry) {
            $startingPrice = (float) ($vendor->starting_price ?? 0);

            $inquiry = VendorInquiry::create([
                'vendor_id' => $vendor->getKey(),
                'user_id' => $couple?->getKey(),
                'couple_name' => $couple?->name ?: 'Shenali & Dinuka',
                'email' => $email,
                'phone' => $couple?->phone ?: '+94 77 123 4567',
                'wedding_date' => ($wedding?->wedding_date ?? now()->addMonths(6))->toDateString(),
                'event_venue' => $wedding?->venue_name ?: 'Heritage Tea Factory',
                'package_tier' => 'Signature',
                'package_name' => 'Signature Wedding Package',
                'package_price' => $startingPrice,
                'deposit_amount' => round($startingPrice * 0.2, 2),
                'message' => 'We would love to check availability for our Poruwa ceremony and reception.',
                'status' => 'new',
            ]);

            $inquiry->reference_code = sprintf('WS-INQ-%s-%04d', now()->format('Y'), $inquiry->id);
            $inquiry->save();
        }

        $notification = InquiryReceived::fromInquiry($inquiry->fresh());
        $createdAt = now()->subHours(4);

        $owner->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => InquiryReceived::class,
            'data' => $notification->toDatabase($owner),
            'read_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->command?->info('Seeded a vendor notification from a real inquiry record.');
    }

    private function seedAdminNotifications(): void
    {
        $admin = User::query()->where('email', 'admin@weddingsphere.lk')->first();

        if (! $admin) {
            $this->command?->warn('NotificationSeeder skipped admin notifications: no seeded admin account found.');

            return;
        }

        if ($admin->notifications()->exists()) {
            $this->command?->info('NotificationSeeder skipped admin notifications: notifications already exist.');

            return;
        }

        $vendor = Vendor::query()
            ->where('verification_status', 'approved')
            ->orderByDesc('is_featured')
            ->orderBy('id')
            ->first();

        if (! $vendor) {
            $this->command?->warn('NotificationSeeder skipped admin notifications: no approved vendor found.');

            return;
        }

        $notification = SystemAlert::vendorActivated($vendor);
        $createdAt = now()->subHours(2);

        $admin->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => SystemAlert::class,
            'data' => $notification->toDatabase($admin),
            'read_at' => null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);

        $this->command?->info('Seeded an admin system alert from a live approved vendor.');
    }
}
