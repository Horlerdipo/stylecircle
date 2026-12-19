<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCommentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'body' => ['required', 'string', 'max:500'],
            'garment_id' => ['nullable', 'string', 'exists:garments,id'],
            'parent_id' => ['nullable', 'string', 'exists:comments,id'],
        ];
    }
}
