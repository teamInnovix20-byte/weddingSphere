<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wedding>
 */
class WeddingFactory extends Factory
{
    protected $model = Wedding::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'The Wedding Celebration',
            'bride_name' => fake()->name('female'),
            'groom_name' => fake()->name('male'),
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'nekath_time' => '09:24 AM',
            'ceremony_type' => 'poruwa',
            'venue_name' => 'The Grand Heritage Pavilion',
            'location' => 'nuwara-eliya',
            'theme' => 'Royal Kandyan Heritage & Floral Gala',
            'guest_count_target' => 280,
            'total_budget' => 5750000,
            'currency' => 'LKR',
            'status' => 'active',
            'notes' => null,
        ];
    }
}
