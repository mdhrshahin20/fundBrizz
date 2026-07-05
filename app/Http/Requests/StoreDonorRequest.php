<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDonorRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'array', 'max:20'],
            'tags.*' => ['string', 'max:40'],
        ];
    }

    /**
     * Normalize tags: trim, drop blanks, de-duplicate.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('tags') && is_array($this->input('tags'))) {
            $tags = collect($this->input('tags'))
                ->map(fn ($t) => is_string($t) ? trim($t) : '')
                ->filter()
                ->unique()
                ->values()
                ->all();

            $this->merge(['tags' => $tags]);
        }
    }
}
