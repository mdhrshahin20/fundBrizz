<?php

namespace App\Http\Requests;

use App\Support\RolesAndPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWhiteLabelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(RolesAndPermissions::SETTINGS_MANAGE) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hide_platform_credit' => ['boolean'],
            'support_email' => ['nullable', 'email', 'max:255'],
            'footer_note' => ['nullable', 'string', 'max:300'],
        ];
    }
}
