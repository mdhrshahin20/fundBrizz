<?php

namespace Tests\Feature\Tenant;

use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OrganizationSettingsTest extends TestCase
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

    public function test_the_settings_page_renders_with_defaults(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/organization'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/organization')
                ->where('organization.name', 'Hope Foundation')
                ->where('organization.primary_color', Tenant::DEFAULT_PRIMARY_COLOR)
                ->where('organization.currency', 'USD')
            );
    }

    public function test_an_admin_can_update_the_profile(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->patch($this->url('/organization/profile'), [
                'name' => 'Hope Intl',
                'tagline' => 'Water for all',
                'description' => 'We build wells.',
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('Hope Intl', $this->tenant->name);
        $this->assertSame('Water for all', $this->tenant->tagline);
        $this->assertSame('We build wells.', $this->tenant->description);
    }

    public function test_an_admin_can_update_branding_and_upload_a_logo(): void
    {
        Storage::fake('branding');
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->patch($this->url('/organization/branding'), [
                'primary_color' => '#1D4ED8',
                'logo' => UploadedFile::fake()->image('logo.png', 120, 120),
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('#1d4ed8', $this->tenant->primaryColor());
        $path = $this->tenant->getAttribute('logo_path');
        $this->assertIsString($path);
        Storage::disk('branding')->assertExists($path);
        $this->assertNotNull($this->tenant->logoUrl());
    }

    public function test_an_svg_logo_is_accepted(): void
    {
        Storage::fake('branding');
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $svg = UploadedFile::fake()->createWithContent(
            'logo.svg',
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><rect width="10" height="10"/></svg>',
        );

        $this->actingAs($admin)
            ->patch($this->url('/organization/branding'), [
                'primary_color' => '#1d4ed8',
                'logo' => $svg,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->tenant->refresh();
        $this->assertIsString($this->tenant->getAttribute('logo_path'));
    }

    public function test_a_logo_upload_via_method_spoofed_multipart_saves(): void
    {
        // Exactly what Inertia's useForm.patch() sends for a file: a POST with a
        // _method=PATCH field and a multipart body.
        Storage::fake('branding');
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/organization/branding'), [
                '_method' => 'PATCH',
                'primary_color' => '#1d4ed8',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->tenant->refresh();
        $this->assertIsString($this->tenant->getAttribute('logo_path'));
    }

    public function test_branding_rejects_an_invalid_hex_color(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/organization'))
            ->patch($this->url('/organization/branding'), [
                'primary_color' => 'blue',
            ])
            ->assertSessionHasErrors('primary_color');
    }

    public function test_an_admin_can_update_regional_settings(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->patch($this->url('/organization/regional'), [
                'timezone' => 'Asia/Dhaka',
                'currency' => 'BDT',
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('Asia/Dhaka', $this->tenant->timezone);
        $this->assertSame('BDT', $this->tenant->currency);
    }

    public function test_a_member_cannot_manage_settings(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->patch($this->url('/organization/branding'), [
                'primary_color' => '#000000',
            ])
            ->assertForbidden();
    }

    public function test_branding_is_applied_to_the_hosted_page(): void
    {
        $this->tenant->forceFill(['primary_color' => '#7c3aed'])->save();

        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'slug' => 'clean-water',
            'status' => Campaign::STATUS_ACTIVE,
        ])->slug);

        $this->get($this->url("/c/{$slug}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/campaign')
                ->where('tenant.branding.primary_color', '#7c3aed')
            );
    }

    public function test_the_branding_studio_renders(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/branding'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/branding')
                ->where('branding.name', 'Hope Foundation')
                ->where('branding.font', 'system')
                ->has('fonts')
            );
    }

    public function test_an_admin_can_save_studio_colours_and_font(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/branding'), [
                'primary_color' => '#0EA5E9',
                'secondary_color' => '#F97316',
                'font' => 'poppins',
                'dark_mode' => 1,
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $this->assertSame('#0ea5e9', $this->tenant->primaryColor());
        $this->assertSame('#f97316', $this->tenant->secondaryColor());
        $this->assertSame('poppins', $this->tenant->fontKey());
        $this->assertTrue($this->tenant->darkMode());
    }

    public function test_an_admin_can_upload_and_remove_a_logo(): void
    {
        Storage::fake('branding');
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/branding'), [
                'primary_color' => '#0ea5e9',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $path = $this->tenant->getAttribute('logo_path');
        $this->assertIsString($path);
        Storage::disk('branding')->assertExists($path);
        $this->assertNotNull($this->tenant->logoUrl());

        // Now remove it.
        $this->actingAs($admin)
            ->post($this->url('/branding'), [
                'primary_color' => '#0ea5e9',
                'remove' => ['logo'],
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        Storage::disk('branding')->assertMissing($path);
        $this->assertNull($this->tenant->getAttribute('logo_path'));
    }

    public function test_the_studio_rejects_an_invalid_font(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->from($this->url('/branding'))
            ->post($this->url('/branding'), [
                'primary_color' => '#0ea5e9',
                'font' => 'comic-sans',
            ])
            ->assertSessionHasErrors('font');
    }

    public function test_a_member_cannot_save_branding_studio(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->post($this->url('/branding'), [
                'primary_color' => '#000000',
            ])
            ->assertForbidden();
    }
}
