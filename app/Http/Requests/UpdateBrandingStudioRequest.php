<?php

namespace App\Http\Requests;

use App\Support\BrandFonts;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a Branding Studio save: colours, font, dark-mode, uploaded assets,
 * and a list of assets to remove.
 */
class UpdateBrandingStudioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'font' => ['nullable', Rule::in(array_keys(BrandFonts::all()))],
            'dark_mode' => ['boolean'],

            'logo' => ['nullable', 'image:allow_svg', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'banner' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'favicon' => ['nullable', 'file', 'mimes:png,ico,svg,jpg,webp', 'max:512'],
            'email_header' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'social_preview' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],

            'remove' => ['nullable', 'array'],
            'remove.*' => [Rule::in(['logo', 'banner', 'favicon', 'email_header', 'social_preview'])],
        ];
    }
}
