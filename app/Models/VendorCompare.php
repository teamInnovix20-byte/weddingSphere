<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One signed-in user vendor comparison (list of vendor IDs compared together).
 */
class VendorCompare extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'vendor_ids',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'vendor_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
