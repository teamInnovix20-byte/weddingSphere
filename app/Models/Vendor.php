<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vendor extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'business_name',
        'slug',
        'category',
        'location',
        'island_wide',
        'description',
        'starting_price',
        'price_note',
        'highlights',
        'business_registration_no',
        'contact_phone',
        'contact_email',
        'website_url',
        'cover_image_path',
        'rating',
        'reviews_count',
        'verification_status',
        'is_featured',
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
            'rating' => 'decimal:2',
            'reviews_count' => 'integer',
            'is_featured' => 'boolean',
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
