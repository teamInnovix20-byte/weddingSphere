<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateBillingProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('invoice_email'))) {
            $this->merge(['invoice_email' => Str::lower(trim($this->input('invoice_email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'billing_name' => ['nullable', 'string', 'max:160'],
            'vat_number' => ['nullable', 'string', 'max:64'],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['nullable', 'string', 'max:120'],
            'invoice_email' => ['nullable', 'string', 'email', 'max:255'],
            'invoice_notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'invoice_email.email' => 'Enter a valid invoice email address.',
        ];
    }
}
