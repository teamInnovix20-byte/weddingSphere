<?php

namespace App\Http\Requests;

use App\Models\BudgetCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBudgetAllocationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $weddingId = $this->user()?->weddings()->latest('wedding_date')->value('id');

        return [
            'total_budget' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'categories' => ['nullable', 'array', 'max:20'],
            'categories.*.id' => [
                'nullable',
                'integer',
                Rule::exists('budget_categories', 'id')->where(
                    fn ($query) => $query->where('wedding_id', $weddingId ?? 0)
                ),
            ],
            'categories.*.name' => ['required', 'string', 'max:120'],
            'categories.*.allocated_amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'categories.*.icon' => ['nullable', 'string', Rule::in(BudgetCategory::ICON_OPTIONS)],
            'categories.*.color' => ['nullable', 'string', Rule::in(BudgetCategory::COLOR_OPTIONS)],
            'categories.*.vendor_note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
