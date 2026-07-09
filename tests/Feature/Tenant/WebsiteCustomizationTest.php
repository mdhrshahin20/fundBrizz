<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WebsiteCustomizationTest extends TestCase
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

    private function url(string $path = '/'): string
    {
        return 'http://hope.'.Tenant::centralDomain().$path;
    }

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $u = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $u->assignRole(RolesAndPermissions::ADMIN);

            return $u;
        });
    }

    private function seedCampaign(): void
    {
        $this->tenant->run(fn () => Campaign::factory()->create([
            'title' => 'Clean Water',
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ]));
    }

    public function test_the_website_editor_renders(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get($this->url('/website'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/website')
                ->has('content')
                ->has('seo')
                ->has('platforms'));
    }

    public function test_an_admin_can_customize_the_home_and_seo(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch($this->url('/website'), [
                'home_headline' => 'Change a life today',
                'home_cta_label' => 'Give now',
                'home_show_stats' => false,
                'seo_title' => 'Hope Foundation | Donate',
                'seo_description' => 'Give to Hope Foundation.',
                'seo_indexable' => true,
                'faqs' => [
                    ['question' => 'Is my gift tax-deductible?', 'answer' => 'Yes.'],
                    ['question' => '', 'answer' => ''],
                ],
                'social_links' => [
                    ['platform' => 'facebook', 'url' => 'https://facebook.com/hope'],
                ],
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('Change a life today', $this->tenant->getAttribute('home_headline'));
        $this->assertFalse((bool) $this->tenant->getAttribute('home_show_stats'));
        // Blank FAQ row was dropped.
        $this->assertCount(1, $this->tenant->getAttribute('faqs'));
    }

    public function test_the_home_page_reflects_customizations_and_structured_data(): void
    {
        $this->seedCampaign();
        $this->tenant->forceFill([
            'home_headline' => 'Change a life today',
            'seo_title' => 'Custom SEO Title',
            'faqs' => [['question' => 'Q1?', 'answer' => 'A1.']],
        ])->save();

        $this->get($this->url('/'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/home')
                ->where('content.headline', 'Change a life today')
                ->where('seo.title', 'Custom SEO Title')
                ->has('faqs', 1)
                ->where('structuredData.@graph.2.@type', 'FAQPage'));
    }

    public function test_llms_txt_lists_the_organization_and_campaigns(): void
    {
        $this->seedCampaign();

        $response = $this->get($this->url('/llms.txt'));

        $response->assertOk();
        $this->assertStringContainsString('text/plain', $response->headers->get('Content-Type'));
        $response->assertSee('# Hope Foundation', false);
        $response->assertSee('Clean Water', false);
    }

    public function test_sitemap_xml_includes_campaign_urls(): void
    {
        $this->seedCampaign();

        $response = $this->get($this->url('/sitemap.xml'));

        $response->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $response->assertSee('/c/clean-water', false);
    }

    public function test_a_member_cannot_edit_the_website(): void
    {
        $member = $this->tenant->run(function () {
            $u = User::create([
                'name' => 'Member',
                'email' => 'member@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $u->assignRole(RolesAndPermissions::MEMBER);

            return $u;
        });

        $this->actingAs($member)
            ->patch($this->url('/website'), ['home_headline' => 'x'])
            ->assertForbidden();
    }
}
