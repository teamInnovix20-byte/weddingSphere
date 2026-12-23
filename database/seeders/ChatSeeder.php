<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class ChatSeeder extends Seeder
{
    /**
     * Seed idempotent demo conversations between the demo couple and two
     * approved storefronts so both portals show a populated chat dock.
     */
    public function run(): void
    {
        $couple = User::query()
            ->where('email', 'couple@weddingsphere.lk')
            ->where('role', 'couple')
            ->first();

        if ($couple === null) {
            $this->command?->warn('ChatSeeder skipped: demo couple account not found.');

            return;
        }

        $vendors = Vendor::query()
            ->where('verification_status', 'approved')
            ->orderBy('id')
            ->take(2)
            ->get();

        if ($vendors->isEmpty()) {
            $this->command?->warn('ChatSeeder skipped: no approved vendors found.');

            return;
        }

        foreach ($vendors as $index => $vendor) {
            $vendorOwner = $vendor->user;

            if ($vendorOwner === null) {
                continue;
            }

            $conversation = Conversation::query()->firstOrCreate([
                'couple_id' => $couple->id,
                'vendor_id' => $vendor->id,
            ]);

            if ($conversation->messages()->exists()) {
                continue;
            }

            $this->seedThread($conversation, $couple, $vendorOwner, $index === 0);
        }
    }

    private function seedThread(Conversation $conversation, User $couple, User $vendorOwner, bool $vendorSpeaksLast): void
    {
        $base = now()->subHours($vendorSpeaksLast ? 4 : 7);

        $script = $vendorSpeaksLast
            ? [
                [$couple, 'Hello! We are planning our Poruwa ceremony and would love to hear about your availability and packages.', 0],
                [$vendorOwner, 'Warm congratulations! We would be delighted to help. Could you share your wedding date and venue?', 35],
                [$vendorOwner, 'We have room for a morning Poruwa and can send a full quote once we confirm the timings.', 50],
            ]
            : [
                [$vendorOwner, 'Thank you for your inquiry about our Signature package. We would love to learn more about your reception plans.', 0],
                [$couple, 'Thank you! We are expecting around 250 guests and would like a package that covers both the Poruwa and the reception.', 25],
            ];

        $messages = [];
        foreach ($script as [$sender, $body, $offsetMinutes]) {
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            $timestamp = $base->copy()->addMinutes($offsetMinutes);
            $message->forceFill([
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->save();

            $messages[] = $message->fresh();
        }

        $latest = end($messages);
        $first = $messages[0];

        if ($vendorSpeaksLast) {
            // Vendor has read the thread; the couple has two new replies waiting.
            $conversation->forceFill([
                'couple_last_read_message_id' => $first->id,
                'vendor_last_read_message_id' => $latest->id,
                'last_message_at' => $latest->created_at,
            ])->save();
        } else {
            // Couple has read the thread; the vendor has one new reply waiting.
            $conversation->forceFill([
                'couple_last_read_message_id' => $latest->id,
                'vendor_last_read_message_id' => $first->id,
                'last_message_at' => $latest->created_at,
            ])->save();
        }
    }
}
