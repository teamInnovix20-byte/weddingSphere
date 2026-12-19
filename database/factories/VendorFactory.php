<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    protected $model = Vendor::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $businessName = fake()->unique()->company();

        return [
            'user_id' => User::factory()->state(['role' => 'vendor']),
            'business_name' => $businessName,
            'slug' => Str::slug($businessName).'-'.Str::lower(Str::random(6)),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'location' => 'colombo',
            'island_wide' => false,
            'description' => fake()->sentence(14),
            'starting_price' => fake()->numberBetween(50000, 500000),
            'price_note' => 'Starting package rate',
            'highlights' => [],
            'specialties' => [],
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => '+94 77 '.fake()->numerify('### ####'),
            'rating' => 0,
            'reviews_count' => 0,
            'verification_status' => 'pending',
            'activation_status' => 'not_ready',
            'is_featured' => false,
        ];
    }
}
