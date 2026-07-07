<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The onboarding "business discovery" taxonomy: who the org is, its size, its
 * fundraising ambition, and how it found the platform. Keys are validated on the
 * server; the wizard renders matching labels + icons. `referral_source` feeds the
 * platform acquisition analytics.
 */
class BusinessProfile
{
    /** @var list<string> */
    public const ORG_TYPES = [
        'charity', 'ngo', 'school', 'mosque', 'church', 'hospital',
        'personal', 'political', 'community', 'foundation', 'startup', 'other',
    ];

    /** @var list<string> */
    public const TEAM_SIZES = ['just_me', '2_5', '6_20', '20_plus'];

    /** @var list<string> */
    public const RAISE_BANDS = ['under_10k', '10k_100k', '100k_1m', '1m_plus'];

    /** @var list<string> */
    public const REFERRAL_SOURCES = [
        'google', 'facebook', 'instagram', 'twitter', 'linkedin',
        'youtube', 'friend', 'event', 'blog', 'ai_assistant', 'other',
    ];

    /**
     * A human label for any stored key (used in platform analytics).
     */
    public static function label(?string $key): string
    {
        if ($key === null || $key === '') {
            return 'Unknown';
        }

        return match ($key) {
            'ngo' => 'NGO',
            'just_me' => 'Just me',
            '2_5' => '2–5',
            '6_20' => '6–20',
            '20_plus' => '20+',
            'under_10k' => 'Under $10k',
            '10k_100k' => '$10k–$100k',
            '100k_1m' => '$100k–$1M',
            '1m_plus' => '$1M+',
            'ai_assistant' => 'AI assistant',
            default => Str::title(str_replace('_', ' ', $key)),
        };
    }
}
