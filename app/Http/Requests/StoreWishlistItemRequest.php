<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWishlistItemRequest extends FormRequest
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
        $vendorId = $this->input('vendor_id');

        return [
            'vendor_id' => ['required', 'integer', 'exists:vendors,id'],
            'vendor_package_id' => [
                'nullable',
                'integer',
                Rule::exists('vendor_packages', 'id')->where(function ($query) use ($vendorId): void {
                    if (is_numeric($vendorId)) {
                        $query->where('vendor_id', (int) $vendorId);
                    }
                }),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vendor_id.required' => 'Choose a vendor to save to your wishlist.',
            'vendor_id.exists' => 'That vendor could not be found.',
            'vendor_package_id.exists' => 'The selected package does not belong to that vendor.',
            'notes.max' => 'Private notes must be 500 characters or fewer.',
        ];
    }
}
