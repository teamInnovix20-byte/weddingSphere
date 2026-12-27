<?php

namespace Database\Seeders;

use App\Models\Vendor;
use App\Models\VendorCategory;
use Illuminate\Database\Seeder;

/**
 * Seeds the 22 canonical WeddingSphere vendor categories from Vendor::CLASSIFICATIONS
 * using exact preserved slugs, classifications, labels and existing icons.
 *
 * Strictly idempotent and non-destructive: missing canonical categories are
 * inserted, while existing managed records (Admin edits to name, description,
 * icon, active status or sort order) are never overwritten.
 */
class VendorCategorySeeder extends Seeder
{
    public function run(): void
    {
        $sortOrder = 10;

        foreach (Vendor::CLASSIFICATIONS as $classification => $group) {
            foreach ($group['categories'] as $slug => $label) {
                $existing = VendorCategory::query()->where('slug', $slug)->first();

                if ($existing !== null) {
                    $sortOrder += 10;

                    continue;
                }

                $icon = Vendor::DIRECTORY_CATEGORIES[$slug]['icon'] ?? 'shapes';

                VendorCategory::query()->create([
                    'name' => $label,
                    'slug' => $slug,
                    'classification' => $classification,
                    'description' => null,
                    'icon' => $icon,
                    'is_active' => true,
                    'sort_order' => $sortOrder,
                ]);

                $sortOrder += 10;
            }
        }

        VendorCategory::clearCache();
    }
}
