<?php

namespace Tests\Feature\Admin;

use App\Models\ApiKey;
use App\Models\Campaign;
use App\Models\Coupon;
use App\Models\Paddle\Subscription;
use App\Models\Plan;
use App\Models\PlatformInvoice;
use App\Models\PlatformRole;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Models\User;
use App\Models\WebhookEndpoint;
use App\Support\Billing\BillingCredentials;
use App\Support\Billing\PlanProvisioner;
use App\Support\Billing\PlatformInvoiceRecorder;
use App\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PlatformModulesTest extends TestCase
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
        Cache::flush();
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    private function staff(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['platform_role' => $role])->save();

        return $user;
    }

    public function test_all_platform_module_screens_render(): void
    {
        $admin = $this->superAdmin();

        $screens = [
            '/admin/settings' => 'admin/settings',
            '/admin/audit' => 'admin/audit',
            '/admin/coupons' => 'admin/coupons',
            '/admin/invoices' => 'admin/invoices',
            '/admin/features' => 'admin/features',
            '/admin/webhooks' => 'admin/webhooks',
            '/admin/api-keys' => 'admin/api-keys',
            '/admin/system' => 'admin/system',
        ];

        foreach ($screens as $url => $component) {
            $this->actingAs($admin)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->component($component));
        }
    }

    public function test_updating_settings_persists_and_writes_an_audit_log(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->put('/admin/settings', [
                'platform_name' => 'Acme SaaS',
                'support_email' => 'help@acme.test',
                'default_currency' => 'EUR',
                'default_timezone' => 'Europe/London',
                'default_trial_days' => '30',
                'invoice_prefix' => 'ACME',
                'maintenance_mode' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('Acme SaaS', PlatformSettings::get('platform_name'));
        $this->assertSame('eur', PlatformSettings::get('default_currency'));
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'settings.updated',
            'module' => 'settings',
        ]);
    }

    public function test_maintenance_mode_blocks_tenants_but_not_super_admins(): void
    {
        // Create the super-admin in the central context up front.
        $admin = $this->superAdmin();

        $tenant = Tenant::create([
            'name' => 'Acme',
            'trial_ends_at' => now()->addDays(7),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $tenant->domains()->create(['domain' => 'acme']);
        $tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'slug' => 'appeal',
        ]));

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        PlatformSettings::put(['maintenance_mode' => '1']);

        // A public visitor hits the maintenance page.
        $this->get('http://acme.'.Tenant::centralDomain().'/c/appeal')
            ->assertStatus(503);

        // A super-admin passes through.
        $this->actingAs($admin)
            ->get('http://acme.'.Tenant::centralDomain().'/c/appeal')
            ->assertOk();
    }

    public function test_a_coupon_can_be_created(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/admin/coupons', [
                'code' => 'welcome50',
                'type' => Coupon::TYPE_PERCENTAGE,
                'value' => 50,
            ])
            ->assertRedirect();

        $coupon = Coupon::query()->first();
        $this->assertNotNull($coupon);
        $this->assertSame('WELCOME50', $coupon->code);
        $this->assertTrue($coupon->isRedeemable());
        $this->assertSame('50% off', $coupon->label());
    }

    public function test_a_lifetime_discount_coupon_with_a_minimum_is_created(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/coupons', [
                'code' => 'lifetime30',
                'type' => Coupon::TYPE_LIFETIME_DISCOUNT,
                'value' => 30,
                'min_amount' => 20, // dollars
            ])
            ->assertRedirect();

        $coupon = Coupon::query()->firstWhere('code', 'LIFETIME30');
        $this->assertNotNull($coupon);
        $this->assertSame(Coupon::DURATION_FOREVER, $coupon->duration);
        $this->assertSame(2000, $coupon->min_amount); // dollars -> cents
        $this->assertTrue($coupon->isForever());
        $this->assertSame('30% off forever', $coupon->label());
    }

    public function test_an_api_key_is_minted_and_shown_once(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/admin/api-keys', ['name' => 'Zapier'])
            ->assertRedirect()
            ->assertSessionHas('new_api_key');

        $this->assertSame(1, ApiKey::query()->count());
        // Only the hash is stored, never the plaintext.
        $this->assertNull(ApiKey::query()->first()->getAttribute('token'));
    }

    public function test_a_webhook_endpoint_can_be_registered(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/admin/webhooks', [
                'url' => 'https://example.com/hook',
                'events' => ['subscription.created', 'invoice.paid'],
            ])
            ->assertRedirect();

        $endpoint = WebhookEndpoint::query()->first();
        $this->assertNotNull($endpoint);
        $this->assertStringStartsWith('whsec_', $endpoint->secret);
        $this->assertContains('invoice.paid', $endpoint->events);
    }

    public function test_notifications_and_roles_screens_render(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get('/admin/notifications')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/notifications')->has('notifications'));

        $this->actingAs($admin)->get('/admin/roles')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/roles')->has('roles'));
    }

    public function test_the_staff_screen_lists_operators(): void
    {
        $admin = $this->superAdmin();
        $this->staff('finance');

        $this->actingAs($admin)->get('/admin/staff')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('admin/staff')
                ->has('roles')
                ->has('staff', 2));
    }

    public function test_a_new_operator_can_be_invited(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/staff', [
                'name' => 'Casey Ops',
                'email' => 'casey@example.com',
                'role' => 'finance',
            ])
            ->assertRedirect()
            ->assertSessionHas('new_staff_password');

        $user = User::query()->firstWhere('email', 'casey@example.com');
        $this->assertNotNull($user);
        $this->assertSame('finance', $user->platformRole());
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_inviting_with_a_full_access_role_grants_super_admin(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/staff', [
                'name' => 'Owner Two',
                'email' => 'owner2@example.com',
                'role' => 'owner',
            ])
            ->assertRedirect();

        $this->assertTrue(User::query()->firstWhere('email', 'owner2@example.com')->isSuperAdmin());
    }

    public function test_an_operators_access_level_can_be_changed(): void
    {
        $staff = $this->staff('support');

        $this->actingAs($this->superAdmin())
            ->put("/admin/staff/{$staff->id}", ['role' => 'finance'])
            ->assertRedirect();

        $this->assertSame('finance', $staff->fresh()->platformRole());
    }

    public function test_revoking_an_operator_strips_platform_access(): void
    {
        $staff = $this->staff('finance');

        $this->actingAs($this->superAdmin())
            ->delete("/admin/staff/{$staff->id}")
            ->assertRedirect();

        $fresh = $staff->fresh();
        $this->assertNull($fresh->getAttribute('platform_role'));
        $this->assertFalse($fresh->isSuperAdmin());
        $this->assertFalse($fresh->isPlatformStaff());
    }

    public function test_an_operator_cannot_revoke_their_own_access(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->delete("/admin/staff/{$admin->id}")
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_a_custom_role_can_be_created(): void
    {
        $this->actingAs($this->superAdmin())
            ->post('/admin/roles', [
                'label' => 'Marketing',
                'permissions' => ['Analytics', 'Customers'],
            ])
            ->assertRedirect();

        $role = PlatformRole::query()->firstWhere('name', 'marketing');
        $this->assertNotNull($role);
        $this->assertFalse($role->is_system);
        $this->assertEqualsCanonicalizing(['Analytics', 'Customers'], $role->permissions);
    }

    public function test_editing_a_role_permission_changes_enforcement(): void
    {
        $admin = $this->superAdmin();

        $role = PlatformRole::query()->create([
            'name' => 'marketing',
            'label' => 'Marketing',
            'permissions' => ['Analytics'],
            'is_system' => false,
        ]);
        $staff = $this->staff('marketing');

        // Marketing has Analytics only → Billing is off-limits.
        $this->actingAs($staff)->get('/admin/billing')->assertForbidden();

        // Grant Billing → access opens up.
        $this->actingAs($admin)
            ->put("/admin/roles/{$role->id}", ['permissions' => ['Analytics', 'Billing']])
            ->assertRedirect();

        $this->actingAs($staff)->get('/admin/billing')->assertOk();
    }

    public function test_a_built_in_locked_role_cannot_be_edited(): void
    {
        $superRole = PlatformRole::query()->firstWhere('name', 'super_admin');

        $this->actingAs($this->superAdmin())
            ->put("/admin/roles/{$superRole->id}", ['permissions' => []])
            ->assertForbidden();
    }

    public function test_deleting_a_custom_role_unassigns_its_operators(): void
    {
        $role = PlatformRole::query()->create([
            'name' => 'temp',
            'label' => 'Temp',
            'permissions' => ['Analytics'],
            'is_system' => false,
        ]);
        $staff = $this->staff('temp');

        $this->actingAs($this->superAdmin())
            ->delete("/admin/roles/{$role->id}")
            ->assertRedirect();

        $this->assertDatabaseMissing('platform_roles', ['name' => 'temp']);
        $this->assertNull($staff->fresh()->getAttribute('platform_role'));
    }

    public function test_a_built_in_role_cannot_be_deleted(): void
    {
        $financeRole = PlatformRole::query()->firstWhere('name', 'finance');

        $this->actingAs($this->superAdmin())
            ->delete("/admin/roles/{$financeRole->id}")
            ->assertForbidden();
    }

    public function test_resetting_a_trial_reactivates_the_workspace(): void
    {
        $admin = $this->superAdmin();

        PlatformSettings::put(['default_trial_days' => '21']);

        $tenant = Tenant::create([
            'name' => 'Lapsed Co',
            'trial_ends_at' => now()->subDays(3),
            'suspended_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post("/admin/tenants/{$tenant->id}/reset-trial")
            ->assertRedirect();

        $tenant->refresh();
        $this->assertNull($tenant->suspended_at);
        $this->assertTrue($tenant->trial_ends_at->greaterThan(now()->addDays(20)));
    }

    public function test_the_trial_sweep_suspends_expired_trials(): void
    {
        $expired = Tenant::create(['name' => 'Expired', 'trial_ends_at' => now()->subDay()]);
        $active = Tenant::create(['name' => 'Active', 'trial_ends_at' => now()->addDays(5)]);

        $this->artisan('trials:process')->assertSuccessful();

        $this->assertNotNull($expired->fresh()->suspended_at);
        $this->assertNull($active->fresh()->suspended_at);
    }

    public function test_a_finance_operator_sees_only_billing_sections(): void
    {
        $finance = $this->staff('finance');

        // Allowed: the operator home, billing and invoices.
        $this->actingAs($finance)->get('/admin')->assertOk();
        $this->actingAs($finance)->get('/admin/billing')->assertOk();
        $this->actingAs($finance)->get('/admin/invoices')->assertOk();

        // Forbidden: settings and coupons are outside the finance role.
        $this->actingAs($finance)->get('/admin/settings')->assertForbidden();
        $this->actingAs($finance)->get('/admin/coupons')->assertForbidden();
    }

    public function test_a_support_operator_sees_customers_and_logs_only(): void
    {
        $support = $this->staff('support');

        $this->actingAs($support)->get('/admin/tenants')->assertOk();
        $this->actingAs($support)->get('/admin/audit')->assertOk();

        $this->actingAs($support)->get('/admin/billing')->assertForbidden();
        $this->actingAs($support)->get('/admin/settings')->assertForbidden();
    }

    public function test_a_platform_operator_is_sent_to_the_admin_panel(): void
    {
        $this->actingAs($this->staff('finance'))
            ->get('/dashboard')
            ->assertRedirect('/admin');
    }

    public function test_a_regular_central_user_cannot_reach_the_platform_panel(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_a_tax_rate_can_be_configured_and_computes_tax(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/admin/taxes', [
                'name' => 'UK VAT',
                'country' => 'gb',
                'type' => TaxRate::TYPE_VAT,
                'percent' => '20',
            ])
            ->assertRedirect();

        $rate = TaxRate::query()->first();
        $this->assertNotNull($rate);
        $this->assertSame('GB', $rate->country);
        $this->assertSame(2000, $rate->rate_bps);
        $this->assertSame(2000, $rate->taxOn(10000));   // 20% of $100.00
        $this->assertSame(20.0, $rate->percent());
    }

    public function test_a_reverse_charge_rate_collects_no_tax(): void
    {
        $rate = TaxRate::query()->create([
            'name' => 'EU reverse charge',
            'type' => TaxRate::TYPE_VAT,
            'rate_bps' => 2000,
            'reverse_charge' => true,
            'is_active' => true,
        ]);

        $this->assertSame(0, $rate->taxOn(10000));
    }

    public function test_finance_can_access_taxes_but_support_cannot(): void
    {
        $this->actingAs($this->staff('finance'))->get('/admin/taxes')->assertOk();
        $this->actingAs($this->staff('support'))->get('/admin/taxes')->assertForbidden();
    }

    public function test_the_billing_gateway_screen_renders(): void
    {
        $this->actingAs($this->superAdmin())
            ->get('/admin/billing-gateway')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('admin/billing-gateway'));
    }

    public function test_saving_the_billing_gateway_stores_keys_and_selects_the_provider(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->put('/admin/billing-gateway', [
                'provider' => 'paddle',
                'stripe_key' => 'pk_test_123',
                'stripe_secret' => 'sk_test_secret',
                'stripe_webhook_secret' => 'whsec_test',
                'paddle_seller_id' => '12345',
                'paddle_client_side_token' => 'live_token',
                'paddle_api_key' => 'pdl_test_key',
                'paddle_webhook_secret' => 'pdl_whsecret',
                'paddle_sandbox' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('paddle', PlatformSettings::get('billing_provider'));
        $this->assertSame('pk_test_123', PlatformSettings::get('stripe_key'));
        $this->assertSame('12345', PlatformSettings::get('paddle_seller_id'));

        // Secrets are encrypted at rest, then decrypted into Cashier's config.
        $this->assertNotSame('sk_test_secret', PlatformSettings::get('stripe_secret'));
        BillingCredentials::apply();
        $this->assertSame('sk_test_secret', config('cashier.secret'));
        $this->assertSame('pdl_test_key', config('cashier.api_key'));
        $this->assertSame('12345', config('cashier.seller_id'));
        $this->assertTrue((bool) config('cashier.sandbox'));
    }

    public function test_cashier_paddle_tables_are_prefixed_and_coexist_with_stripe(): void
    {
        // Paddle's tables are prefixed so they never collide with the Stripe
        // Cashier subscriptions table.
        $this->assertTrue(Schema::hasTable('paddle_subscriptions'));
        $this->assertTrue(Schema::hasTable('paddle_transactions'));
        $this->assertTrue(Schema::hasTable('subscriptions')); // Stripe's, intact
    }

    public function test_a_tenant_exposes_both_stripe_and_paddle_subscriptions(): void
    {
        $tenant = Tenant::create(['name' => 'Billed Co', 'trial_ends_at' => now()->addDays(7)]);

        // A Cashier Paddle subscription attached to the tenant (prefixed table).
        Subscription::create([
            'billable_type' => $tenant->getMorphClass(),
            'billable_id' => $tenant->getKey(),
            'type' => 'default',
            'paddle_id' => 'sub_paddle_1',
            'status' => 'active',
        ]);

        $this->assertSame(1, $tenant->paddleSubscriptions()->count());
        $this->assertSame(0, $tenant->subscriptions()->count()); // Stripe side untouched
        $this->assertInstanceOf(Subscription::class, $tenant->paddleSubscriptions()->first());
    }

    public function test_both_billing_webhook_routes_are_registered_without_collision(): void
    {
        $routes = app('router')->getRoutes();

        $this->assertNotNull($routes->getByName('cashier.webhook'));   // Stripe
        $this->assertNotNull($routes->getByName('paddle.webhook'));    // Paddle
        $this->assertSame('stripe/webhook', $routes->getByName('cashier.webhook')->uri());
        $this->assertSame('paddle/webhook', $routes->getByName('paddle.webhook')->uri());
    }

    public function test_a_plan_needs_no_manual_gateway_price_id(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin)
            ->post('/admin/plans', [
                'name' => 'Growth',
                'price' => 49,
                'currency' => 'usd',
                'interval' => 'month',
                'trial_days' => 14,
                'sort_order' => 1,
                'is_active' => true,
                'features' => [],
                'flags' => [],
                'limits' => [],
                'permissions' => [],
            ])
            ->assertRedirect();

        $plan = Plan::query()->firstWhere('name', 'Growth');
        $this->assertNotNull($plan);
        // No price id was entered; it will be auto-provisioned on first checkout.
        $this->assertNull($plan->stripe_price_id);
        $this->assertSame(4900, $plan->price);
    }

    public function test_a_provisioned_price_is_cached_and_reused(): void
    {
        $plan = Plan::query()->create([
            'id' => 'growth',
            'name' => 'Growth',
            'price' => 4900,
            'currency' => 'usd',
            'interval' => 'month',
            'stripe_price_id' => 'price_cached',
            'stripe_product_id' => 'prod_1',
            'is_active' => true,
            'sort_order' => 1,
            'trial_days' => 0,
        ]);

        // Already provisioned → returns the cached id without any API call.
        $this->assertSame('price_cached', app(PlanProvisioner::class)->stripePriceId($plan));
    }

    public function test_changing_a_plan_price_resets_the_cached_gateway_ids(): void
    {
        $admin = $this->superAdmin();

        $plan = Plan::query()->create([
            'id' => 'growth',
            'name' => 'Growth',
            'price' => 4900,
            'currency' => 'usd',
            'interval' => 'month',
            'stripe_price_id' => 'price_old',
            'stripe_product_id' => 'prod_1',
            'is_active' => true,
            'sort_order' => 1,
            'trial_days' => 0,
        ]);

        $this->actingAs($admin)
            ->put("/admin/plans/{$plan->id}", [
                'name' => 'Growth',
                'price' => 59,      // changed
                'currency' => 'usd',
                'interval' => 'month',
                'trial_days' => 0,
                'sort_order' => 1,
                'is_active' => true,
                'features' => [],
                'flags' => [],
                'limits' => [],
                'permissions' => [],
            ])
            ->assertRedirect();

        $plan->refresh();
        $this->assertSame(5900, $plan->price);
        $this->assertNull($plan->stripe_price_id);          // reset for re-provision
        $this->assertSame('prod_1', $plan->stripe_product_id); // product reused
    }

    public function test_a_stripe_invoice_is_recorded_into_the_platform_ledger(): void
    {
        $plan = Plan::query()->create([
            'id' => 'growth',
            'name' => 'Growth',
            'price' => 4900,
            'currency' => 'usd',
            'interval' => 'month',
            'stripe_price_id' => 'price_x',
            'is_active' => true,
            'sort_order' => 1,
            'trial_days' => 0,
        ]);

        $stripeInvoice = [
            'id' => 'in_123',
            'status' => 'paid',
            'currency' => 'usd',
            'subtotal' => 4900,
            'total' => 4900,
            'tax' => 0,
            'lines' => ['data' => [['price' => ['id' => 'price_x']]]],
            'metadata' => ['tenant_id' => 'tenant-1'],
        ];

        $recorder = app(PlatformInvoiceRecorder::class);
        $recorder->record($stripeInvoice, true);

        $this->assertDatabaseHas('platform_invoices', [
            'stripe_invoice_id' => 'in_123',
            'status' => 'paid',
            'total' => 4900,
            'plan_id' => $plan->id,
            'tenant_id' => 'tenant-1',
        ]);

        // Re-recording is idempotent and keeps the original invoice number.
        $number = PlatformInvoice::query()->first()->number;
        $recorder->record($stripeInvoice, true);

        $this->assertSame(1, PlatformInvoice::query()->count());
        $this->assertSame($number, PlatformInvoice::query()->first()->number);
    }

    public function test_non_super_admins_cannot_reach_platform_modules(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/admin/settings')
            ->assertForbidden();
    }
}
