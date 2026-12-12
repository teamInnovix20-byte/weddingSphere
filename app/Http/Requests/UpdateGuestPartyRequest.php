<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Models\GuestParty;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGuestPartyRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('party')) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var GuestParty $party */
        $party = $this->route('party');

        return [
            'display_name' => ['required', 'string', 'max:140'],
            'side' => ['required', Rule::in(array_keys(GuestParty::SIDES))],
            'is_vip' => ['sometimes', 'boolean'],
            'ceremonies' => ['required', Rule::in(array_keys(GuestParty::CEREMONIES))],
            'primary_email' => ['nullable', 'email', 'max:255'],
            'primary_phone' => ['nullable', 'string', 'max:30'],
            'mailing_address' => ['nullable', 'string', 'max:255'],
            'plus_one_allowed' => ['sometimes', 'boolean'],
            'invitation_channel' => ['sometimes', Rule::in(['email', 'whatsapp'])],
            'rsvp_deadline' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],

            'guests' => ['required', 'array', 'min:1', 'max:40'],
            'guests.*.id' => [
                'sometimes',
                'integer',
                Rule::exists('guests', 'id')->where('guest_party_id', $party->id),
            ],
            'guests.*.name' => ['required', 'string', 'max:140'],
            'guests.*.role' => ['sometimes', Rule::in(array_keys(Guest::ROLES))],
            'guests.*.age_group' => ['sometimes', Rule::in(array_keys(Guest::AGE_GROUPS))],
            'guests.*.is_primary_contact' => ['sometimes', 'boolean'],
            'guests.*.is_plus_one' => ['sometimes', 'boolean'],
            'guests.*.rsvp_status' => ['sometimes', Rule::in(array_keys(Guest::RSVP_STATUSES))],
            'guests.*.dietary_requirements' => ['sometimes', 'array'],
            'guests.*.dietary_requirements.*' => [Rule::in(array_keys(Guest::DIETARY_OPTIONS))],
            'guests.*.dietary_notes' => ['nullable', 'string', 'max:255'],
            'guests.*.accessibility_needs' => ['nullable', 'string', 'max:255'],
            'guests.*.transport_preference' => ['nullable', Rule::in(array_keys(Guest::TRANSPORT_OPTIONS))],
            'guests.*.wishes' => ['nullable', 'string', 'max:2000'],
            'guests.*.guest_table_id' => [
                'nullable',
                'integer',
                Rule::exists('guest_tables', 'id')->where('wedding_id', $party->wedding_id),
            ],
        ];
    }

    /**
     * Normalise checkbox-ish values before validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_vip' => $this->boolean('is_vip'),
            'plus_one_allowed' => $this->boolean('plus_one_allowed'),
        ]);
    }
}
