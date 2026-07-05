<?php

namespace App\Http\Requests;

use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePayPalCredentialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(RolesAndPermissions::BILLING_MANAGE) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'paypal_client_id' => ['required', 'string', 'max:255'],
            'paypal_secret' => ['required', 'string', 'max:255'],
            'paypal_environment' => ['required', Rule::in(['sandbox', 'live'])],
        ];
    }
}
