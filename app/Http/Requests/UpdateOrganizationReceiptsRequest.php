<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrganizationReceiptsRequest extends FormRequest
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
            'receipts_enabled' => ['boolean'],
            'tax_id' => ['nullable', 'string', 'max:100'],
            'receipt_statement' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
