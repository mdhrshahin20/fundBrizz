<?php

namespace App\Support;

/**
 * The curated typeface options an organization can pick for its public pages.
 * `stack` is the CSS font-family; `google` is the Google Fonts family to load
 * (null for the system stack).
 */
class BrandFonts
{
    /**
     * @var array<string, array{label: string, stack: string, google: string|null}>
     */
    public const FONTS = [
        'system' => [
            'label' => 'System',
            'stack' => 'ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif',
            'google' => null,
        ],
        'inter' => [
            'label' => 'Inter',
            'stack' => '"Inter", ui-sans-serif, system-ui, sans-serif',
            'google' => 'Inter:wght@400;500;600;700',
        ],
        'poppins' => [
            'label' => 'Poppins',
            'stack' => '"Poppins", ui-sans-serif, system-ui, sans-serif',
            'google' => 'Poppins:wght@400;500;600;700',
        ],
        'nunito' => [
            'label' => 'Nunito',
            'stack' => '"Nunito", ui-sans-serif, system-ui, sans-serif',
            'google' => 'Nunito:wght@400;600;700;800',
        ],
        'roboto_slab' => [
            'label' => 'Roboto Slab',
            'stack' => '"Roboto Slab", ui-serif, Georgia, serif',
            'google' => 'Roboto+Slab:wght@400;500;700',
        ],
        'merriweather' => [
            'label' => 'Merriweather',
            'stack' => '"Merriweather", ui-serif, Georgia, serif',
            'google' => 'Merriweather:wght@400;700',
        ],
        'playfair' => [
            'label' => 'Playfair Display',
            'stack' => '"Playfair Display", ui-serif, Georgia, serif',
            'google' => 'Playfair+Display:wght@500;600;700',
        ],
    ];

    public static function isValid(?string $key): bool
    {
        return $key !== null && array_key_exists($key, self::FONTS);
    }

    /**
     * @return array<string, array{label: string, stack: string, google: string|null}>
     */
    public static function all(): array
    {
        return self::FONTS;
    }
}
