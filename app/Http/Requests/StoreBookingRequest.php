<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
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
        $vendorId = (int) $this->input('vendor_id');

        return [
            'vendor_id' => [
                'required',
                'integer',
                Rule::exists('vendors', 'id')->where(
                    fn ($query) => $query->where('verification_status', 'approved')
                ),
            ],
            'vendor_package_id' => [
                'nullable',
                'integer',
                Rule::exists('vendor_packages', 'id')->where(
                    fn ($query) => $query->where('vendor_id', $vendorId)->where('is_active', true)
                ),
            ],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'event_name' => ['required', 'string', 'max:160'],
            'event_time' => ['nullable', 'string', 'max:64'],
            'venue_name' => ['required', 'string', 'max:180'],
            'guest_count' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'customer_name' => ['required', 'string', 'max:160'],
            'customer_email' => ['required', 'email', 'max:190'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1500'],
            'addons' => ['nullable', 'array'],
            'addons.*' => ['string', Rule::in(array_keys(Booking::ADDONS))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'vendor_id.exists' => 'Please choose an approved vendor from the directory.',
            'vendor_package_id.exists' => 'The selected package is not available for this vendor.',
            'event_date.after_or_equal' => 'Event date must be today or a future date.',
        ];
    }

    public function resolvedVendor(): Vendor
    {
        return Vendor::query()->approved()->findOrFail((int) $this->validated('vendor_id'));
    }
}
