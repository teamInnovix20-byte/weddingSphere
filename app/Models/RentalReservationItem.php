<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentalReservationItem extends Model
{
    use HasFactory;

    public const PREPARATION_STATUSES = [
        'not_started' => 'Not started',
        'preparing' => 'Preparing',
        'qa_completed' => 'Quality check completed',
        'ready_for_dispatch' => 'Ready for dispatch',
        'dispatched' => 'Dispatched',
    ];

    public const INSPECTION_STATUSES = [
        'pending' => 'Pending inspection',
        'passed' => 'QA passed',
        'issue_flagged' => 'Issue flagged',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'rental_reservation_id',
        'rental_equipment_id',
        'quantity',
        'unit_rate',
        'line_total',
        'preparation_status',
        'checklist',
        'inspection_status',
        'dispatch_notes',
        'completed_at',
        'dispatched_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_rate' => 'decimal:2',
            'line_total' => 'decimal:2',
            'checklist' => 'array',
            'completed_at' => 'datetime',
            'dispatched_at' => 'datetime',
        ];
    }

    /**
     * Default operational checklist steps when creating a new reservation allocation.
     *
     * @return list<array{key: string, label: string, done: bool}>
     */
    public static function defaultChecklist(): array
    {
        return [
            ['key' => 'stock_verified', 'label' => 'Physical unit count & serial check', 'done' => false],
            ['key' => 'power_tested', 'label' => 'Functional power & safety test', 'done' => false],
            ['key' => 'cables_packed', 'label' => 'Cables, rigging hardware & accessories packed', 'done' => false],
            ['key' => 'cases_sealed', 'label' => 'Flight cases labelled & load-bay staged', 'done' => false],
        ];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(RentalReservation::class, 'rental_reservation_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(RentalEquipment::class, 'rental_equipment_id');
    }

    /**
     * Compute real checklist completion metrics strictly from stored checklist data.
     *
     * @return array{completed: int, total: int, percent: int}
     */
    public function checklistProgress(): array
    {
        $steps = is_array($this->checklist) ? $this->checklist : [];
        $total = count($steps);

        if ($total === 0) {
            return ['completed' => 0, 'total' => 0, 'percent' => 0];
        }

        $completed = collect($steps)->filter(fn ($step) => (bool) ($step['done'] ?? false))->count();

        return [
            'completed' => $completed,
            'total' => $total,
            'percent' => (int) round(($completed / $total) * 100),
        ];
    }

    public function preparationStatusLabel(): string
    {
        return self::PREPARATION_STATUSES[$this->preparation_status] ?? 'Not started';
    }

    public function inspectionStatusLabel(): string
    {
        return self::INSPECTION_STATUSES[$this->inspection_status] ?? 'Pending inspection';
    }

    public function needsPreparation(): bool
    {
        return ! in_array($this->preparation_status, ['ready_for_dispatch', 'dispatched'], true);
    }
}
