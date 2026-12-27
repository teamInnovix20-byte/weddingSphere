<?php

namespace App\Http\Requests;

use App\Models\BookingPayment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepositPaymentRequest extends FormRequest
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
        return [
            'method' => ['required', 'string', Rule::in(array_keys(BookingPayment::METHODS))],
            'payer_name' => ['required', 'string', 'max:160'],
            'payer_email' => ['required', 'email', 'max:190'],
            'payer_phone' => ['required', 'string', 'max:40'],
            'payer_city' => ['nullable', 'string', 'max:120'],
            'payer_reference' => ['nullable', 'string', 'max:120'],
            'terms_accepted' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'terms_accepted.accepted' => 'Please confirm the deposit payment terms before submitting.',
            'method.in' => 'Please choose a valid payment method.',
        ];
    }
}
