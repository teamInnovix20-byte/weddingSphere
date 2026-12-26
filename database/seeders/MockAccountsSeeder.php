<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\Vendor;
use App\Models\Wedding;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds an additional standalone mock couple and mock vendor account so the
 * two portals can be tested with independent logins. Unlike the 26 legacy
 * directory storefronts (all owned by vendor@weddingsphere.lk), this vendor
 * owns a dedicated storefront and only ever sees its own conversations.
 */
class MockAccountsSeeder extends Seeder
{
    public const COUPLE_EMAIL = 'couple2@weddingsphere.lk';

    public const VENDOR_EMAIL = 'vendor2@weddingsphere.lk';

    public const VENDOR_SLUG = 'aurelia-gardens';

    public function run(): void
    {
        $couple = User::updateOrCreate(
            ['email' => self::COUPLE_EMAIL],
            [
                'name' => 'Tharushi & Kavindu',
                'password' => Hash::make('password'),
                'role' => 'couple',
                'phone' => '+94 77 246 8102',
                'email_verified_at' => now(),
            ]
        );

        Wedding::firstOrCreate(
            [
                'user_id' => $couple->id,
                'title' => "Tharushi & Kavindu's Poruwa & Reception",
            ],
            [
                'bride_name' => 'Tharushi Perera',
                'groom_name' => 'Kavindu Silva',
                'wedding_date' => '2027-11-20',
                'nekath_time' => '10:15 AM',
                'ceremony_type' => 'poruwa',
                'venue_name' => 'Aurelia Gardens',
                'location' => 'colombo',
                'theme' => 'Golden Hour Garden Poruwa',
                'guest_count_target' => 180,
                'total_budget' => 4200000.00,
                'currency' => 'LKR',
                'status' => 'active',
                'notes' => 'Intimate garden Poruwa ceremony followed by an evening reception.',
            ]
        );

        $vendorOwner = User::updateOrCreate(
            ['email' => self::VENDOR_EMAIL],
            [
                'name' => 'Aurelia Gardens',
                'password' => Hash::make('password'),
                'role' => 'vendor',
                'phone' => '+94 71 555 0198',
                'email_verified_at' => now(),
            ]
        );

        $vendor = Vendor::updateOrCreate(
            ['slug' => self::VENDOR_SLUG],
            [
                'user_id' => $vendorOwner->id,
                'business_name' => 'Aurelia Gardens',
                'vendor_type' => 'portfolio',
                'category' => 'wedding-halls',
                'location' => 'colombo',
                'island_wide' => false,
                'description' => 'A secluded garden estate in Colombo with a timber Poruwa pavilion, fairy-lit lawn reception area, and private bridal suite for intimate ceremonies.',
                'starting_price' => 420000,
                'price_note' => 'Garden Poruwa ceremony & reception hire for 150 guests',
                'highlights' => ['Garden Poruwa pavilion', 'Seats up to 220 guests', 'Bridal suite & parking'],
                'specialties' => ['Garden Poruwa', 'Evening Receptions', 'Intimate Weddings'],
                'contact_email' => self::VENDOR_EMAIL,
                'contact_phone' => '+94 71 555 0198',
                'cover_image_path' => 'images/vendors/venue-heritage-courtyard.jpg',
                'rating' => 4.9,
                'reviews_count' => 0,
                'verification_status' => 'approved',
                'activation_status' => 'active',
                'activated_at' => now(),
                'is_featured' => true,
                'terms_accepted_at' => now(),
            ]
        );

        $this->seedConversation($couple, $vendorOwner, $vendor);
    }

    private function seedConversation(User $couple, User $vendorOwner, Vendor $vendor): void
    {
        $conversation = Conversation::query()->firstOrCreate([
            'couple_id' => $couple->id,
            'vendor_id' => $vendor->id,
        ]);

        if ($conversation->messages()->exists()) {
            return;
        }

        $base = now()->subHours(2);

        $script = [
            [$couple, 'Hello Aurelia Gardens! We are planning a garden Poruwa ceremony for 180 guests in November and would love to check availability.'],
            [$vendorOwner, 'Congratulations to you both! November is open for a garden Poruwa. Could you share which Saturday you have in mind?'],
            [$vendorOwner, 'We can tentatively hold Saturday 20 November 2027 for you. Would you like to schedule a garden walkthrough this week?'],
        ];

        $messages = [];

        foreach ($script as $index => [$sender, $body]) {
            /** @var Message $message */
            $message = $conversation->messages()->create([
                'sender_id' => $sender->id,
                'body' => $body,
            ]);

            $timestamp = $base->copy()->addMinutes($index * 26);
            $message->forceFill([
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ])->save();

            $messages[] = $message->fresh();
        }

        $first = $messages[0];
        $latest = end($messages);

        // Vendor has read the full thread; the couple has two unread replies.
        $conversation->forceFill([
            'couple_last_read_message_id' => $first->id,
            'vendor_last_read_message_id' => $latest->id,
            'last_message_at' => $latest->created_at,
        ])->save();
    }
}
