<?php

namespace App\Http\Requests;

use App\Support\Channels\ChannelManager;
use App\Support\RolesAndPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates editing an automation: rename, enable/disable, and tune its steps
 * (the linear "automation builder").
 */
class UpdateAutomationRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:120'],
            'enabled' => ['required', 'boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:10'],
            'steps.*.delay_hours' => ['required', 'integer', 'min:0', 'max:8760'],
            'steps.*.channel' => ['required', Rule::in([ChannelManager::EMAIL])],
            'steps.*.subject' => ['required', 'string', 'max:200'],
            'steps.*.body' => ['required', 'string', 'max:20000'],
        ];
    }
}
