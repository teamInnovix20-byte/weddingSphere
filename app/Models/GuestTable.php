<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GuestTable extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'number',
        'name',
        'capacity',
        'zone',
        'sightline_note',
        'sort_order',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Wedding this table belongs to.
     */
    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    /**
     * Guests currently seated at this table.
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * Number of guests seated (uses withCount when available).
     */
    public function seatedCount(): int
    {
        return (int) ($this->guests_count ?? $this->guests()->count());
    }

    /**
     * Remaining seats before the table is full.
     */
    public function remainingSeats(): int
    {
        return max(0, $this->capacity - $this->seatedCount());
    }

    /**
     * Human label used across the dashboard, e.g. "Table 01 - Presidential".
     */
    public function displayLabel(): string
    {
        return 'Table '.str_pad((string) $this->number, 2, '0', STR_PAD_LEFT).' - '.$this->name;
    }
}
