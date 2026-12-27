<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetExpense extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_ESCROW = 'escrow';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_ESCROW,
    ];

    /**
     * UI badge metadata indexed by status.
     *
     * @var array<string, array{tone: string, label: string, icon: string}>
     */
    public const STATUS_META = [
        self::STATUS_PAID => ['tone' => 'green', 'label' => 'Paid Cleared', 'icon' => 'circle-check'],
        self::STATUS_ESCROW => ['tone' => 'gold', 'label' => 'Escrow Held', 'icon' => 'shield'],
        self::STATUS_PENDING => ['tone' => 'gold', 'label' => 'Pending Due', 'icon' => 'clock'],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'wedding_id',
        'budget_category_id',
        'vendor_id',
        'description',
        'reference',
        'vendor_name',
        'amount',
        'status',
        'due_date',
        'paid_at',
        'receipt_path',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'due_date' => 'date',
            'paid_at' => 'date',
        ];
    }

    public function wedding(): BelongsTo
    {
        return $this->belongsTo(Wedding::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BudgetCategory::class, 'budget_category_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->due_date !== null
            && $this->due_date->isBefore(today());
    }

    public function isDueSoon(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->due_date !== null
            && $this->due_date->betweenIncluded(today(), today()->addDays(7));
    }
}
