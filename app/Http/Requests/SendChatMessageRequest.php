<?php

namespace App\Http\Requests;

use App\Services\ChatService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Validator;

class SendChatMessageRequest extends FormRequest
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
            'body' => ['nullable', 'string', 'max:'.ChatService::MAX_BODY_LENGTH],
            'attachments' => ['nullable', 'array', 'max:'.ChatService::MAX_ATTACHMENTS],
            'attachments.*' => [
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'max:10240',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'body.max' => 'Messages can be at most 4,000 characters.',
            'attachments.max' => 'Attach at most 3 files per message.',
            'attachments.*.file' => 'Each attachment must be a valid file.',
            'attachments.*.mimes' => 'Attachments must be JPG, PNG, WebP or PDF files.',
            'attachments.*.mimetypes' => 'Attachments must be JPG, PNG, WebP or PDF files.',
            'attachments.*.max' => 'Each attachment can be at most 10 MB.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $body = trim((string) $this->input('body', ''));

            if ($body === '' && $this->attachmentFiles() === []) {
                $validator->errors()->add('body', 'Please write a message or attach a file.');
            }
        });
    }

    /**
     * @return list<UploadedFile>
     */
    public function attachmentFiles(): array
    {
        $files = $this->file('attachments', []);

        if (! is_array($files)) {
            $files = $files ? [$files] : [];
        }

        return array_values(array_filter($files, fn ($file) => $file !== null));
    }
}
