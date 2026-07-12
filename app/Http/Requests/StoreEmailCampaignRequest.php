<?php

namespace App\Http\Requests;

use App\Support\RolesAndPermissions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates composing a marketing broadcast. `action` decides what happens on
 * save: keep it a draft, send immediately, or schedule for later.
 */
class StoreEmailCampaignRequest extends FormRequest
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
            'subject' => ['required', 'string', 'max:200'],
            'body' => ['required', 'string', 'max:20000'],
            'segment_id' => ['nullable', 'integer', Rule::exists('donor_segments', 'id')],
            'action' => ['required', Rule::in(['draft', 'send', 'schedule'])],
            'scheduled_at' => ['nullable', 'required_if:action,schedule', 'date', 'after:now'],
        ];
    }
}
