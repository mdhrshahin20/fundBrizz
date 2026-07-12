<?php

namespace App\Http\Requests;

use App\Models\Volunteer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an admin editing a volunteer (details + status).
 */
class UpdateVolunteerRequest extends FormRequest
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
            'status' => ['required', Rule::in([
                Volunteer::STATUS_PENDING,
                Volunteer::STATUS_ACTIVE,
                Volunteer::STATUS_INACTIVE,
            ])],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
