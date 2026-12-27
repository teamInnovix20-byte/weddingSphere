<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saved vendor / venue entry in a user's personal Wishlist (saved_vendors table).
 */
class SavedVendor extends Model
{
    protected $table = 'saved_vendors';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'vendor_id',
        'vendor_package_id',
        'notes',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(VendorPackage::class, 'vendor_package_id');
    }
}
