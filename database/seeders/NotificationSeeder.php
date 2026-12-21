<?php

namespace Database\Seeders;

use App\Models\GuestParty;
use App\Models\Wedding;
use App\Notifications\RsvpReceived;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    /**
     * Build demo notifications from the seeded households that already have
     * RSVP answers, with a mix of read and unread states.
     */
    public function run(): void
    {
        $wedding = Wedding::query()
            ->whereHas('user', fn ($query) => $query->where('email', 'couple@weddingsphere.lk'))
            ->first()
            ?? Wedding::query()->whereHas('user')->first();

        $owner = $wedding?->user;

        if (! $owner) {
            $this->command?->warn('NotificationSeeder skipped: no wedding owner found.');

            return;
        }

        if ($owner->notifications()->exists()) {
            $this->command?->info('NotificationSeeder skipped: notifications already exist.');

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
            $this->command?->warn('NotificationSeeder skipped: no RSVP replies found.');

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

        $this->command?->info(sprintf('Seeded %d demo notifications from seeded RSVP replies.', $parties->count()));
    }
}
