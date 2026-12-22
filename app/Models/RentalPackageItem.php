<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalPackageItem extends Model
{
    use HasFactory;

    protected $table = 'rental_package_items';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'rental_package_id',
        'rental_equipment_id',
        'quantity',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(RentalPackage::class, 'rental_package_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(RentalEquipment::class, 'rental_equipment_id');
    }
}
