<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * The 26 seeded legacy directory demo vendor slugs.
     *
     * @var list<string>
     */
    private const LEGACY_DIRECTORY_SLUGS = [
        'lotus-pavilion-grand-ballroom',
        'silver-frame-studios',
        'spice-route-catering',
        'blush-bloom-floral-design',
        'galle-fort-heritage-courtyard',
        'glow-bridal-studio',
        'poruwa-stories-photography',
        'kandyan-heirloom-jewellers',
        'saree-couture-by-ishara',
        'hill-country-tea-estate-gardens',
        'kandyan-feast-caterers',
        'the-sugar-lotus-cakery',
        'negombo-lagoon-beach-resort',
        'raga-wedding-band',
        'coastal-light-films',
        'jaffna-hearth-kitchen',
        'poruwa-dreams-decor',
        'nilus-bridal-artistry',
        'vintage-wheels-wedding-cars',
        'inkwell-lotus-stationery',
        'ceylon-table-banquets',
        'baila-beats-dj-collective',
        'pixel-petal',
        'sacred-grove-garden-venue',
        'sunset-mandap-studio',
        'trinco-bay-photography',
    ];

    /**
     * Preserve the 26 seeded legacy directory demo vendors when public
     * visibility starts requiring activation_status = active.
     *
     * Only these exact slugs are touched, so previously approved real vendors
     * without a linked application record are never activated here. No
     * activation timestamps, actors, events or audit records are fabricated.
     */
    public function up(): void
    {
        DB::table('vendors')
            ->whereIn('slug', self::LEGACY_DIRECTORY_SLUGS)
            ->where('verification_status', 'approved')
            ->where('activation_status', 'not_ready')
            ->whereNull('activated_at')
            ->update(['activation_status' => 'active']);
    }

    /**
     * Data compatibility backfill only; intentionally not reversed so real
     * activated vendors are never hidden by a rollback.
     */
    public function down(): void
    {
        //
    }
};
