<?php

namespace App\Http\Requests;

use App\Enums\GarmentCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreGarmentRequest extends FormRequest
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
            'image' => ['required_without:product_url', 'nullable', 'file', 'mimes:jpeg,jpg,png', 'max:4096'],
            'product_url' => ['required_without:image', 'nullable', 'url:https', 'max:2048'],
            'title' => ['required', 'string', 'max:120'],
            'category' => ['required', Rule::enum(GarmentCategory::class)],
            'merchant' => ['nullable', 'string', 'max:120'],
            'price_minor' => ['nullable', 'integer', 'min:0'],
            'currency' => ['nullable', 'string', 'size:3'],
        ];
    }
}
