<?php

namespace Database\Factories;

use App\Models\GuestTable;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestTable>
 */
class GuestTableFactory extends Factory
{
    protected $model = GuestTable::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'number' => fake()->unique()->numberBetween(1, 500),
            'name' => fake()->randomElement(['Presidential', 'Elders', 'Tea Planters', 'Artisans', 'Nuwara Eliya Club']),
            'capacity' => 10,
            'zone' => 'Grand Heritage Pavilion',
            'sightline_note' => 'Poruwa sightline',
            'sort_order' => 0,
        ];
    }
}
