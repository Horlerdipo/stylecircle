<?php

namespace App\Http\Requests;

use App\Enums\OutcomeDecision;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CloseGroupRequest extends FormRequest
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
            'decision' => ['required', Rule::enum(OutcomeDecision::class)],
            'garment_id' => ['nullable', 'string', 'exists:garments,id'],
            'confidence_after' => ['nullable', 'integer', 'between:1,5'],
        ];
    }
}
