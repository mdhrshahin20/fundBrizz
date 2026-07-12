<?php

namespace App\Http\Requests\Api;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates recording a donation via the REST API. Amounts are in minor units
 * (cents). Either an existing donor_id or a donor {name,email} may be supplied.
 */
class StoreDonationRequest extends FormRequest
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
            'campaign_id' => ['required', 'integer', Rule::exists('campaigns', 'id')],
            'amount' => ['required', 'integer', 'min:100'], // cents
            'currency' => ['nullable', 'string', 'size:3'],
            'frequency' => ['nullable', Rule::in(Donation::FREQUENCIES)],
            'donor_id' => ['nullable', 'integer', Rule::exists('donors', 'id')],
            'donor' => ['nullable', 'array'],
            'donor.name' => ['required_with:donor', 'string', 'max:190'],
            'donor.email' => ['nullable', 'email', 'max:190'],
            'is_anonymous' => ['nullable', 'boolean'],
        ];
    }
}
