<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        // A brand-new org — NOT onboarded.
        $this->tenant = Tenant::create([
            'name' => 'New Org',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'newco']);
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
        return 'http://newco.'.Tenant::centralDomain().$path;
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

    public function test_a_new_org_owner_is_redirected_from_the_dashboard_to_onboarding(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@newco.test');

        $this->actingAs($owner)
            ->get($this->url('/dashboard'))
            ->assertRedirect($this->url('/onboarding'));
    }

    public function test_the_onboarding_wizard_renders(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@newco.test');

        $this->actingAs($owner)
            ->get($this->url('/onboarding'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('onboarding')
                ->where('organization.name', 'New Org')
            );
    }

    public function test_completing_onboarding_saves_settings_and_marks_the_org_onboarded(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@newco.test');

        $this->actingAs($owner)
            ->post($this->url('/onboarding'), [
                'org_type' => 'charity',
                'team_size' => '2_5',
                'expected_raise' => '10k_100k',
                'referral_source' => 'google',
                'name' => 'New Org Intl',
                'tagline' => 'Doing good',
                'primary_color' => '#2563EB',
                'logo_url' => 'https://example.com/l.png',
                'currency' => 'BDT',
                'timezone' => 'Asia/Dhaka',
                'country' => 'BD',
                'language' => 'bn',
            ])
            ->assertRedirect($this->url('/getting-started'));

        $this->tenant->refresh();
        $this->assertTrue($this->tenant->isOnboarded());
        $this->assertSame('New Org Intl', $this->tenant->name);
        $this->assertSame('#2563eb', $this->tenant->primaryColor());
        $this->assertSame('BDT', $this->tenant->currency);
        $this->assertSame('Asia/Dhaka', $this->tenant->timezone);
        // Business-discovery answers are persisted.
        $this->assertSame('charity', $this->tenant->org_type);
        $this->assertSame('2_5', $this->tenant->team_size);
        $this->assertSame('10k_100k', $this->tenant->expected_raise);
        $this->assertSame('google', $this->tenant->referral_source);
        $this->assertSame('BD', $this->tenant->country);
        $this->assertSame('bn', $this->tenant->language);
    }

    public function test_business_discovery_answers_are_required(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner2@newco.test');

        $this->actingAs($owner)
            ->from($this->url('/onboarding'))
            ->post($this->url('/onboarding'), [
                'name' => 'No Discovery',
                'primary_color' => '#2563EB',
                'currency' => 'USD',
                'timezone' => 'UTC',
            ])
            ->assertSessionHasErrors(['org_type', 'team_size', 'expected_raise']);
    }

    public function test_an_onboarded_org_is_not_redirected_to_onboarding(): void
    {
        $this->tenant->markOnboarded();
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@newco.test');

        // The wizard itself bounces back to the dashboard once onboarded.
        $this->actingAs($owner)
            ->get($this->url('/onboarding'))
            ->assertRedirect($this->url('/dashboard'));
    }

    public function test_a_member_is_not_forced_through_onboarding(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@newco.test');

        // Members can't configure the org, so they aren't redirected to the wizard
        // and can't access it directly.
        $this->actingAs($member)
            ->get($this->url('/dashboard'))
            ->assertOk();

        $this->actingAs($member)
            ->get($this->url('/onboarding'))
            ->assertForbidden();
    }
}
