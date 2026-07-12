<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating or updating an event and its ticket types. Permission is
 * enforced by the route (can:campaigns.create / campaigns.update).
 */
class SaveEventRequest extends FormRequest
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
            'description' => ['nullable', 'string', 'max:5000'],
            'venue' => ['nullable', 'string', 'max:190'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status' => ['required', Rule::in([Event::STATUS_DRAFT, Event::STATUS_PUBLISHED])],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'ticket_types' => ['nullable', 'array'],
            'ticket_types.*.id' => ['nullable', 'integer'],
            'ticket_types.*.name' => ['required', 'string', 'max:120'],
            'ticket_types.*.price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'ticket_types.*.quantity' => ['nullable', 'integer', 'min:1'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rows = $this->input('ticket_types');

        if (is_array($rows)) {
            // Drop blank ticket rows (no name) so an empty template row is ignored.
            $this->merge([
                'ticket_types' => array_values(array_filter(
                    $rows,
                    fn ($row): bool => is_array($row) && trim((string) ($row['name'] ?? '')) !== '',
                )),
            ]);
        }
    }
}
