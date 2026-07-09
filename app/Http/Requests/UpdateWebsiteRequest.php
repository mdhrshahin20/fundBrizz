<?php

namespace App\Http\Requests;

use App\Support\TenantSite;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a tenant's public-website customization: home-page content, SEO,
 * AEO/FAQ, and social links.
 */
class UpdateWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Drop blank FAQ / social rows before validating.
     */
    protected function prepareForValidation(): void
    {
        $faqs = collect((array) $this->input('faqs', []))
            ->filter(fn ($row) => is_array($row) && (filled($row['question'] ?? null) || filled($row['answer'] ?? null)))
            ->values()
            ->all();

        $social = collect((array) $this->input('social_links', []))
            ->filter(fn ($row) => is_array($row) && filled($row['url'] ?? null))
            ->values()
            ->all();

        $this->merge(['faqs' => $faqs, 'social_links' => $social]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'home_headline' => ['nullable', 'string', 'max:120'],
            'home_subheadline' => ['nullable', 'string', 'max:300'],
            'home_cta_label' => ['nullable', 'string', 'max:40'],
            'home_about_title' => ['nullable', 'string', 'max:120'],
            'home_about_body' => ['nullable', 'string', 'max:2000'],
            'home_show_stats' => ['boolean'],
            'home_show_featured' => ['boolean'],
            'home_show_faq' => ['boolean'],
            'home_featured_slug' => ['nullable', 'string', 'max:200'],

            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:200'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'seo_indexable' => ['boolean'],

            'faqs' => ['nullable', 'array', 'max:30'],
            'faqs.*.question' => ['required', 'string', 'max:200'],
            'faqs.*.answer' => ['required', 'string', 'max:1000'],

            'social_links' => ['nullable', 'array', 'max:10'],
            'social_links.*.platform' => ['required', Rule::in(TenantSite::SOCIAL_PLATFORMS)],
            'social_links.*.url' => ['required', 'url', 'max:255'],
        ];
    }
}
