<?php

namespace App\Http\Requests;

use App\Models\TenantWebhookEndpoint;
use App\Support\RolesAndPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating or updating a tenant webhook endpoint.
 */
class SaveWebhookEndpointRequest extends FormRequest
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
            'url' => ['required', 'url', 'max:2048'],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => [Rule::in(TenantWebhookEndpoint::EVENTS)],
            'format' => ['required', Rule::in([
                TenantWebhookEndpoint::FORMAT_JSON,
                TenantWebhookEndpoint::FORMAT_SLACK,
            ])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
