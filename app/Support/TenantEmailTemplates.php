<?php

namespace App\Support;

/**
 * The catalogue of transactional emails a TENANT sends to its donors and team,
 * with default copy and the merge tags each supports. Tenants override
 * subject/body per row in the tenant `email_templates` table (see
 * App\Models\EmailTemplate); this registry supplies the defaults + metadata.
 *
 * Distinct from {@see EmailTemplates}, which is the PLATFORM operator's emails to
 * tenants (welcome/billing).
 */
class TenantEmailTemplates
{
    public const DONOR_THANK_YOU = 'donor_thank_you';

    public const OWNER_NEW_DONATION = 'owner_new_donation';

    /**
     * The merge tags available to every template.
     *
     * @var list<string>
     */
    public const TAGS = ['donor_name', 'amount', 'campaign', 'organization', 'date'];

    /**
     * @return array<string, array{label: string, audience: string, description: string, subject: string, body: string}>
     */
    public static function all(): array
    {
        return [
            self::DONOR_THANK_YOU => [
                'label' => 'Donor thank-you',
                'audience' => 'Donor',
                'description' => 'Sent to the donor immediately after a successful gift.',
                'subject' => 'Thank you for your gift to {{ organization }}',
                'body' => "Hi {{ donor_name }},\n\nThank you for your generous gift of {{ amount }} to {{ campaign }}. Your support makes a real difference.\n\nWith gratitude,\n{{ organization }}",
            ],
            self::OWNER_NEW_DONATION => [
                'label' => 'New donation alert',
                'audience' => 'Your team',
                'description' => 'Sent to your organization when a new donation comes in.',
                'subject' => 'New donation: {{ amount }} from {{ donor_name }}',
                'body' => "Good news!\n\n{{ donor_name }} just donated {{ amount }} to {{ campaign }} on {{ date }}.\n\n— {{ organization }}",
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_keys(self::all());
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    /**
     * @return array{label: string, audience: string, description: string, subject: string, body: string}|null
     */
    public static function definition(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /**
     * Substitute {{ tag }} placeholders with the given context values, leaving
     * unknown tags untouched.
     *
     * @param  array<string, string>  $context
     */
    public static function render(string $text, array $context): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*(\w+)\s*\}\}/',
            fn (array $m): string => $context[$m[1]] ?? $m[0],
            $text,
        );
    }

    /**
     * Placeholder values used to render the editor preview + test emails.
     *
     * @return array<string, string>
     */
    public static function sampleContext(): array
    {
        return [
            'donor_name' => 'Jamie Rivera',
            'amount' => '$50.00',
            'campaign' => 'Clean Water Fund',
            'organization' => (string) tenant()->name,
            'date' => now()->format('F j, Y'),
        ];
    }
}
