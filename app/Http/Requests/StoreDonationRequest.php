<?php

namespace App\Http\Requests;

use App\Models\Donation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDonationRequest extends FormRequest
{
    /**
     * Authorization is enforced by the route's `can:` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * `amount` is entered in major units (dollars) and converted to minor units
     * (cents) by the controller. `campaign_id`/`donor_id` are validated against
     * the tenant database (the default connection during a tenant request).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', Rule::exists('campaigns', 'id')],
            'donor_id' => ['nullable', Rule::exists('donors', 'id')],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
            'currency' => ['required', 'string', 'size:3'],
            'frequency' => ['required', Rule::in([
                Donation::FREQUENCY_ONE_TIME,
                Donation::FREQUENCY_WEEKLY,
                Donation::FREQUENCY_MONTHLY,
                Donation::FREQUENCY_YEARLY,
            ])],
            'status' => ['required', Rule::in([
                Donation::STATUS_PENDING,
                Donation::STATUS_COMPLETED,
                Donation::STATUS_FAILED,
                Donation::STATUS_REFUNDED,
            ])],
            'payment_method' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'is_anonymous' => ['boolean'],
            'donated_at' => ['nullable', 'date'],
        ];
    }
}
