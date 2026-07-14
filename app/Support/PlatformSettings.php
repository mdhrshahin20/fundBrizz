<?php

namespace App\Support;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Typed accessor for platform-wide (super-admin) settings, backed by the
 * `system_settings` key/value table and cached. Defaults live here so the
 * platform works before an operator ever opens the settings screen.
 */
class PlatformSettings
{
    private const CACHE_KEY = 'platform.settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'platform_name' => 'Bloom',
        'support_email' => 'support@bloom.test',
        'default_currency' => 'usd',
        'default_timezone' => 'UTC',
        'default_trial_days' => '14',
        'trial_reminder_days' => '3,1',
        'invoice_prefix' => 'INV',
        'maintenance_mode' => '0',
        'mail_provider' => 'log',
        'mail_encryption' => 'tls',
        'billing_provider' => 'stripe',
        'paddle_environment' => 'sandbox',
        // AI Assistant. The API key is stored separately (encrypted) and never
        // echoed back to the UI. Provider = anthropic | openai | gemini.
        'ai_enabled' => '0',
        'ai_provider' => 'anthropic',
        'ai_model' => 'claude-haiku-4-5-20251001',
        'ai_max_tokens' => '1200',
        // Web push (VAPID). The private key is stored separately (encrypted).
        'vapid_public_key' => '',
        'vapid_subject' => 'mailto:support@bloom.test',
    ];

    /**
     * All settings merged over the defaults.
     *
     * @return array<string, string>
     */
    public static function all(): array
    {
        /** @var array<string, string|null> $stored */
        $stored = Cache::rememberForever(self::CACHE_KEY, fn (): array => SystemSetting::query()
            ->pluck('value', 'key')
            ->all());

        return array_merge(self::DEFAULTS, array_filter($stored, fn ($v): bool => $v !== null));
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default ?? self::DEFAULTS[$key] ?? null;
    }

    /**
     * The public URL of the uploaded platform logo, or null when none is set.
     * Doubles as the platform favicon on central (non-tenant) pages.
     */
    public static function logoUrl(): ?string
    {
        $path = self::get('platform_logo');

        return $path !== null && $path !== '' ? Storage::disk('public')->url($path) : null;
    }

    public static function bool(string $key): bool
    {
        return in_array(self::get($key), ['1', 'true', 'on', 'yes'], true);
    }

    public static function int(string $key): int
    {
        return (int) self::get($key);
    }

    /**
     * Persist a batch of settings and bust the cache.
     *
     * @param  array<string, string|null>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            SystemSetting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value === null ? null : (string) $value],
            );
        }

        Cache::forget(self::CACHE_KEY);
    }
}
