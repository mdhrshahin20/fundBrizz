<?php

namespace App\Http\Requests;

use App\Support\BusinessProfile;
use App\Support\Regions;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteOnboardingRequest extends FormRequest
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
            // Business discovery.
            'org_type' => ['required', Rule::in(BusinessProfile::ORG_TYPES)],
            'team_size' => ['required', Rule::in(BusinessProfile::TEAM_SIZES)],
            'expected_raise' => ['required', Rule::in(BusinessProfile::RAISE_BANDS)],
            'referral_source' => ['nullable', Rule::in(BusinessProfile::REFERRAL_SOURCES)],

            // Organization + branding.
            'name' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo_url' => ['nullable', 'url', 'max:2048'],

            // Location.
            'currency' => ['required', Rule::in(array_keys(Regions::currencies()))],
            'timezone' => ['required', 'string', 'timezone'],
            'country' => ['nullable', Rule::in(array_keys(Regions::countries()))],
            'language' => ['nullable', Rule::in(array_keys(Regions::languages()))],
        ];
    }
}
