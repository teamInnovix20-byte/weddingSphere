<?php

namespace Database\Factories;

use App\Models\Guest;
use App\Models\GuestParty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    protected $model = Guest::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // The party is created first so wedding_id can inherit its wedding.
            'guest_party_id' => GuestParty::factory(),
            'wedding_id' => fn (array $attributes) => GuestParty::find($attributes['guest_party_id'])?->wedding_id,
            'guest_table_id' => null,
            'name' => fake()->name(),
            'role' => 'primary',
            'age_group' => fake()->randomElement(['adult', 'adult', 'adult', 'child']),
            'is_primary_contact' => false,
            'is_plus_one' => false,
            'rsvp_status' => fake()->randomElement(['pending', 'attending', 'attending', 'declined']),
            'responded_at' => null,
            'dietary_requirements' => null,
            'dietary_notes' => null,
            'accessibility_needs' => null,
            'transport_preference' => null,
            'wishes' => null,
            'sort_order' => 0,
        ];
    }
}
