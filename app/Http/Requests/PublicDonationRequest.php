<?php

namespace App\Http\Requests;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A donation submitted from the public (unauthenticated) campaign page. `amount`
 * is entered in dollars; the controller converts it to cents. When not
 * anonymous, a name and email identify (and de-duplicate) the donor.
 */
class PublicDonationRequest extends FormRequest
{
    /**
     * Public endpoint — anyone may submit a donation.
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
        $anonymous = $this->boolean('is_anonymous');

        return [
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'frequency' => ['required', Rule::in([
                Donation::FREQUENCY_ONE_TIME,
                Donation::FREQUENCY_MONTHLY,
            ])],
            'is_anonymous' => ['boolean'],
            'name' => [Rule::requiredIf(! $anonymous), 'nullable', 'string', 'max:255'],
            'email' => [Rule::requiredIf(! $anonymous), 'nullable', 'email', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
