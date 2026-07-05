<?php

namespace App\Support;

/**
 * Curated currency and timezone lists for organization regional settings. Kept
 * small and human-friendly rather than exhaustive; extend as new regions launch.
 */
final class Regions
{
    /**
     * Supported display currencies, keyed by ISO code.
     *
     * @return array<string, string>
     */
    public static function currencies(): array
    {
        return [
            'USD' => 'US Dollar (USD)',
            'EUR' => 'Euro (EUR)',
            'GBP' => 'British Pound (GBP)',
            'CAD' => 'Canadian Dollar (CAD)',
            'AUD' => 'Australian Dollar (AUD)',
            'INR' => 'Indian Rupee (INR)',
            'BDT' => 'Bangladeshi Taka (BDT)',
            'SGD' => 'Singapore Dollar (SGD)',
            'AED' => 'UAE Dirham (AED)',
            'MYR' => 'Malaysian Ringgit (MYR)',
        ];
    }

    /**
     * A curated set of common timezones.
     *
     * @return array<int, string>
     */
    public static function timezones(): array
    {
        return [
            'UTC',
            'America/New_York',
            'America/Chicago',
            'America/Denver',
            'America/Los_Angeles',
            'America/Toronto',
            'Europe/London',
            'Europe/Paris',
            'Europe/Berlin',
            'Asia/Dhaka',
            'Asia/Kolkata',
            'Asia/Dubai',
            'Asia/Singapore',
            'Asia/Kuala_Lumpur',
            'Australia/Sydney',
        ];
    }
}
