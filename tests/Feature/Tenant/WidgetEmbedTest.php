<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WidgetEmbedTest extends TestCase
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
            'name' => 'Widget Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'widget']);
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
        return 'http://widget.'.Tenant::centralDomain().$path;
    }

    public function test_the_embed_card_renders_for_an_active_campaign_and_is_frameable(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Clean Water Fund',
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $response = $this->get($this->url('/embed/c/clean-water'));

        $response->assertOk();
        $response->assertSee('Clean Water Fund');
        $response->assertSee('Donate now');
        // Frameable on any origin.
        $this->assertStringContainsString(
            'frame-ancestors *',
            (string) $response->headers->get('content-security-policy'),
        );
    }

    public function test_a_draft_campaign_has_no_public_embed(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'secret-draft',
            'status' => Campaign::STATUS_DRAFT,
        ]));

        $this->get($this->url('/embed/c/secret-draft'))->assertNotFound();
    }

    public function test_the_embed_loader_script_is_served_with_the_tenant_base(): void
    {
        $response = $this->get($this->url('/embed.js'));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/javascript',
            (string) $response->headers->get('content-type'),
        );
        $response->assertSee('widget.'.Tenant::centralDomain(), false);
        $response->assertSee('fundraise-widget', false);
    }

    public function test_the_hosted_page_preselects_a_deep_linked_amount(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->get($this->url('/c/clean-water?amount=50'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/campaign')
                ->where('presetAmount', 5000)
            );
    }

    public function test_the_widgets_builder_lists_shareable_campaigns(): void
    {
        $admin = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin User',
                'email' => 'admin@widget.test',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            Campaign::factory()->create([
                'title' => 'Live One',
                'status' => Campaign::STATUS_ACTIVE,
            ]);
            Campaign::factory()->create([
                'title' => 'Hidden Draft',
                'status' => Campaign::STATUS_DRAFT,
            ]);

            return $user;
        });

        $this->actingAs($admin)
            ->get($this->url('/widgets'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/widgets')
                ->has('campaigns', 1)
                ->where('campaigns.0.title', 'Live One')
                ->where('baseUrl', fn (string $url): bool => str_contains($url, 'widget.'.Tenant::centralDomain()))
                ->where('brandColor', fn (string $c): bool => str_starts_with($c, '#'))
            );
    }

    public function test_the_stats_endpoint_returns_live_numbers_with_cors(): void
    {
        $this->tenant->run(function (): void {
            $campaign = Campaign::factory()->create([
                'slug' => 'water',
                'status' => Campaign::STATUS_ACTIVE,
                'goal_amount' => 100000,
            ]);
            $donor = Donor::factory()->create(['name' => 'Ada Lovelace']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_COMPLETED,
                'amount' => 25000,
                'is_anonymous' => false,
            ]);
        });

        $response = $this->getJson($this->url('/embed/c/water/stats'));

        $response->assertOk()
            ->assertJson([
                'raised' => 25000,
                'goal' => 100000,
                'percent' => 25,
                'supporters' => 1,
                'accepts' => true,
            ])
            ->assertJsonPath('recent.0.name', 'Ada Lovelace');

        $this->assertSame('*', $response->headers->get('access-control-allow-origin'));
    }

    public function test_the_thermometer_widget_renders_and_polls(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Thermo Campaign',
            'slug' => 'thermo',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $response = $this->get($this->url('/embed/c/thermo/thermometer'));

        $response->assertOk();
        $response->assertSee('Thermo Campaign');
        $response->assertSee('/embed/c/thermo/stats'); // wired for live polling
        $this->assertStringContainsString(
            'frame-ancestors *',
            (string) $response->headers->get('content-security-policy'),
        );
    }

    public function test_the_ticker_widget_renders(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'ticker-one',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->get($this->url('/embed/c/ticker-one/ticker'))
            ->assertOk()
            ->assertSee('Recent supporters');
    }

    public function test_the_qr_widget_renders_an_inline_svg(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'qr-one',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $response = $this->get($this->url('/embed/c/qr-one/qr'));

        $response->assertOk();
        $response->assertSee('Scan to donate');
        $this->assertStringContainsString('<svg', (string) $response->getContent());
    }

    public function test_a_colour_override_is_applied_to_a_widget(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'themed',
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->get($this->url('/embed/c/themed/thermometer?color=ff0000'))
            ->assertOk()
            ->assertSee('--brand: #ff0000', false);
    }

    public function test_new_widget_types_404_for_a_draft_campaign(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'draft-w',
            'status' => Campaign::STATUS_DRAFT,
        ]));

        $this->get($this->url('/embed/c/draft-w/thermometer'))->assertNotFound();
        $this->get($this->url('/embed/c/draft-w/qr'))->assertNotFound();
        $this->getJson($this->url('/embed/c/draft-w/stats'))->assertNotFound();
    }

    public function test_the_loader_script_supports_widget_types_and_popup(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
        ]));

        $this->get($this->url('/embed.js'))
            ->assertOk()
            ->assertSee('data-widget')
            ->assertSee('mountPopup');
    }
}
