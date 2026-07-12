<?php

namespace App\Http\Requests;

use App\Models\Volunteer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a public volunteer signup. Public — no auth.
 */
class StoreVolunteerSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:190'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'skills' => ['nullable', 'array'],
            'skills.*' => ['string', 'max:60'],
            'availability' => ['nullable', 'array'],
            'availability.*' => [Rule::in(Volunteer::AVAILABILITY)],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
