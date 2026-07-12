<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\P2PPage;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PeerToPeerTest extends TestCase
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

    private function makeCampaign(): string
    {
        return $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ])->slug);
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

    /**
     * @return array{0: int, 1: int, 2: string}
     */
    private function makePage(string $campaignSlug, string $fundraiser = 'Sam'): array
    {
        return $this->tenant->run(function () use ($campaignSlug, $fundraiser): array {
            $campaign = Campaign::where('slug', $campaignSlug)->firstOrFail();
            $page = P2PPage::factory()->create([
                'campaign_id' => $campaign->id,
                'fundraiser_name' => $fundraiser,
            ]);

            return [$campaign->id, $page->id, $page->slug];
        });
    }

    public function test_the_start_a_page_form_renders(): void
    {
        $slug = $this->makeCampaign();

        $this->get($this->url("/c/{$slug}/start"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/p2p-start')
                ->where('campaign.slug', 'clean-water'));
    }

    public function test_a_supporter_can_start_a_page(): void
    {
        $slug = $this->makeCampaign();

        $this->post($this->url("/c/{$slug}/start"), [
            'fundraiser_name' => 'Sam Rivera',
            'fundraiser_email' => 'sam@example.com',
            'title' => 'Sam runs for water',
            'goal_amount' => '500',
            'story' => 'Join me!',
        ])->assertRedirect();

        $this->tenant->run(function (): void {
            $page = P2PPage::first();
            $this->assertNotNull($page);
            $this->assertSame('Sam Rivera', $page->fundraiser_name);
            $this->assertSame(50000, $page->goal_amount);
            $this->assertNotEmpty($page->manage_token);
        });
    }

    public function test_the_p2p_page_renders_publicly(): void
    {
        $slug = $this->makeCampaign();
        [, , $pageSlug] = $this->makePage($slug);

        $this->get($this->url("/p/{$pageSlug}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/p2p')
                ->where('page.fundraiser_name', 'Sam')
                ->has('donateUrl'));
    }

    public function test_a_gift_through_a_page_is_attributed_and_rolls_up(): void
    {
        $slug = $this->makeCampaign();
        [$campaignId, $pageId, $pageSlug] = $this->makePage($slug);

        // First-touch: arrive via the P2P link, then donate.
        $this->get($this->url("/c/{$slug}?p2p={$pageSlug}"))->assertOk();
        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '40',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->assertRedirectContains('/thank-you/');

        $this->tenant->run(function () use ($campaignId, $pageId): void {
            $donation = Donation::first();
            $this->assertSame($pageId, $donation->p2p_page_id);
            $this->assertSame(Donation::STATUS_COMPLETED, $donation->status);

            // Rolls up to both the page and the parent campaign.
            $this->assertSame(4000, P2PPage::find($pageId)->raisedAmount());
            $this->assertSame(4000, Campaign::find($campaignId)->raisedAmount());
        });
    }

    public function test_the_campaign_page_shows_the_supporter_banner(): void
    {
        $slug = $this->makeCampaign();
        [, , $pageSlug] = $this->makePage($slug, 'Alex Kim');

        $this->get($this->url("/c/{$slug}?p2p={$pageSlug}"))
            ->assertInertia(fn (Assert $page) => $page
                ->where('p2p.fundraiser', 'Alex Kim'));
    }

    public function test_a_page_cannot_be_started_for_a_draft_campaign(): void
    {
        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'draft-one',
            'status' => Campaign::STATUS_DRAFT,
        ])->slug);

        $this->get($this->url("/c/{$slug}/start"))->assertNotFound();
    }

    public function test_starting_a_page_redirects_to_the_fundraiser_dashboard(): void
    {
        $slug = $this->makeCampaign();

        $this->post($this->url("/c/{$slug}/start"), [
            'fundraiser_name' => 'Sam',
            'fundraiser_email' => 'sam@example.com',
            'title' => 'Sam runs',
            'goal_amount' => '500',
        ])->assertRedirectContains('/fundraiser/');
    }

    public function test_the_fundraiser_dashboard_renders_via_magic_link(): void
    {
        $slug = $this->makeCampaign();
        $token = $this->tenant->run(function () use ($slug): string {
            $campaign = Campaign::where('slug', $slug)->firstOrFail();

            return P2PPage::factory()->create([
                'campaign_id' => $campaign->id,
            ])->manage_token;
        });

        $this->get($this->url("/fundraiser/{$token}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/p2p-manage')
                ->where('token', $token)
                ->has('donors'));
    }

    public function test_a_fundraiser_can_edit_their_page(): void
    {
        $slug = $this->makeCampaign();
        [$token, $id] = $this->tenant->run(function () use ($slug): array {
            $campaign = Campaign::where('slug', $slug)->firstOrFail();
            $p2p = P2PPage::factory()->create(['campaign_id' => $campaign->id]);

            return [$p2p->manage_token, $p2p->id];
        });

        $this->patch($this->url("/fundraiser/{$token}"), [
            'title' => 'Updated title',
            'goal_amount' => '750',
            'story' => 'A fresh story.',
            'status' => 'active',
        ])->assertRedirect();

        $this->tenant->run(function () use ($id): void {
            $p2p = P2PPage::find($id);
            $this->assertSame('Updated title', $p2p->title);
            $this->assertSame(75000, $p2p->goal_amount);
            $this->assertSame('A fresh story.', $p2p->story);
        });
    }

    public function test_an_invalid_manage_token_is_not_found(): void
    {
        $this->makeCampaign();

        $this->get($this->url('/fundraiser/does-not-exist'))->assertNotFound();
    }

    public function test_the_campaign_page_shows_a_leaderboard_ordered_by_raised(): void
    {
        $slug = $this->makeCampaign();

        $this->tenant->run(function () use ($slug): void {
            $campaign = Campaign::where('slug', $slug)->firstOrFail();

            $top = P2PPage::factory()->create([
                'campaign_id' => $campaign->id,
                'fundraiser_name' => 'Top Raiser',
                'status' => P2PPage::STATUS_ACTIVE,
            ]);
            $second = P2PPage::factory()->create([
                'campaign_id' => $campaign->id,
                'fundraiser_name' => 'Second Raiser',
                'status' => P2PPage::STATUS_ACTIVE,
            ]);

            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'p2p_page_id' => $top->id,
                'amount' => 10000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'p2p_page_id' => $second->id,
                'amount' => 3000,
                'status' => Donation::STATUS_COMPLETED,
            ]);
        });

        $this->get($this->url("/c/{$slug}"))
            ->assertInertia(fn (Assert $page) => $page
                ->has('leaderboard', 2)
                ->where('leaderboard.0.name', 'Top Raiser')
                ->where('leaderboard.0.raised', 10000)
                ->where('leaderboard.1.name', 'Second Raiser'));
    }

    public function test_the_admin_fundraisers_overview_lists_pages_and_stats(): void
    {
        $slug = $this->makeCampaign();
        [$campaignId, $pageId] = $this->tenant->run(function () use ($slug): array {
            $campaign = Campaign::where('slug', $slug)->firstOrFail();
            $page = P2PPage::factory()->create([
                'campaign_id' => $campaign->id,
                'fundraiser_name' => 'Jordan Lee',
                'status' => P2PPage::STATUS_ACTIVE,
            ]);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'p2p_page_id' => $page->id,
                'amount' => 7500,
                'status' => Donation::STATUS_COMPLETED,
            ]);

            return [$campaign->id, $page->id];
        });

        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $this->actingAs($admin)
            ->get($this->url('/p2p'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/p2p')
                ->has('pages', 1)
                ->where('pages.0.fundraiser_name', 'Jordan Lee')
                ->where('pages.0.raised', 7500)
                ->where('pages.0.supporters', 1)
                ->where('stats.pages', 1)
                ->where('stats.raised', 7500)
                ->where('stats.active', 1));
    }

    public function test_the_admin_fundraisers_overview_requires_permission(): void
    {
        $this->makeCampaign();

        $this->get($this->url('/p2p'))->assertRedirect();
    }
}
