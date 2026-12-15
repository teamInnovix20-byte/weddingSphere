<?php

namespace App\Http\Requests;

use App\Models\Guest;
use App\Models\GuestTable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGuestTableRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $table = $this->route('table');

        return $table
            ? ($this->user()?->can('update', $table) ?? false)
            : ($this->user()?->can('create', GuestTable::class) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var GuestTable|null $table */
        $table = $this->route('table');
        $weddingId = $table?->wedding_id
            ?? $this->user()?->weddings()->latest('wedding_date')->value('id');

        return [
            'number' => [
                'required',
                'integer',
                'min:1',
                'max:999',
                Rule::unique('guest_tables', 'number')
                    ->where('wedding_id', $weddingId)
                    ->ignore($table?->id),
            ],
            'name' => ['required', 'string', 'max:80'],
            'capacity' => ['required', 'integer', 'min:1', 'max:60'],
            'zone' => ['nullable', 'string', 'max:80'],
            'sightline_note' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ];
    }
}
