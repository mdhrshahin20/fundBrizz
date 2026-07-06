<?php

namespace App\Support;

use App\Http\Controllers\Admin\NotificationController;
use Illuminate\Support\Str;

/**
 * The platform's editable transactional email templates. Each notification type
 * (see {@see NotificationController}) has an optional
 * operator-edited subject + body stored in settings (notify.<key>.subject /
 * notify.<key>.body); when unset the code's built-in copy is used. Bodies support
 * simple {{ variable }} interpolation.
 */
class EmailTemplates
{
    /**
     * The transactional email types operators can manage.
     *
     * @var array<int, array{key: string, name: string, trigger: string, variables: list<string>}>
     */
    public const TYPES = [
        ['key' => 'welcome', 'name' => 'Welcome', 'trigger' => 'A workspace is provisioned', 'variables' => ['workspace']],
        ['key' => 'payment_success', 'name' => 'Payment success', 'trigger' => 'An invoice is paid', 'variables' => ['workspace', 'amount']],
        ['key' => 'payment_failed', 'name' => 'Payment failed', 'trigger' => 'A charge is declined', 'variables' => ['workspace']],
        ['key' => 'invoice_ready', 'name' => 'Invoice ready', 'trigger' => 'A new invoice is issued', 'variables' => ['workspace', 'number']],
        ['key' => 'subscription_renewed', 'name' => 'Subscription renewed', 'trigger' => 'A subscription renews', 'variables' => ['workspace']],
        ['key' => 'trial_ending', 'name' => 'Trial ending', 'trigger' => 'A trial nears its end', 'variables' => ['workspace', 'days_left']],
        ['key' => 'payment_required', 'name' => 'Payment required', 'trigger' => 'A trial expired', 'variables' => ['workspace']],
        ['key' => 'canceled', 'name' => 'Subscription canceled', 'trigger' => 'A subscription is canceled', 'variables' => ['workspace']],
        ['key' => 'refunded', 'name' => 'Refunded', 'trigger' => 'A payment is refunded', 'variables' => ['workspace', 'amount']],
        ['key' => 'upgrade_complete', 'name' => 'Upgrade complete', 'trigger' => 'A plan is upgraded', 'variables' => ['workspace', 'plan']],
    ];

    /**
     * The operator-edited subject/body for a type, or null if not customized.
     *
     * @return array{subject: string|null, body: string|null}
     */
    public static function get(string $key): array
    {
        return [
            'subject' => PlatformSettings::get("notify.{$key}.subject") ?: null,
            'body' => PlatformSettings::get("notify.{$key}.body") ?: null,
        ];
    }

    /**
     * The subject for a type, interpolating {{ vars }}, falling back to $default.
     *
     * @param  array<string, string|int>  $vars
     */
    public static function subject(string $key, string $default, array $vars = []): string
    {
        return self::interpolate(PlatformSettings::get("notify.{$key}.subject") ?: $default, $vars);
    }

    /**
     * The body for a type, interpolating {{ vars }}, falling back to $default.
     *
     * @param  array<string, string|int>  $vars
     */
    public static function body(string $key, string $default, array $vars = []): string
    {
        return self::interpolate(PlatformSettings::get("notify.{$key}.body") ?: $default, $vars);
    }

    /**
     * Replace {{ key }} tokens with values.
     *
     * @param  array<string, string|int>  $vars
     */
    private static function interpolate(string $template, array $vars): string
    {
        foreach ($vars as $name => $value) {
            $template = Str::replace(['{{ '.$name.' }}', '{{'.$name.'}}'], (string) $value, $template);
        }

        return $template;
    }
}
