<?php

namespace App\Http\Requests;

use App\Models\Campaign;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCampaignRequest extends FormRequest
{
    /**
     * Authorization is enforced by the route's `can:` middleware.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * `goal_amount` is entered in major units (dollars) and converted to minor
     * units (cents) by the controller.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'summary' => ['nullable', 'string', 'max:255'],
            'story' => ['nullable', 'string', 'max:20000'],
            'goal_amount' => ['required', 'numeric', 'min:0', 'max:100000000'],
            'currency' => ['required', 'string', 'size:3'],
            'status' => ['required', Rule::in([
                Campaign::STATUS_DRAFT,
                Campaign::STATUS_ACTIVE,
                Campaign::STATUS_PAUSED,
                Campaign::STATUS_COMPLETED,
            ])],
            'template' => ['nullable', Rule::in(Campaign::TEMPLATES)],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:300'],
            'deadline' => ['nullable', 'date'],
            'scheduled_for' => ['nullable', 'date'],
            'faq' => ['nullable', 'array', 'max:30'],
            'faq.*.question' => ['required', 'string', 'max:255'],
            'faq.*.answer' => ['required', 'string', 'max:2000'],
        ];
    }

    /**
     * Drop FAQ rows that are entirely blank before validation.
     */
    protected function prepareForValidation(): void
    {
        if (is_array($this->input('faq'))) {
            $faq = collect($this->input('faq'))
                ->filter(fn ($row) => is_array($row)
                    && (filled($row['question'] ?? null) || filled($row['answer'] ?? null)))
                ->values()
                ->all();

            $this->merge(['faq' => $faq]);
        }
    }
}
