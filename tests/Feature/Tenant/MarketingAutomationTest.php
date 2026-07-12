<?php

namespace Tests\Feature\Tenant;

use App\Mail\TenantNotificationMail;
use App\Models\Automation;
use App\Models\AutomationRun;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MarketingAutomationTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Hope Foundation',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'hope']);
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function url(string $path): string
    {
        return 'http://hope.'.Tenant::centralDomain().$path;
    }

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@hope.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    /**
     * @param  list<array{delay_hours: int, channel: string, subject: string, body: string}>  $steps
     * @param  array<string, mixed>|null  $conditions
     */
    private function automation(string $trigger, array $steps, bool $enabled = true, ?array $conditions = null): void
    {
        Automation::create([
            'name' => 'Test automation',
            'trigger' => $trigger,
            'conditions' => $conditions,
            'steps' => $steps,
            'enabled' => $enabled,
        ]);
    }

    /**
     * @return list<array{delay_hours: int, channel: string, subject: string, body: string}>
     */
    private function twoSteps(int $firstDelay = 0): array
    {
        return [
            ['delay_hours' => $firstDelay, 'channel' => 'email', 'subject' => 'Thanks {{ first_name }}', 'body' => 'Your {{ amount }} gift to {{ campaign }}.'],
            ['delay_hours' => 72, 'channel' => 'email', 'subject' => 'Follow up', 'body' => 'More impact.'],
        ];
    }

    private function completedGift(string $email = 'donor@example.com', int $amount = 5000): void
    {
        $campaign = Campaign::factory()->create();
        $donor = Donor::factory()->create(['email' => $email]);
        Donation::factory()->create([
            'campaign_id' => $campaign->id,
            'donor_id' => $donor->id,
            'status' => Donation::STATUS_COMPLETED,
            'amount' => $amount,
        ]);
    }

    public function test_adding_a_recipe_creates_a_disabled_automation(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post($this->url('/automations'), ['recipe' => 'thank_you'])
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $automation = Automation::first();
            $this->assertNotNull($automation);
            $this->assertFalse($automation->enabled);
            $this->assertSame(Automation::TRIGGER_DONATION_COMPLETED, $automation->trigger);
            $this->assertNotEmpty($automation->steps);
        });
    }

    public function test_a_completed_donation_enrols_the_donor_and_sends_the_first_step(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $this->completedGift();
            $this->automation(Automation::TRIGGER_DONATION_COMPLETED, $this->twoSteps(0));
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertQueued(TenantNotificationMail::class, 1);

        $this->tenant->run(function (): void {
            $run = AutomationRun::first();
            $this->assertNotNull($run);
            $this->assertSame(1, $run->step_index); // advanced past step 0
            $this->assertSame(AutomationRun::STATUS_ACTIVE, $run->status); // step 1 still pending
            $this->assertSame(1, Message::whereNotNull('automation_id')->count());
        });
    }

    public function test_running_twice_does_not_re_enrol_or_resend(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $this->completedGift();
            $this->automation(Automation::TRIGGER_DONATION_COMPLETED, $this->twoSteps(0));
        });

        $this->artisan('automations:run')->assertSuccessful();
        $this->artisan('automations:run')->assertSuccessful();

        // Only the first step went out; step 2 is still in the future.
        Mail::assertQueued(TenantNotificationMail::class, 1);

        $this->tenant->run(function (): void {
            $this->assertSame(1, AutomationRun::count());
        });
    }

    public function test_an_opted_out_donor_is_never_enrolled(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();
            $donor = Donor::factory()->create(['email' => 'no@example.com', 'email_opt_out' => true]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_COMPLETED,
                'amount' => 5000,
            ]);
            $this->automation(Automation::TRIGGER_DONATION_COMPLETED, $this->twoSteps(0));
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->tenant->run(fn () => $this->assertSame(0, AutomationRun::count()));
    }

    public function test_a_min_amount_condition_excludes_smaller_gifts(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $this->completedGift(amount: 5000); // $50
            $this->automation(
                Automation::TRIGGER_DONATION_COMPLETED,
                $this->twoSteps(0),
                conditions: ['min_amount' => 25000], // $250 floor
            );
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->tenant->run(fn () => $this->assertSame(0, AutomationRun::count()));
    }

    public function test_a_disabled_automation_does_not_enrol(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $this->completedGift();
            $this->automation(Automation::TRIGGER_DONATION_COMPLETED, $this->twoSteps(0), enabled: false);
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->tenant->run(fn () => $this->assertSame(0, AutomationRun::count()));
    }

    public function test_an_abandoned_pending_donation_is_recovered(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();
            $donor = Donor::factory()->create(['email' => 'abandon@example.com']);
            $donation = Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_PENDING,
                'amount' => 4000,
            ]);
            // Older than the 1-hour abandoned threshold.
            $donation->forceFill(['created_at' => now()->subHours(2)])->save();

            $this->automation(Automation::TRIGGER_DONATION_ABANDONED, $this->twoSteps(0));
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertQueued(TenantNotificationMail::class, 1);
        $this->tenant->run(fn () => $this->assertSame(1, AutomationRun::count()));
    }

    public function test_a_recovery_run_is_cancelled_if_the_donation_completes(): void
    {
        Mail::fake();

        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create();
            $donor = Donor::factory()->create(['email' => 'late@example.com']);
            $donation = Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_PENDING,
                'amount' => 4000,
            ]);
            $donation->forceFill(['created_at' => now()->subHours(2)])->save();

            // First step waits 1 hour, so enrolment happens but nothing sends yet.
            $this->automation(Automation::TRIGGER_DONATION_ABANDONED, $this->twoSteps(1));
        });

        $this->artisan('automations:run')->assertSuccessful();
        Mail::assertNothingQueued();

        // The donor completes their gift; the pending step is now due.
        $this->tenant->run(function (): void {
            Donation::query()->update(['status' => Donation::STATUS_COMPLETED]);
            AutomationRun::query()->update(['next_run_at' => now()->subMinute()]);
        });

        $this->artisan('automations:run')->assertSuccessful();

        Mail::assertNothingQueued();
        $this->tenant->run(function (): void {
            $this->assertSame(AutomationRun::STATUS_CANCELLED, AutomationRun::first()->status);
        });
    }

    public function test_editing_an_automation_persists_steps_and_enabled(): void
    {
        $admin = $this->admin();
        $id = $this->tenant->run(function (): int {
            $this->automation(Automation::TRIGGER_DONATION_COMPLETED, $this->twoSteps(0), enabled: false);

            return Automation::first()->id;
        });

        $this->actingAs($admin)
            ->patch($this->url("/automations/{$id}"), [
                'name' => 'Renamed flow',
                'enabled' => true,
                'steps' => [
                    ['delay_hours' => 0, 'channel' => 'email', 'subject' => 'New subject', 'body' => 'New body'],
                ],
            ])
            ->assertRedirect();

        $this->tenant->run(function () use ($id): void {
            $automation = Automation::find($id);
            $this->assertSame('Renamed flow', $automation->name);
            $this->assertTrue($automation->enabled);
            $this->assertCount(1, $automation->steps);
            $this->assertSame('New subject', $automation->steps[0]['subject']);
        });
    }
}
