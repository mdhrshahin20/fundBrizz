<?php

namespace App\Support\Automations;

use App\Models\Automation;

/**
 * Pre-built automation blueprints an admin can add in one click. Each becomes an
 * {@see Automation} row (disabled until reviewed). Merge tags: {{ first_name }},
 * {{ donor_name }}, {{ organization }}, {{ amount }}, {{ campaign }}.
 */
class AutomationRecipes
{
    /**
     * @return array<string, array{
     *     name: string,
     *     description: string,
     *     trigger: string,
     *     conditions: array<string, mixed>|null,
     *     steps: list<array{delay_hours: int, channel: string, subject: string, body: string}>
     * }>
     */
    public static function all(): array
    {
        return [
            'thank_you' => [
                'name' => 'Thank-you series',
                'description' => 'Send a warm thank-you the moment a gift lands, then a follow-up a few days later.',
                'trigger' => Automation::TRIGGER_DONATION_COMPLETED,
                'conditions' => null,
                'steps' => [
                    [
                        'delay_hours' => 0,
                        'channel' => 'email',
                        'subject' => 'Thank you, {{ first_name }}!',
                        'body' => "Hi {{ first_name }},\n\nThank you so much for your gift of {{ amount }} to {{ campaign }}. Your generosity makes a real difference.\n\nWith gratitude,\n{{ organization }}",
                    ],
                    [
                        'delay_hours' => 72,
                        'channel' => 'email',
                        'subject' => 'The impact of your gift',
                        'body' => "Hi {{ first_name }},\n\nWe wanted to follow up and share how supporters like you are changing lives. Thank you again for standing with {{ organization }}.\n\nWarmly,\n{{ organization }}",
                    ],
                ],
            ],
            'abandoned_recovery' => [
                'name' => 'Abandoned donation recovery',
                'description' => 'Gently remind donors who started a gift but never finished it.',
                'trigger' => Automation::TRIGGER_DONATION_ABANDONED,
                'conditions' => null,
                'steps' => [
                    [
                        'delay_hours' => 1,
                        'channel' => 'email',
                        'subject' => 'Complete your gift to {{ campaign }}?',
                        'body' => "Hi {{ first_name }},\n\nWe noticed you started a donation to {{ campaign }} but didn't finish. It only takes a moment — and every gift counts.\n\nThank you,\n{{ organization }}",
                    ],
                    [
                        'delay_hours' => 72,
                        'channel' => 'email',
                        'subject' => 'Still there? Your support matters',
                        'body' => "Hi {{ first_name }},\n\nThere's still time to complete your gift to {{ campaign }}. We'd be so grateful for your support.\n\nWith thanks,\n{{ organization }}",
                    ],
                ],
            ],
            'major_donor_welcome' => [
                'name' => 'Major donor welcome',
                'description' => 'A personal welcome for donors whose gift is $250 or more.',
                'trigger' => Automation::TRIGGER_DONATION_COMPLETED,
                'conditions' => ['min_amount' => 25000],
                'steps' => [
                    [
                        'delay_hours' => 2,
                        'channel' => 'email',
                        'subject' => 'A personal thank-you, {{ first_name }}',
                        'body' => "Dear {{ donor_name }},\n\nYour remarkable gift of {{ amount }} to {{ campaign }} means the world to us. We'd love to tell you more about the difference you're making — just reply to this email.\n\nWith deep gratitude,\n{{ organization }}",
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array{name: string, description: string, trigger: string, conditions: array<string, mixed>|null, steps: list<array{delay_hours: int, channel: string, subject: string, body: string}>}|null
     */
    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function has(string $key): bool
    {
        return isset(self::all()[$key]);
    }
}
