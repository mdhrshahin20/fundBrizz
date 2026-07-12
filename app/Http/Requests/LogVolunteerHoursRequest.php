<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates logging a block of volunteer time (entered in hours).
 */
class LogVolunteerHoursRequest extends FormRequest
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
            'hours' => ['required', 'numeric', 'min:0.25', 'max:1000'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string', 'max:190'],
        ];
    }
}
