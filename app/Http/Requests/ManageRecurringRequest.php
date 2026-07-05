<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared validation for managing a recurring donation, used by both the tenant
 * admin and the donor self-service portal.
 */
class ManageRecurringRequest extends FormRequest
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
            'action' => ['required', Rule::in(['pause', 'resume', 'cancel', 'set_amount'])],
            'amount' => ['nullable', 'required_if:action,set_amount', 'numeric', 'min:1', 'max:1000000'],
        ];
    }
}
