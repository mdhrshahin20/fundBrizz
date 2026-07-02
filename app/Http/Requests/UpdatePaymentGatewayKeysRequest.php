<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentGatewayKeysRequest extends FormRequest
{
    /**
     * Authorization is enforced by the route's `can:` middleware.
     */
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
            'publishable_key' => ['required', 'string', 'max:255', 'starts_with:pk_'],
            'secret_key' => ['required', 'string', 'max:255', 'starts_with:sk_,rk_'],
        ];
    }
}
