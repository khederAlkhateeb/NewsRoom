<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttachmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && in_array($user->role, ['admin', 'writer']);
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'file' => 'required|file|max:10240', // 10MB Max
        ];
    }

    /**
     * Custom error messages.
     */
    public function messages(): array
    {
        return [
            'file.required' => 'The file field is required.',
            'file.file'     => 'The attachment must be a valid file.',
            'file.max'      => 'The file size must not exceed 10 megabytes.',
        ];
    }
}