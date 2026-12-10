<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    use HasFactory;

    /**
     * Vendor classifications and their 22 primary categories.
     *
     * @var array<string, array{label: string, subtitle: string, categories: array<string, string>}>
     */
    public const CLASSIFICATIONS = [
        'portfolio' => [
            'label' => 'Portfolio-Based',
            'subtitle' => 'Photographers, Venues, Bridal, Florals & Cakes',
            'categories' => [
                'photography' => 'Photography',
                'videography' => 'Videography',
                'makeup-artists' => 'Makeup Artists',
                'bridal-dressing' => 'Bridal Dressing',
                'wedding-cakes' => 'Wedding Cakes',
                'decorations' => 'Decorations',
                'floral-decorations' => 'Floral Decorations',
                'wedding-halls' => 'Wedding Halls',
                'luxury-cars' => 'Luxury Cars',
                'poruwa-suppliers' => 'Poruwa Suppliers',
                'honeymoon-packages' => 'Honeymoon Packages',
            ],
        ],
        'service' => [
            'label' => 'Performance & Service',
            'subtitle' => 'DJs, Live Bands, Catering, Hosts & Security',
            'categories' => [
                'djs' => 'DJs',
                'music-bands' => 'Music Bands',
                'dance-groups' => 'Dance Groups',
                'event-hosts' => 'Event Hosts',
                'catering' => 'Catering',
                'security-services' => 'Security Services',
            ],
        ],
        'rental' => [
            'label' => 'Equipment & Rental',
            'subtitle' => 'Sound Systems, Lighting, Tents & Furniture',
            'categories' => [
                'sound-systems' => 'Sound Systems',
                'lighting' => 'Lighting',
                'tent-rental' => 'Tent Rental',
                'furniture-rental' => 'Furniture Rental',
                'generator-rental' => 'Generator Rental',
            ],
        ],
    ];

    /**
     * Return a flat map of all category slugs => labels.
     *
     * @return array<string, string>
     */
    public static function allCategoryLabels(): array
    {
        $labels = [];
        foreach (self::CLASSIFICATIONS as $group) {
            $labels += $group['categories'];
        }

        return $labels;
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'vendor_type',
        'category',
        'location',
        'island_wide',
        'description',
        'starting_price',
        'price_note',
        'highlights',
        'specialties',
        'service_specs',
        'delivery_setup',
        'business_registration_no',
        'verification_doc_path',
        'contact_phone',
        'contact_email',
        'website_url',
        'cover_image_path',
        'starter_samples',
        'rating',
        'reviews_count',
        'verification_status',
        'is_featured',
        'terms_accepted_at',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'island_wide' => 'boolean',
            'starting_price' => 'decimal:2',
            'highlights' => 'array',
            'specialties' => 'array',
            'delivery_setup' => 'array',
            'starter_samples' => 'array',
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'is_featured' => 'boolean',
            'terms_accepted_at' => 'datetime',
        ];
    }

    /**
     * User account that owns this vendor business profile.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
