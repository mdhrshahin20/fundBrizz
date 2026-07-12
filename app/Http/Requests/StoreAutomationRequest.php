<?php

namespace App\Http\Requests;

use App\Support\Automations\AutomationRecipes;
use App\Support\RolesAndPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates adding an automation from a pre-built recipe.
 */
class StoreAutomationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(RolesAndPermissions::DONORS_CREATE) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipe' => ['required', 'string', Rule::in(array_keys(AutomationRecipes::all()))],
        ];
    }
}
