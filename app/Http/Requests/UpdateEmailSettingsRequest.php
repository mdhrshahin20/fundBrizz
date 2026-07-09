<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEmailSettingsRequest extends FormRequest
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
            'enabled' => ['boolean'],
            'from_name' => ['nullable', 'string', 'max:120'],
            'from_address' => ['nullable', 'email', 'max:190'],
            'reply_to' => ['nullable', 'email', 'max:190'],
        ];
    }
}
