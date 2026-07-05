<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\CampaignUpdate;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlanFeatures;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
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
            'name' => 'Test Co',
            'trial_ends_at' => now()->addDays(14), // keep the subscription gate open
        ]);
        $this->tenant->domains()->create(['domain' => 'test']);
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
        return 'http://test.'.Tenant::centralDomain().$path;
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

    public function test_an_admin_can_create_a_campaign_with_the_goal_stored_in_cents(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/campaigns'), [
                'title' => 'Clean Water',
                'summary' => 'Wells for schools',
                'story' => 'A longer story about the cause.',
                'goal_amount' => '2500.50', // dollars
                'currency' => 'usd',
                'status' => Campaign::STATUS_ACTIVE,
                'deadline' => null,
            ])
            ->assertRedirect($this->url('/campaigns'));

        $this->tenant->run(function () {
            $campaign = Campaign::where('title', 'Clean Water')->first();
            $this->assertNotNull($campaign);
            $this->assertSame(250050, $campaign->goal_amount); // cents
            $this->assertSame('USD', $campaign->currency);
            $this->assertSame('clean-water', $campaign->slug);
            $this->assertSame(Campaign::STATUS_ACTIVE, $campaign->status);
        });
    }

    public function test_slugs_are_made_unique_within_the_tenant(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $payload = [
            'title' => 'Save The Bees',
            'goal_amount' => '100',
            'currency' => 'USD',
            'status' => Campaign::STATUS_DRAFT,
        ];

        $this->actingAs($admin)->post($this->url('/campaigns'), $payload)->assertRedirect();
        $this->actingAs($admin)->post($this->url('/campaigns'), $payload)->assertRedirect();

        $this->tenant->run(function () {
            $slugs = Campaign::orderBy('id')->pluck('slug')->all();
            $this->assertSame(['save-the-bees', 'save-the-bees-2'], $slugs);
        });
    }

    public function test_a_member_cannot_create_a_campaign(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->post($this->url('/campaigns'), [
                'title' => 'Nope',
                'goal_amount' => '10',
                'currency' => 'USD',
                'status' => Campaign::STATUS_DRAFT,
            ])
            ->assertForbidden();

        $this->tenant->run(function () {
            $this->assertSame(0, Campaign::count());
        });
    }

    public function test_the_plan_campaign_limit_is_enforced(): void
    {
        $plan = Plan::create([
            'id' => 'capped',
            'name' => 'Capped',
            'price' => 0,
            'entitlements' => [
                'flags' => [],
                'limits' => [PlanFeatures::LIMIT_CAMPAIGNS => 1],
                'permissions' => [],
            ],
        ]);
        $this->tenant->update(['plan_id' => $plan->id]);

        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        // First campaign fits under the cap of 1.
        $this->actingAs($admin)
            ->post($this->url('/campaigns'), [
                'title' => 'First',
                'goal_amount' => '10',
                'currency' => 'USD',
                'status' => Campaign::STATUS_DRAFT,
            ])
            ->assertRedirect();

        // Second exceeds it and is rejected with a validation error.
        $this->actingAs($admin)
            ->from($this->url('/campaigns'))
            ->post($this->url('/campaigns'), [
                'title' => 'Second',
                'goal_amount' => '10',
                'currency' => 'USD',
                'status' => Campaign::STATUS_DRAFT,
            ])
            ->assertSessionHasErrors('title');

        $this->tenant->run(function () {
            $this->assertSame(1, Campaign::count());
        });
    }

    public function test_an_admin_can_update_a_campaign(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $id = $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Old',
            'goal_amount' => 10000,
            'status' => Campaign::STATUS_DRAFT,
        ])->id);

        $this->actingAs($admin)
            ->put($this->url("/campaigns/{$id}"), [
                'title' => 'New Title',
                'goal_amount' => '500',
                'currency' => 'USD',
                'status' => Campaign::STATUS_ACTIVE,
            ])
            ->assertRedirect($this->url('/campaigns'));

        $this->tenant->run(function () use ($id) {
            $campaign = Campaign::find($id);
            $this->assertSame('New Title', $campaign->title);
            $this->assertSame(50000, $campaign->goal_amount);
            $this->assertSame(Campaign::STATUS_ACTIVE, $campaign->status);
        });
    }

    public function test_an_admin_can_delete_a_campaign(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $id = $this->tenant->run(fn () => Campaign::factory()->create()->id);

        $this->actingAs($admin)
            ->delete($this->url("/campaigns/{$id}"))
            ->assertRedirect();

        $this->tenant->run(function () use ($id) {
            $this->assertNull(Campaign::find($id));
        });
    }

    public function test_an_admin_can_post_and_delete_a_campaign_update(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');
        $id = $this->tenant->run(fn () => Campaign::factory()->create()->id);

        $this->actingAs($admin)
            ->post($this->url("/campaigns/{$id}/updates"), [
                'title' => 'We hit 50%!',
                'body' => 'Thank you all so much.',
            ])
            ->assertRedirect();

        $updateId = $this->tenant->run(function () use ($id) {
            $update = CampaignUpdate::where('campaign_id', $id)->first();
            $this->assertNotNull($update);
            $this->assertSame('We hit 50%!', $update->title);

            return $update->id;
        });

        $this->actingAs($admin)
            ->delete($this->url("/campaigns/{$id}/updates/{$updateId}"))
            ->assertRedirect();

        $this->tenant->run(fn () => $this->assertSame(0, CampaignUpdate::count()));
    }

    public function test_an_admin_can_clone_a_campaign_into_a_fresh_draft(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $id = $this->tenant->run(fn () => Campaign::factory()->active()->create([
            'title' => 'Original',
            'slug' => 'original',
            'goal_amount' => 50000,
        ])->id);

        $this->actingAs($admin)
            ->post($this->url("/campaigns/{$id}/clone"))
            ->assertRedirect();

        $this->tenant->run(function () {
            $copy = Campaign::where('title', 'Original (copy)')->first();
            $this->assertNotNull($copy);
            $this->assertNotSame('original', $copy->slug);
            $this->assertSame(Campaign::STATUS_DRAFT, $copy->status);
            $this->assertSame(50000, $copy->goal_amount);
            $this->assertSame(2, Campaign::count());
        });
    }

    public function test_faq_and_schedule_are_saved_and_blank_faq_rows_dropped(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/campaigns'), [
                'title' => 'Water',
                'goal_amount' => '100',
                'currency' => 'USD',
                'status' => Campaign::STATUS_DRAFT,
                'scheduled_for' => now()->addDay()->format('Y-m-d\TH:i'),
                'faq' => [
                    ['question' => 'When?', 'answer' => 'Soon.'],
                    ['question' => '', 'answer' => ''],
                ],
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $campaign = Campaign::where('title', 'Water')->first();
            $this->assertCount(1, $campaign->faq);
            $this->assertSame('When?', $campaign->faq[0]['question']);
            $this->assertNotNull($campaign->scheduled_for);
        });
    }

    public function test_the_scheduler_publishes_due_draft_campaigns(): void
    {
        $id = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_DRAFT,
            'scheduled_for' => now()->subMinute(),
        ])->id);

        $this->artisan('campaigns:publish-scheduled')->assertExitCode(0);

        $this->tenant->run(function () use ($id) {
            $campaign = Campaign::find($id);
            $this->assertSame(Campaign::STATUS_ACTIVE, $campaign->status);
            $this->assertNull($campaign->scheduled_for);
        });
    }

    public function test_autosave_persists_without_leaving_the_editor(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');
        $id = $this->tenant->run(fn () => Campaign::factory()->create(['title' => 'Before'])->id);

        $this->actingAs($admin)
            ->from($this->url("/campaigns/{$id}/edit"))
            ->patch($this->url("/campaigns/{$id}/autosave"), [
                'title' => 'After',
                'goal_amount' => '200',
                'currency' => 'USD',
                'status' => Campaign::STATUS_DRAFT,
            ])
            ->assertRedirect($this->url("/campaigns/{$id}/edit"));

        $this->tenant->run(fn () => $this->assertSame('After', Campaign::find($id)->title));
    }
}
