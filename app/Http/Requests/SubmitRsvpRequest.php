<?php

namespace App\Http\Requests;

use App\Models\Guest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SubmitRsvpRequest extends FormRequest
{
    /**
     * Guests authenticate with the token in the URL, not a login.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attending' => ['required', Rule::in(['yes', 'no'])],
            'guests' => ['required', 'array', 'min:1'],
            'guests.*.status' => ['required', Rule::in(['attending', 'declined'])],
            'guests.*.dietary_requirements' => ['sometimes', 'array'],
            'guests.*.dietary_requirements.*' => [Rule::in(array_keys(Guest::DIETARY_OPTIONS))],
            'guests.*.dietary_notes' => ['nullable', 'string', 'max:255'],
            'guests.*.accessibility_needs' => ['nullable', 'string', 'max:255'],
            'transport_preference' => ['nullable', Rule::in(array_keys(Guest::TRANSPORT_OPTIONS))],
            'wishes' => ['nullable', 'string', 'max:4000'],
        ];
    }
}
