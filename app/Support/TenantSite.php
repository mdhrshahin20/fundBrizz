<?php

namespace App\Support;

use App\Models\Tenant;

/**
 * Reads a tenant's public-website customization (home-page content, SEO, and
 * AEO/FAQ) from the tenant `data` JSON, applying sensible defaults, and builds
 * the structured-data (JSON-LD) graph that powers rich results + answer engines.
 */
class TenantSite
{
    /** Social platforms a tenant can link (used for Organization `sameAs`). */
    public const SOCIAL_PLATFORMS = ['facebook', 'instagram', 'x', 'linkedin', 'youtube', 'tiktok', 'website'];

    /**
     * Home-page content overrides.
     *
     * @return array{headline: string, subheadline: string|null, cta_label: string, about_title: string|null, about_body: string|null, show_stats: bool, show_featured: bool, show_faq: bool, featured_slug: string|null}
     */
    public static function content(Tenant $tenant): array
    {
        $tagline = is_string($tenant->tagline) && $tenant->tagline !== '' ? $tenant->tagline : null;

        return [
            'headline' => self::string($tenant, 'home_headline')
                ?? $tagline
                ?? 'Together, we can make a difference',
            'subheadline' => self::string($tenant, 'home_subheadline'),
            'cta_label' => self::string($tenant, 'home_cta_label') ?? 'Donate now',
            'about_title' => self::string($tenant, 'home_about_title'),
            'about_body' => self::string($tenant, 'home_about_body'),
            'show_stats' => self::bool($tenant, 'home_show_stats', true),
            'show_featured' => self::bool($tenant, 'home_show_featured', true),
            'show_faq' => self::bool($tenant, 'home_show_faq', true),
            'featured_slug' => self::string($tenant, 'home_featured_slug'),
        ];
    }

    /**
     * The tenant's FAQ entries (question/answer), for the home page + FAQPage schema.
     *
     * @return list<array{question: string, answer: string}>
     */
    public static function faqs(Tenant $tenant): array
    {
        $raw = $tenant->getAttribute('faqs');

        if (! is_array($raw)) {
            return [];
        }

        $faqs = [];

        foreach ($raw as $row) {
            $q = is_array($row) ? ($row['question'] ?? null) : null;
            $a = is_array($row) ? ($row['answer'] ?? null) : null;

            if (is_string($q) && $q !== '' && is_string($a) && $a !== '') {
                $faqs[] = ['question' => $q, 'answer' => $a];
            }
        }

        return $faqs;
    }

    /**
     * Social profile links (platform + url).
     *
     * @return list<array{platform: string, url: string}>
     */
    public static function socialLinks(Tenant $tenant): array
    {
        $raw = $tenant->getAttribute('social_links');

        if (! is_array($raw)) {
            return [];
        }

        $links = [];

        foreach ($raw as $row) {
            $platform = is_array($row) ? ($row['platform'] ?? null) : null;
            $url = is_array($row) ? ($row['url'] ?? null) : null;

            if (is_string($platform) && in_array($platform, self::SOCIAL_PLATFORMS, true) && is_string($url) && $url !== '') {
                $links[] = ['platform' => $platform, 'url' => $url];
            }
        }

        return $links;
    }

    /**
     * Resolved SEO metadata for a public page, custom values overriding defaults.
     *
     * @return array{title: string, description: string, keywords: string|null, image: string|null, canonical: string, url: string, indexable: bool}
     */
    public static function seo(Tenant $tenant, string $defaultTitle, string $defaultDescription, string $url): array
    {
        return [
            'title' => self::string($tenant, 'seo_title') ?? $defaultTitle,
            'description' => self::string($tenant, 'seo_description') ?? $defaultDescription,
            'keywords' => self::string($tenant, 'seo_keywords'),
            'image' => $tenant->socialPreviewUrl() ?? $tenant->logoUrl(),
            'canonical' => $url,
            'url' => $url,
            'indexable' => self::bool($tenant, 'seo_indexable', true),
        ];
    }

    /**
     * The JSON-LD @graph (Organization + WebSite + optional FAQPage) — rich
     * results for search + a machine-readable summary for AI answer engines.
     *
     * @param  array{description: string, image: string|null}  $seo
     * @param  list<array{question: string, answer: string}>  $faqs
     * @return array<string, mixed>
     */
    public static function structuredData(Tenant $tenant, array $seo, array $faqs, string $homeUrl): array
    {
        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $homeUrl.'#organization',
            'name' => $tenant->name,
            'url' => $homeUrl,
            'description' => $seo['description'],
            'logo' => $tenant->logoUrl(),
            'sameAs' => array_map(fn (array $l): string => $l['url'], self::socialLinks($tenant)),
        ], fn ($v) => $v !== null && $v !== [] && $v !== '');

        $graph = [
            $organization,
            [
                '@type' => 'WebSite',
                '@id' => $homeUrl.'#website',
                'name' => $tenant->name,
                'url' => $homeUrl,
                'publisher' => ['@id' => $homeUrl.'#organization'],
            ],
        ];

        if ($faqs !== []) {
            $graph[] = [
                '@type' => 'FAQPage',
                '@id' => $homeUrl.'#faq',
                'mainEntity' => array_map(fn (array $f): array => [
                    '@type' => 'Question',
                    'name' => $f['question'],
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['answer']],
                ], $faqs),
            ];
        }

        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    private static function string(Tenant $tenant, string $key): ?string
    {
        $value = $tenant->getAttribute($key);

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    private static function bool(Tenant $tenant, string $key, bool $default): bool
    {
        $value = $tenant->getAttribute($key);

        return $value === null ? $default : (bool) $value;
    }
}
