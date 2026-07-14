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

class QrPosterTest extends TestCase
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
            'name' => 'Bright Futures',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $this->tenant->domains()->create(['domain' => 'bright']);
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
        return 'http://bright.'.Tenant::centralDomain().$path;
    }

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@bright.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    public function test_the_gallery_lists_campaign_qr_codes(): void
    {
        $admin = $this->admin();
        $campaignId = $this->tenant->run(
            fn () => Campaign::factory()->create(['title' => 'Clean Water', 'slug' => 'clean-water'])->id,
        );

        $this->actingAs($admin)
            ->get($this->url('/qr-posters'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/qr-posters')
                ->has('campaigns', 1)
                ->where('campaigns.0.id', $campaignId)
                ->where('campaigns.0.donate_url', fn ($url) => str_contains((string) $url, '/c/clean-water'))
                ->where('campaigns.0.qr', fn ($qr) => str_contains((string) $qr, '<svg'))
                ->has('org.qr'));
    }

    public function test_the_poster_renders_the_campaign_and_a_qr(): void
    {
        $admin = $this->admin();
        $campaignId = $this->tenant->run(
            fn () => Campaign::factory()->create(['title' => 'Clean Water'])->id,
        );

        $this->actingAs($admin)
            ->get($this->url("/qr-posters/{$campaignId}/poster"))
            ->assertOk()
            ->assertSee('Clean Water')
            ->assertSee('Scan to donate')
            ->assertSee('<svg', false);
    }

    public function test_the_download_returns_an_svg_attachment(): void
    {
        $admin = $this->admin();
        $campaignId = $this->tenant->run(
            fn () => Campaign::factory()->create(['slug' => 'clean-water'])->id,
        );

        $response = $this->actingAs($admin)
            ->get($this->url("/qr-posters/{$campaignId}/download"));

        $response->assertOk();
        $this->assertStringContainsString('image/svg+xml', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('clean-water-qr.svg', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_a_viewer_without_campaign_access_is_forbidden(): void
    {
        $viewer = $this->tenant->run(function () {
            return User::create([
                'name' => 'No Access',
                'email' => 'noaccess@bright.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
        });

        $this->actingAs($viewer)
            ->get($this->url('/qr-posters'))
            ->assertForbidden();
    }
}
