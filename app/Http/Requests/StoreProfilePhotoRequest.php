<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfilePhotoRequest extends FormRequest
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
            'photo' => ['required', 'file', 'mimes:jpeg,jpg,png', 'max:4096'],
            'adult_confirmed' => ['required', 'accepted'],
            'consent' => ['required', 'accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'adult_confirmed.accepted' => 'Clothsy only accepts photos of adults. Confirm you are an adult.',
            'consent.accepted' => 'Consent is required to generate an AI try-on.',
            'photo.max' => 'Photos must be 4 MB or smaller.',
        ];
    }
}
