<?php

namespace Database\Factories;

use App\Models\GuestParty;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<GuestParty>
 */
class GuestPartyFactory extends Factory
{
    protected $model = GuestParty::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'display_name' => fake()->lastName().' Household',
            'side' => fake()->randomElement(array_keys(GuestParty::SIDES)),
            'is_vip' => fake()->boolean(15),
            'ceremonies' => fake()->randomElement(['both', 'both', 'both', 'poruwa', 'gala']),
            'invitation_token' => Str::random(40),
            'primary_email' => fake()->safeEmail(),
            'primary_phone' => '+94 77 '.fake()->numerify('### ####'),
            'mailing_address' => fake()->address(),
            'plus_one_allowed' => fake()->boolean(30),
            'invitation_channel' => 'email',
            'dispatch_status' => fake()->randomElement(['sent', 'delivered', 'delivered', 'opened', 'opened', 'bounced']),
            'sent_at' => now()->subDays(fake()->numberBetween(1, 20)),
            'delivered_at' => now()->subDays(fake()->numberBetween(0, 18)),
            'opened_count' => fake()->numberBetween(0, 5),
            'last_opened_at' => now()->subDays(fake()->numberBetween(0, 10)),
            'rsvp_deadline' => now()->addWeeks(2)->toDateString(),
            'notes' => null,
        ];
    }
}
