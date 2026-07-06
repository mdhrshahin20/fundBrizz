<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\EmailTemplates;
use App\Support\MailSettings;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

/**
 * Email configuration for the platform: the sending transport (log / SMTP /
 * Amazon SES / Brevo — the latter two via their SMTP relays) plus editable
 * transactional email templates. Secrets are stored encrypted.
 */
class EmailSettingsController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('admin/email-settings', [
            'mail' => [
                'provider' => PlatformSettings::get('mail_provider', 'log'),
                'from_name' => PlatformSettings::get('mail_from_name'),
                'from_address' => PlatformSettings::get('mail_from_address'),
                'host' => PlatformSettings::get('mail_host'),
                'port' => PlatformSettings::get('mail_port'),
                'username' => PlatformSettings::get('mail_username'),
                'encryption' => PlatformSettings::get('mail_encryption', 'tls'),
                'password_set' => filled(PlatformSettings::get('mail_password')),
            ],
            'presets' => MailSettings::PRESETS,
            'templates' => array_map(fn (array $t): array => [
                ...$t,
                ...EmailTemplates::get($t['key']),
            ], EmailTemplates::TYPES),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'provider' => ['required', Rule::in(['log', 'smtp', 'ses', 'brevo'])],
            'from_name' => ['nullable', 'string', 'max:120'],
            'from_address' => ['nullable', 'email', 'max:190'],
            'host' => ['nullable', 'string', 'max:190'],
            'port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'username' => ['nullable', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:190'],
            'encryption' => ['nullable', Rule::in(['tls', 'ssl', 'null'])],
        ]);

        // Amazon SES / Brevo ship as SMTP host/port presets when none is entered.
        $preset = MailSettings::PRESETS[$data['provider']] ?? null;

        $values = [
            'mail_provider' => $data['provider'],
            'mail_from_name' => $data['from_name'] ?? null,
            'mail_from_address' => $data['from_address'] ?? null,
            'mail_host' => ($data['host'] ?? null) ?: ($preset['host'] ?? null),
            'mail_port' => (string) (($data['port'] ?? null) ?: ($preset['port'] ?? 587)),
            'mail_username' => $data['username'] ?? null,
            'mail_encryption' => $data['encryption'] ?? 'tls',
        ];

        // Password is write-only: only overwrite when a new one is supplied.
        if (filled($data['password'] ?? null)) {
            $values['mail_password'] = Crypt::encryptString($data['password']);
        }

        PlatformSettings::put($values);
        MailSettings::apply();

        Audit::record('settings.email_updated', 'settings', $data['provider']);

        return back()->with('status', 'Email settings saved.');
    }

    /**
     * Save an operator-edited subject/body for a transactional email type.
     */
    public function updateTemplate(Request $request): RedirectResponse
    {
        $keys = array_column(EmailTemplates::TYPES, 'key');

        $data = $request->validate([
            'key' => ['required', Rule::in($keys)],
            'subject' => ['nullable', 'string', 'max:190'],
            'body' => ['nullable', 'string', 'max:5000'],
        ]);

        PlatformSettings::put([
            "notify.{$data['key']}.subject" => $data['subject'] ?: null,
            "notify.{$data['key']}.body" => $data['body'] ?: null,
        ]);

        Audit::record('settings.email_template_updated', 'settings', $data['key']);

        return back()->with('status', 'Template saved.');
    }

    /**
     * Send a test email to the given address using the current configuration.
     */
    public function sendTest(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        MailSettings::apply();

        try {
            Mail::raw('This is a test email from your platform. If you received it, your email configuration works.', function ($message) use ($data): void {
                $message->to($data['email'])->subject('Test email');
            });
        } catch (Throwable $e) {
            report($e);

            return back()->with('status', 'Test email failed: '.$e->getMessage());
        }

        return back()->with('status', "Test email sent to {$data['email']} (check your mail log/driver).");
    }
}
