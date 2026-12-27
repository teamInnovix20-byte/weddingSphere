<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetCategory extends Model
{
    /**
     * Allowed Tailwind progress bar colors for budget categories.
     *
     * @var list<string>
     */
    public const COLOR_OPTIONS = [
        'bg-wine',
        'bg-[#8a5a1d]',
        'bg-[#8a3a55]',
        'bg-[#e8c27a]',
        'bg-[#2f7544]',
    ];

    /**
     * Allowed icon names matching <x-ws.icon>.
     *
     * @var list<string>
     */
    public const ICON_OPTIONS = [
        'building',
        'camera',
        'sparkles',
        'flower',
        'music',
        'utensils',
        'tag',
        'wallet',
        'car',
        'gift',
    ];

    /**
     * Standard Sri Lankan wedding budget categories users can optionally start from.
     *
     * @var list<array{name: string, slug: string, icon: string, color: string, share: float}>
     */
    public const DEFAULT_TEMPLATES = [
        ['name' => 'Venue, Ballroom & Catering', 'slug' => 'venue-catering', 'icon' => 'building', 'color' => 'bg-wine', 'share' => 0.45],
        ['name' => 'Photography & Videography', 'slug' => 'photography-videography', 'icon' => 'camera', 'color' => 'bg-[#8a5a1d]', 'share' => 0.18],
        ['name' => 'Attire, Bridal & Groom Styling', 'slug' => 'attire-bridal-styling', 'icon' => 'sparkles', 'color' => 'bg-[#8a3a55]', 'share' => 0.15],
        ['name' => 'Floral Decor & Poruwa', 'slug' => 'floral-decor-poruwa', 'icon' => 'flower', 'color' => 'bg-[#e8c27a]', 'share' => 0.14],
        ['name' => 'Music, Entertainment & Rituals', 'slug' => 'music-entertainment-rituals', 'icon' => 'music', 'color' => 'bg-[#2f7544]', 'share' => 0.08],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'name',
        'slug',
        'icon',
        'color',
        'allocated_amount',
        'vendor_note',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allocated_amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(BudgetExpense::class);
    }
}
