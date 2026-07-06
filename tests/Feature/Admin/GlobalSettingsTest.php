<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\EmailTemplates;
use App\Support\MailSettings;
use App\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The expanded Global Settings: logo upload, regional selects, analytics keys,
 * email transport config, editable templates, and the test-send.
 */
class GlobalSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    public function test_the_settings_screen_exposes_currency_and_timezone_options(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/settings')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('admin/settings')
                ->has('currencies')
                ->has('timezones')
                ->has('logoUrl'));
    }

    public function test_a_logo_can_be_uploaded(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin())
            ->post('/admin/settings/logo', ['logo' => UploadedFile::fake()->image('logo.png')])
            ->assertRedirect();

        $path = PlatformSettings::get('platform_logo');
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_saving_settings_stores_the_timezone_and_analytics_keys(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/admin/settings', [
                'platform_name' => 'Bloom',
                'support_email' => 'help@bloom.test',
                'default_currency' => 'usd',
                'default_timezone' => 'Asia/Dhaka',
                'default_trial_days' => '14',
                'invoice_prefix' => 'INV',
                'google_analytics_id' => 'G-TEST123',
                'maintenance_mode' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('Asia/Dhaka', PlatformSettings::get('default_timezone'));
        $this->assertSame('G-TEST123', PlatformSettings::get('google_analytics_id'));
    }

    public function test_an_invalid_timezone_is_rejected(): void
    {
        $this->actingAs($this->superAdmin())
            ->from('/admin/settings')
            ->put('/admin/settings', [
                'platform_name' => 'Bloom',
                'support_email' => 'help@bloom.test',
                'default_currency' => 'usd',
                'default_timezone' => 'Not/AZone',
                'default_trial_days' => '14',
                'invoice_prefix' => 'INV',
                'maintenance_mode' => '0',
            ])
            ->assertSessionHasErrors('default_timezone');
    }

    public function test_email_settings_store_the_provider_and_encrypt_the_password(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/admin/settings/email', [
                'provider' => 'brevo',
                'from_name' => 'Bloom',
                'from_address' => 'no-reply@bloom.test',
                'username' => 'apikey',
                'password' => 'super-secret',
                'encryption' => 'tls',
            ])
            ->assertRedirect();

        $this->assertSame('brevo', PlatformSettings::get('mail_provider'));
        // Brevo host preset was applied.
        $this->assertSame('smtp-relay.brevo.com', PlatformSettings::get('mail_host'));
        // Password is stored encrypted, not in plain text.
        $this->assertNotSame('super-secret', PlatformSettings::get('mail_password'));
        $this->assertSame('super-secret', MailSettings::password());
    }

    public function test_mail_settings_apply_configures_the_smtp_mailer(): void
    {
        PlatformSettings::put([
            'mail_provider' => 'smtp',
            'mail_host' => 'smtp.example.test',
            'mail_port' => '2525',
        ]);

        MailSettings::apply();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.test', config('mail.mailers.smtp.host'));
        $this->assertSame(2525, config('mail.mailers.smtp.port'));
    }

    public function test_a_test_email_can_be_sent(): void
    {
        // Uses the default array/log mailer in tests — no exception → success flash.
        $this->actingAs($this->superAdmin())
            ->post('/admin/settings/email/test', ['email' => 'ops@bloom.test'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn (string $s): bool => str_contains($s, 'sent'));
    }

    public function test_an_email_template_can_be_customized_and_is_used(): void
    {
        $this->actingAs($this->superAdmin())
            ->put('/admin/settings/email/template', [
                'key' => 'trial_ending',
                'subject' => 'Heads up, {{ workspace }}!',
                'body' => 'Only {{ days_left }} days left.',
            ])
            ->assertRedirect();

        $subject = EmailTemplates::subject('trial_ending', 'default', ['workspace' => 'Acme', 'days_left' => 2]);
        $body = EmailTemplates::body('trial_ending', 'default', ['workspace' => 'Acme', 'days_left' => 2]);

        $this->assertSame('Heads up, Acme!', $subject);
        $this->assertSame('Only 2 days left.', $body);
    }
}
