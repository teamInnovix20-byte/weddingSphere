<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorApplication;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VendorApplication>
 */
class VendorApplicationFactory extends Factory
{
    protected $model = VendorApplication::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_id' => null,
            'user_id' => null,
            'record_origin' => 'application_demo',
            'demo_key' => 'demo-'.Str::lower((string) Str::uuid()),
            'status' => 'pending',
            'business_name' => fake()->company(),
            'owner_name' => fake()->name(),
            'headline' => fake()->sentence(5),
            'vendor_type' => 'portfolio',
            'category' => 'photography',
            'category_label' => 'Photography',
            'location' => 'colombo',
            'location_label' => 'Colombo',
            'contact_email' => fake()->safeEmail(),
            'contact_phone' => '+94 77 '.fake()->numerify('### ####'),
            'description' => fake()->paragraph(),
            'starting_price' => fake()->numberBetween(50000, 500000),
            'price_note' => 'Starting package rate',
            'highlights' => [],
            'specialties' => [],
            'service_specs' => null,
            'delivery_setup' => null,
        ];
    }

    /**
     * Attach the application to a real vendor profile.
     */
    public function forVendor(Vendor $vendor): static
    {
        return $this->state(fn (): array => [
            'vendor_id' => $vendor->id,
            'user_id' => $vendor->user_id,
            'record_origin' => 'live',
            'demo_key' => null,
        ]);
    }
}
