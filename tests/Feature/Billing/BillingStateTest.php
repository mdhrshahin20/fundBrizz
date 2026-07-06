<?php

namespace Tests\Feature\Billing;

use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\Billing\BillingState;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The canonical billing-state resolver: every lifecycle state and the operations
 * it permits.
 */
class BillingStateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function tenant(array $attributes = []): Tenant
    {
        return Tenant::create(array_merge([
            'name' => 'State Co',
            'trial_ends_at' => now()->addDays(10),
        ], $attributes));
    }

    private function subscribe(Tenant $tenant, string $status, ?CarbonInterface $endsAt = null): void
    {
        Subscription::create([
            'tenant_id' => $tenant->id,
            'type' => 'default',
            'stripe_id' => 'sub_'.$tenant->id,
            'stripe_status' => $status,
            'stripe_price' => 'price_x',
            'ends_at' => $endsAt,
        ]);
    }

    public function test_a_suspended_workspace_is_suspended_regardless_of_subscription(): void
    {
        $tenant = $this->tenant(['suspended_at' => now()]);
        $this->subscribe($tenant, 'active');

        $this->assertSame(BillingState::SUSPENDED, BillingState::resolve($tenant));
    }

    public function test_an_active_subscription_is_active(): void
    {
        $tenant = $this->tenant();
        $this->subscribe($tenant, 'active');

        $this->assertSame(BillingState::ACTIVE, BillingState::resolve($tenant));
    }

    public function test_a_failed_payment_is_past_due(): void
    {
        $tenant = $this->tenant();
        $this->subscribe($tenant, 'past_due');

        $this->assertSame(BillingState::PAST_DUE, BillingState::resolve($tenant));
    }

    public function test_a_cancelled_but_still_running_subscription_is_grace_period(): void
    {
        $tenant = $this->tenant();
        $this->subscribe($tenant, 'active', now()->addDays(5));

        $this->assertSame(BillingState::GRACE_PERIOD, BillingState::resolve($tenant));
    }

    public function test_an_ended_subscription_is_canceled(): void
    {
        $tenant = $this->tenant(['trial_ends_at' => null]);
        $this->subscribe($tenant, 'canceled', now()->subDay());

        $this->assertSame(BillingState::CANCELED, BillingState::resolve($tenant));
    }

    public function test_no_subscription_within_the_trial_window_is_trial(): void
    {
        $tenant = $this->tenant(['trial_ends_at' => now()->addDays(3)]);

        $this->assertSame(BillingState::TRIAL, BillingState::resolve($tenant));
    }

    public function test_a_lapsed_trial_with_no_subscription_is_expired(): void
    {
        $tenant = $this->tenant(['trial_ends_at' => now()->subDay()]);

        $this->assertSame(BillingState::EXPIRED, BillingState::resolve($tenant));
    }

    public function test_operations_are_scoped_to_the_state(): void
    {
        $active = BillingState::operations(BillingState::ACTIVE);
        $this->assertTrue($active['pause']);
        $this->assertTrue($active['cancel']);
        $this->assertFalse($active['retry']);

        $pastDue = BillingState::operations(BillingState::PAST_DUE);
        $this->assertTrue($pastDue['retry']);
        $this->assertFalse($pastDue['pause']);

        $grace = BillingState::operations(BillingState::GRACE_PERIOD);
        $this->assertTrue($grace['resume']);
    }
}
