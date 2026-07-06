<?php

namespace Tests\Feature\Admin;

use App\Mail\TrialStatusMail;
use App\Models\Tenant;
use App\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The trial lifecycle automation: reminder → reminder → payment required → suspend.
 */
class TrialAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Cache::flush();
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function tenant(string $subdomain, mixed $trialEndsAt): Tenant
    {
        $tenant = Tenant::create([
            'name' => ucfirst($subdomain),
            'owner_email' => $subdomain.'@test.com',
            'trial_ends_at' => $trialEndsAt,
        ]);
        $tenant->domains()->create(['domain' => $subdomain]);

        return $tenant;
    }

    public function test_a_reminder_is_sent_as_the_trial_nears_expiry(): void
    {
        Mail::fake();
        $tenant = $this->tenant('acme', now()->addDays(2)->addHours(12));

        $this->artisan('trials:process')->assertSuccessful();

        Mail::assertQueued(TrialStatusMail::class, fn (TrialStatusMail $mail) => $mail->hasTo('acme@test.com'));
        $this->assertTrue($tenant->fresh()->trialNoticeSent('reminder_3'));
        $this->assertNull($tenant->fresh()->suspended_at);
    }

    public function test_a_reminder_is_not_sent_twice(): void
    {
        Mail::fake();
        $tenant = $this->tenant('acme', now()->addDays(3));
        $tenant->markTrialNotice('reminder_3');

        $this->artisan('trials:process')->assertSuccessful();

        Mail::assertNothingQueued();
    }

    public function test_an_expired_trial_sends_payment_required_and_suspends(): void
    {
        Mail::fake();
        $tenant = $this->tenant('lapsed', now()->subDay());

        $this->artisan('trials:process')->assertSuccessful();

        Mail::assertQueued(TrialStatusMail::class, fn (TrialStatusMail $mail) => $mail->data['days_left'] === 0);
        $fresh = $tenant->fresh();
        $this->assertTrue($fresh->trialNoticeSent('payment_required'));
        $this->assertNotNull($fresh->suspended_at);
    }

    public function test_reminders_respect_the_notification_toggle(): void
    {
        Mail::fake();
        PlatformSettings::put(['notify.trial_ending' => '0']);
        $this->tenant('acme', now()->addDays(3));

        $this->artisan('trials:process')->assertSuccessful();

        Mail::assertNothingQueued();
    }
}
