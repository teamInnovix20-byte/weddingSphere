<?php

namespace Database\Factories;

use App\Models\VendorApplication;
use App\Models\VendorApplicationDocument;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorApplicationDocument>
 */
class VendorApplicationDocumentFactory extends Factory
{
    protected $model = VendorApplicationDocument::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vendor_application_id' => VendorApplication::factory(),
            'document_type' => 'verification_document',
            'version' => 1,
            'supersedes_id' => null,
            'disk' => 'local',
            'path' => 'vendor-docs/'.fake()->uuid().'.pdf',
            'original_name' => 'business-registration.pdf',
            'mime' => 'application/pdf',
            'size' => fake()->numberBetween(10000, 500000),
            'uploaded_by' => null,
            'review_status' => 'submitted',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'review_note' => null,
        ];
    }
}
