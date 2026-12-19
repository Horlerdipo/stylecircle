<?php

namespace App\Http\Requests;

use App\Enums\GroupJoinMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGroupRequest extends FormRequest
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
            'title' => ['sometimes', 'string', 'max:120'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
            'join_mode' => ['sometimes', Rule::enum(GroupJoinMode::class)],
            'expires_at' => ['sometimes', 'date', 'after:now'],
        ];
    }
}
