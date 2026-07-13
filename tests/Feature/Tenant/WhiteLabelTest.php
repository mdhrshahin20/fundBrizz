<?php

namespace Tests\Feature\Tenant;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WhiteLabelTest extends TestCase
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

    /**
     * @param  array<string, bool>  $flags
     */
    private function tenantWithFlags(array $flags): Tenant
    {
        $plan = Plan::create([
            'id' => 'wl-plan-'.md5(json_encode($flags)),
            'name' => 'WL Plan',
            'price' => 1000,
            'entitlements' => ['flags' => $flags],
        ]);

        $tenant = Tenant::create([
            'name' => 'Test Co',
            'plan_id' => $plan->id,
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => 'test']);

        return $tenant;
    }

    private function admin(Tenant $tenant): User
    {
        return $tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function url(string $path): string
    {
        return 'http://test.'.Tenant::centralDomain().$path;
    }

    public function test_white_label_settings_apply_only_when_the_plan_allows(): void
    {
        $tenant = $this->tenantWithFlags([PlanFeatures::WHITE_LABEL => true]);
        $tenant->forceFill([
            'white_label_hide_credit' => true,
            'white_label_support_email' => 'help@testco.org',
            'white_label_footer_note' => 'Registered charity no. 42.',
        ])->save();

        $wl = $tenant->whiteLabel();

        $this->assertTrue($wl['enabled']);
        $this->assertFalse($wl['show_platform_credit']);
        $this->assertSame('help@testco.org', $wl['support_email']);
        $this->assertSame('Registered charity no. 42.', $wl['footer_note']);
    }

    public function test_white_label_overrides_are_ignored_without_the_plan_feature(): void
    {
        $tenant = $this->tenantWithFlags([PlanFeatures::WHITE_LABEL => false]);
        $tenant->forceFill([
            'white_label_hide_credit' => true,
            'white_label_support_email' => 'help@testco.org',
        ])->save();

        $wl = $tenant->whiteLabel();

        $this->assertFalse($wl['enabled']);
        // Credit is always shown and custom fields are suppressed on lower plans.
        $this->assertTrue($wl['show_platform_credit']);
        $this->assertNull($wl['support_email']);
    }

    public function test_an_admin_can_save_white_label_settings(): void
    {
        $tenant = $this->tenantWithFlags([PlanFeatures::WHITE_LABEL => true]);
        $admin = $this->admin($tenant);

        $this->actingAs($admin)
            ->put($this->url('/white-label'), [
                'hide_platform_credit' => true,
                'support_email' => 'donate@testco.org',
                'footer_note' => 'Thank you for your support.',
            ])
            ->assertRedirect();

        $tenant->refresh();
        $this->assertTrue((bool) $tenant->white_label_hide_credit);
        $this->assertSame('donate@testco.org', $tenant->white_label_support_email);
    }

    public function test_the_white_label_page_renders_with_the_plan_gate_state(): void
    {
        $tenant = $this->tenantWithFlags([PlanFeatures::WHITE_LABEL => false]);
        $admin = $this->admin($tenant);

        $this->actingAs($admin)
            ->get($this->url('/white-label'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/white-label')
                ->where('planAllows', false)
                ->where('canManage', true)
                ->has('settings'));
    }
}
