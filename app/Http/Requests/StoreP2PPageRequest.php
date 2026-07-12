<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a supporter creating their own peer-to-peer fundraising page.
 * Public (no auth) — anyone can start a page for an active campaign.
 */
class StoreP2PPageRequest extends FormRequest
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
            'fundraiser_name' => ['required', 'string', 'max:120'],
            'fundraiser_email' => ['required', 'email', 'max:190'],
            'title' => ['required', 'string', 'max:150'],
            'goal_amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'story' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
