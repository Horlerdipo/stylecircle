<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RemixLookRequest extends FormRequest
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
            'base_version' => ['required', 'integer', 'min:1'],
            'add' => ['sometimes', 'array', 'max:6'],
            'add.*' => ['string', 'distinct', 'exists:garments,id'],
            'remove' => ['sometimes', 'array', 'max:6'],
            'remove.*' => ['string', 'distinct', 'exists:garments,id'],
            'swap' => ['sometimes', 'array', 'max:6'],
            'swap.*.out' => ['required', 'string', 'exists:garments,id'],
            'swap.*.in' => ['required', 'string', 'exists:garments,id'],
            'note' => ['nullable', 'string', 'max:160'],
        ];
    }
}
