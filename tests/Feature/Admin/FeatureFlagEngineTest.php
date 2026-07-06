<?php

namespace Tests\Feature\Admin;

use App\Models\FeatureFlag;
use App\Models\User;
use App\Support\FeatureFlags;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The runtime feature-flag engine: resolution logic + super-admin management.
 */
class FeatureFlagEngineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
        FeatureFlags::flushCache();
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    public function test_on_and_off_resolve_globally(): void
    {
        $on = new FeatureFlag(['status' => FeatureFlag::STATUS_ON, 'is_active' => true]);
        $off = new FeatureFlag(['status' => FeatureFlag::STATUS_OFF, 'is_active' => true]);

        $this->assertTrue($on->isEnabledFor('tenant-1'));
        $this->assertFalse($off->isEnabledFor('tenant-1'));
    }

    public function test_the_kill_switch_forces_a_flag_off(): void
    {
        $flag = new FeatureFlag(['status' => FeatureFlag::STATUS_ON, 'is_active' => false]);

        $this->assertFalse($flag->isEnabledFor('tenant-1'));
    }

    public function test_per_workspace_targeting_overrides_status(): void
    {
        $flag = new FeatureFlag([
            'key' => 'beta',
            'status' => FeatureFlag::STATUS_OFF,
            'is_active' => true,
            'enabled_tenants' => ['vip'],
            'disabled_tenants' => ['banned'],
        ]);

        $this->assertTrue($flag->isEnabledFor('vip'));   // force-on beats OFF
        $this->assertFalse($flag->isEnabledFor('other')); // still off for the rest

        $on = new FeatureFlag([
            'key' => 'beta',
            'status' => FeatureFlag::STATUS_ON,
            'is_active' => true,
            'disabled_tenants' => ['banned'],
        ]);
        $this->assertFalse($on->isEnabledFor('banned')); // force-off beats ON
    }

    public function test_partial_rollout_is_deterministic_and_bounded(): void
    {
        $none = new FeatureFlag(['key' => 'f', 'status' => FeatureFlag::STATUS_PARTIAL, 'rollout_percentage' => 0, 'is_active' => true]);
        $all = new FeatureFlag(['key' => 'f', 'status' => FeatureFlag::STATUS_PARTIAL, 'rollout_percentage' => 100, 'is_active' => true]);

        $this->assertFalse($none->isEnabledFor('tenant-1'));
        $this->assertTrue($all->isEnabledFor('tenant-1'));

        $half = new FeatureFlag(['key' => 'f', 'status' => FeatureFlag::STATUS_PARTIAL, 'rollout_percentage' => 50, 'is_active' => true]);
        $this->assertSame($half->isEnabledFor('tenant-1'), $half->isEnabledFor('tenant-1')); // stable
    }

    public function test_the_engine_resolves_a_flag_by_key(): void
    {
        FeatureFlag::create(['key' => 'new_ui', 'name' => 'New UI', 'status' => FeatureFlag::STATUS_ON, 'is_active' => true]);
        FeatureFlags::flushCache();

        $this->assertTrue(FeatureFlags::enabled('new_ui', 'tenant-1'));
        $this->assertFalse(FeatureFlags::enabled('missing', 'tenant-1'));
        $this->assertArrayHasKey('new_ui', FeatureFlags::map('tenant-1'));
    }

    public function test_a_super_admin_can_create_a_flag(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/features', [
                'name' => 'New Donation Form',
                'description' => 'Redesigned flow.',
                'status' => FeatureFlag::STATUS_PARTIAL,
                'rollout_percentage' => 25,
            ])
            ->assertRedirect();

        $flag = FeatureFlag::query()->firstWhere('key', 'new_donation_form');
        $this->assertNotNull($flag);
        $this->assertSame(FeatureFlag::STATUS_PARTIAL, $flag->status);
        $this->assertSame(25, $flag->rollout_percentage);
    }

    public function test_a_super_admin_can_update_targeting_and_kill_switch(): void
    {
        $flag = FeatureFlag::create(['key' => 'beta', 'name' => 'Beta', 'status' => FeatureFlag::STATUS_ON, 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->put("/admin/features/{$flag->id}", [
                'name' => 'Beta',
                'status' => FeatureFlag::STATUS_PARTIAL,
                'rollout_percentage' => 60,
                'enabled_tenants' => ['vip'],
                'disabled_tenants' => [],
                'is_active' => false,
            ])
            ->assertRedirect();

        $flag->refresh();
        $this->assertFalse($flag->is_active);
        $this->assertSame(60, $flag->rollout_percentage);
        $this->assertSame(['vip'], $flag->enabled_tenants);
    }

    public function test_a_super_admin_can_delete_a_flag(): void
    {
        $flag = FeatureFlag::create(['key' => 'temp', 'name' => 'Temp', 'status' => FeatureFlag::STATUS_OFF, 'is_active' => true]);

        $this->actingAs($this->superAdmin())
            ->delete("/admin/features/{$flag->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('feature_flags', ['key' => 'temp']);
    }

    public function test_the_features_screen_still_renders(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/features')
            ->assertOk();
    }
}
