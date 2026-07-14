<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Support\PlatformSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class FaviconBrandingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        if (tenancy()->initialized) {
            tenancy()->end();
        }
    }

    protected function tearDown(): void
    {
        Cache::flush();
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_a_tenant_page_uses_the_tenants_uploaded_favicon(): void
    {
        $tenant = Tenant::create([
            'name' => 'Bright Futures',
            'favicon_path' => 'bright/favicon.png',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => 'bright']);

        $this->get('http://bright.'.Tenant::centralDomain().'/c')
            ->assertOk()
            ->assertSee('/storage/branding/bright/favicon.png', false)
            ->assertDontSee('rel="icon" href="/favicon.ico"', false);
    }

    public function test_a_tenant_without_a_favicon_falls_back_to_the_default(): void
    {
        $tenant = Tenant::create([
            'name' => 'No Icon Co',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->domains()->create(['domain' => 'noicon']);

        $this->get('http://noicon.'.Tenant::centralDomain().'/c')
            ->assertOk()
            ->assertSee('/favicon.ico', false);
    }

    public function test_central_pages_use_the_platform_logo_when_set(): void
    {
        PlatformSettings::put(['platform_logo' => 'platform/brand.png']);

        $this->get('/')
            ->assertOk()
            ->assertSee('/storage/platform/brand.png', false);
    }
}
