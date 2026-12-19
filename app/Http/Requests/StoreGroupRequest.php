<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGroupRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'garment_ids' => ['required', 'array', 'min:1', 'max:6'],
            'garment_ids.*' => ['string', 'distinct', 'exists:garments,id'],
            'confidence_before' => ['nullable', 'integer', 'between:1,5'],
        ];
    }
}
