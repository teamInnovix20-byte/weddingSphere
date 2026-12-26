<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Models\UserSecuritySetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSessionPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'idle_timeout_minutes' => [
                'required',
                'integer',
                Rule::in(array_keys(UserSecuritySetting::IDLE_TIMEOUT_OPTIONS)),
            ],
            'require_password_for_payments' => ['nullable', 'boolean'],
            'login_alerts_email' => ['nullable', 'boolean'],
            'login_alerts_whatsapp' => ['nullable', 'boolean'],
            'login_alerts_failed' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'idle_timeout_minutes.in' => 'Choose one of the available inactivity timeouts.',
        ];
    }
}
