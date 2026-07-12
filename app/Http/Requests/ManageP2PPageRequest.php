<?php

namespace App\Http\Requests;

use App\Models\P2PPage;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a fundraiser editing their own peer-to-peer page from the magic-link
 * dashboard. Access is proven by the manage token in the route, so no auth.
 */
class ManageP2PPageRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:150'],
            'goal_amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'story' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in([P2PPage::STATUS_ACTIVE, P2PPage::STATUS_CLOSED])],
        ];
    }
}
