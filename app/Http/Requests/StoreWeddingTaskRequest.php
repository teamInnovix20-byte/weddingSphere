<?php

namespace App\Http\Requests;

use App\Models\WeddingTask;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWeddingTaskRequest extends FormRequest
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
            'wedding_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:80'],
            'priority' => ['nullable', 'string', Rule::in(WeddingTask::PRIORITIES)],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
