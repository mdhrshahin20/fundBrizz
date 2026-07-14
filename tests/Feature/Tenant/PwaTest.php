<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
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
            'primary_color' => '#7c3aed',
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

    public function test_the_manifest_is_branded_from_the_tenant(): void
    {
        $response = $this->get($this->url('/manifest.webmanifest'));

        $response->assertOk();
        $this->assertStringContainsString(
            'application/manifest+json',
            (string) $response->headers->get('Content-Type'),
        );

        $manifest = $response->json();
        $this->assertSame('Bright Futures', $manifest['name']);
        $this->assertSame('#7c3aed', $manifest['theme_color']);
        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertNotEmpty($manifest['icons']);
    }

    public function test_the_app_icon_renders_the_tenant_initial(): void
    {
        $response = $this->get($this->url('/pwa-icon.svg'));

        $response->assertOk();
        $this->assertStringContainsString(
            'image/svg+xml',
            (string) $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString('#7c3aed', $response->getContent() ?: '');
        $this->assertStringContainsString('>B<', $response->getContent() ?: '');
    }

    public function test_the_service_worker_is_served_with_the_right_headers(): void
    {
        $response = $this->get($this->url('/sw.js'));

        $response->assertOk();
        $this->assertStringContainsString(
            'javascript',
            (string) $response->headers->get('Content-Type'),
        );
        $this->assertSame('/', $response->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('caches.match(OFFLINE_URL)', $response->getContent() ?: '');
    }

    public function test_the_offline_page_renders(): void
    {
        $this->get($this->url('/offline'))
            ->assertOk()
            ->assertSee("You're offline", false)
            ->assertSee('Bright Futures');
    }

    public function test_pwa_routes_are_public(): void
    {
        // No authentication — a donor must be able to install the app.
        $this->get($this->url('/manifest.webmanifest'))->assertOk();
        $this->get($this->url('/sw.js'))->assertOk();
    }
}
