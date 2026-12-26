<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\WeddingMember;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $user = $this->user();
        $emailChanged = is_string($this->input('email'))
            && Str::lower(trim($this->input('email'))) !== Str::lower((string) $user?->email);
        $isCouple = $user?->role === 'couple';

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user?->getKey()),
            ],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => [
                $emailChanged ? 'required' : 'nullable',
                'string',
                function (string $attribute, mixed $value, Closure $fail) use ($emailChanged, $user): void {
                    if (! $emailChanged || $value === null || $value === '') {
                        return;
                    }

                    if (! $user || ! Hash::check((string) $value, $user->password)) {
                        $fail('The current password is incorrect.');
                    }
                },
            ],
            'bride_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:120'],
            'groom_name' => [$isCouple ? 'required' : 'nullable', 'string', 'max:120'],
            'wedding_date' => ['nullable', 'date'],
            'venue_name' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:120'],
            'theme' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'members' => ['nullable', 'array'],
        ];

        if ($isCouple) {
            $rules += [
                'members.*.preferred_name' => ['nullable', 'string', 'max:120'],
                'members.*.email' => ['nullable', 'string', 'email', 'max:255'],
                'members.*.phone' => ['nullable', 'string', 'max:30'],
                'members.*.nic_number' => ['nullable', 'string', 'max:30'],
                'members.*.province' => ['nullable', 'string', 'max:120'],
                'members.*.address' => ['nullable', 'string', 'max:500'],
                'members.*.dress_preferences' => ['nullable', 'string', 'max:500'],
                'members.*.dietary_preferences' => ['nullable', 'string', 'max:500'],
                'members.*.payment_authority' => [
                    'nullable',
                    Rule::in(array_keys(WeddingMember::PAYMENT_AUTHORITIES)),
                ],
            ];
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'current_password.required' => 'Enter your current password to change your email address.',
            'bride_name.required' => 'Please enter the bride\'s name.',
            'groom_name.required' => 'Please enter the groom\'s name.',
            'members.*.email.email' => 'Enter a valid email address for each member.',
            'members.*.payment_authority.in' => 'Choose a valid payment approval role.',
        ];
    }
}
