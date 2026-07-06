<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Bridges the super-admin's in-app email configuration into Laravel's mail config
 * at runtime. Amazon SES and Brevo are wired through their SMTP relays so no extra
 * SDK is needed — the "provider" is really a host/port preset over the SMTP mailer.
 * The password is stored encrypted in `system_settings`.
 */
class MailSettings
{
    /**
     * SMTP presets per provider. Custom SMTP leaves host/port to the operator.
     *
     * @var array<string, array{host: string, port: int}>
     */
    public const PRESETS = [
        'ses' => ['host' => 'email-smtp.us-east-1.amazonaws.com', 'port' => 587],
        'brevo' => ['host' => 'smtp-relay.brevo.com', 'port' => 587],
    ];

    public static function provider(): string
    {
        return PlatformSettings::get('mail_provider', 'log') ?? 'log';
    }

    /**
     * Push the stored mail credentials into config('mail.*'). Called on boot. Safe
     * before the settings table exists.
     */
    public static function apply(): void
    {
        try {
            $provider = self::provider();
            $host = PlatformSettings::get('mail_host');

            if ($provider !== 'log' && filled($host)) {
                config([
                    'mail.default' => 'smtp',
                    'mail.mailers.smtp.host' => $host,
                    'mail.mailers.smtp.port' => (int) (PlatformSettings::get('mail_port') ?: 587),
                    'mail.mailers.smtp.username' => PlatformSettings::get('mail_username'),
                    'mail.mailers.smtp.password' => self::password(),
                    'mail.mailers.smtp.encryption' => PlatformSettings::get('mail_encryption') ?: 'tls',
                ]);
            }

            if (filled($from = PlatformSettings::get('mail_from_address'))) {
                config(['mail.from.address' => $from]);
            }
            if (filled($name = PlatformSettings::get('mail_from_name'))) {
                config(['mail.from.name' => $name]);
            }
        } catch (Throwable) {
            // No settings table yet, or decryption failed — fall back to env/log.
        }
    }

    /**
     * The decrypted SMTP password, or null.
     */
    public static function password(): ?string
    {
        $value = PlatformSettings::get('mail_password');

        try {
            return filled($value) ? Crypt::decryptString($value) : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Configuration snapshot for the settings UI (never leaks the password).
     *
     * @return array{provider: string, configured: bool}
     */
    public static function status(): array
    {
        return [
            'provider' => self::provider(),
            'configured' => self::provider() === 'log' || filled(PlatformSettings::get('mail_host')),
        ];
    }
}
