<?php

namespace App\Http\Requests;

use App\Models\BudgetExpense;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBudgetExpenseRequest extends FormRequest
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
            'description' => ['required', 'string', 'max:255'],
            'budget_category_id' => [
                'nullable',
                'integer',
                Rule::exists('budget_categories', 'id')->where(
                    fn ($query) => $query->where('wedding_id', $weddingId ?? 0)
                ),
            ],
            'vendor_id' => ['nullable', 'integer', 'exists:vendors,id'],
            'vendor_name' => ['nullable', 'string', 'max:160'],
            'reference' => ['nullable', 'string', 'max:120'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999.99'],
            'status' => ['required', 'string', Rule::in(BudgetExpense::STATUSES)],
            'due_date' => ['nullable', 'date'],
            'paid_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'budget_category_id.exists' => 'Selected category does not belong to your wedding budget.',
            'amount.min' => 'Amount must be greater than zero.',
            'receipt.mimes' => 'Receipt must be a PDF, JPG, PNG, or WebP file.',
            'receipt.max' => 'Receipt file must be 4 MB or smaller.',
        ];
    }
}
