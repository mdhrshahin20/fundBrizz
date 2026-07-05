<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\RecurringDonation;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RecurringDonationTest extends TestCase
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
            'name' => 'Recur Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'recur']);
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
        return 'http://recur.'.Tenant::centralDomain().$path;
    }

    private function tenantUser(string $role, string $email): User
    {
        return $this->tenant->run(function () use ($role, $email) {
            $user = User::create([
                'name' => $role.' User',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole($role);

            return $user;
        });
    }

    private function makeRecurring(array $attributes = []): int
    {
        return $this->tenant->run(function () use ($attributes) {
            $campaign = Campaign::factory()->active()->create(['slug' => 'clean-water']);

            return RecurringDonation::create(array_merge([
                'campaign_id' => $campaign->id,
                'amount' => 5000,
                'currency' => 'USD',
                'frequency' => 'monthly',
                'status' => RecurringDonation::STATUS_ACTIVE,
                'next_charge_at' => now()->subDay(),
                'manage_token' => RecurringDonation::generateToken(),
            ], $attributes))->id;
        });
    }

    public function test_a_monthly_public_donation_starts_a_recurring_plan(): void
    {
        $slug = $this->tenant->run(fn () => Campaign::factory()->active()->create([
            'slug' => 'appeal',
        ])->slug);

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '25',
            'frequency' => Donation::FREQUENCY_MONTHLY,
            'is_anonymous' => false,
            'name' => 'Ada',
            'email' => 'ada@example.com',
        ])->assertRedirect();

        $this->tenant->run(function () {
            $recurring = RecurringDonation::first();
            $this->assertNotNull($recurring);
            $this->assertSame(2500, $recurring->amount);
            $this->assertSame(RecurringDonation::STATUS_ACTIVE, $recurring->status);
            $this->assertNotNull($recurring->next_charge_at);
        });
    }

    public function test_the_processor_charges_due_plans_and_advances_the_schedule(): void
    {
        $id = $this->makeRecurring();

        $this->artisan('donations:process-recurring')->assertExitCode(0);

        $this->tenant->run(function () use ($id) {
            $recurring = RecurringDonation::find($id);
            // A donation was recorded and the schedule advanced ~1 month ahead.
            $this->assertSame(1, Donation::where('payment_method', 'recurring')->count());
            $this->assertTrue($recurring->next_charge_at->isFuture());
            $this->assertNotNull($recurring->last_charged_at);
        });
    }

    public function test_dunning_backs_off_then_cancels_after_the_max_attempts(): void
    {
        $id = $this->makeRecurring();

        $this->tenant->run(function () use ($id) {
            $recurring = RecurringDonation::find($id);

            $recurring->markFailed(now());
            $this->assertSame(1, $recurring->fresh()->failed_attempts);
            $this->assertSame(RecurringDonation::STATUS_ACTIVE, $recurring->fresh()->status);

            $recurring->fresh()->markFailed(now());
            $recurring->fresh()->markFailed(now());
            $this->assertSame(RecurringDonation::STATUS_CANCELLED, $recurring->fresh()->status);
        });
    }

    public function test_the_admin_dashboard_reports_mrr_and_lists_plans(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@recur.test');
        $this->makeRecurring(['amount' => 5000, 'frequency' => 'monthly']);

        $this->actingAs($owner)
            ->get($this->url('/recurring'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/recurring')
                ->where('stats.mrr', 5000)
                ->where('stats.active', 1)
                ->has('plans', 1)
            );
    }

    public function test_an_admin_can_pause_and_change_the_amount(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@recur.test');
        $id = $this->makeRecurring();

        $this->actingAs($admin)
            ->patch($this->url("/recurring/{$id}"), ['action' => 'set_amount', 'amount' => '75'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->patch($this->url("/recurring/{$id}"), ['action' => 'pause'])
            ->assertRedirect();

        $this->tenant->run(function () use ($id) {
            $recurring = RecurringDonation::find($id);
            $this->assertSame(7500, $recurring->amount);
            $this->assertSame(RecurringDonation::STATUS_PAUSED, $recurring->status);
            $this->assertNull($recurring->next_charge_at);
        });
    }

    public function test_a_member_cannot_manage_recurring_plans(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@recur.test');
        $id = $this->makeRecurring();

        $this->actingAs($member)
            ->patch($this->url("/recurring/{$id}"), ['action' => 'cancel'])
            ->assertForbidden();
    }

    public function test_a_donor_can_manage_their_gift_through_the_magic_link(): void
    {
        $id = $this->makeRecurring();
        $token = $this->tenant->run(fn () => RecurringDonation::find($id)->manage_token);

        $this->get($this->url("/give/{$token}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/recurring'));

        $this->patch($this->url("/give/{$token}"), ['action' => 'cancel'])
            ->assertRedirect();

        $this->tenant->run(fn () => $this->assertSame(
            RecurringDonation::STATUS_CANCELLED,
            RecurringDonation::find($id)->status,
        ));
    }
}
