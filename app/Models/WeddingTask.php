<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WeddingTask extends Model
{
    public const PRIORITIES = ['high', 'medium', 'low'];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'title',
        'category',
        'priority',
        'due_date',
        'is_completed',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'is_completed' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function priorityBadge(): array
    {
        if ($this->is_completed) {
            return ['green', 'Done'];
        }

        return match ($this->priority) {
            'high' => ['red', 'High Priority'],
            'low' => ['gray', 'Low'],
            default => ['gold', 'Medium'],
        };
    }
}
