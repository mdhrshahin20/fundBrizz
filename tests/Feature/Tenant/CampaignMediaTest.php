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
use Tests\TestCase;

/**
 * Campaign cover images and public-page templates.
 */
class CampaignMediaTest extends TestCase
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
            'trial_ends_at' => now()->addDays(14),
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

    private function admin(): User
    {
        return $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Admin',
                'email' => 'admin@test.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);
            $user->assignRole(RolesAndPermissions::ADMIN);

            return $user;
        });
    }

    private function campaign(array $attributes = []): Campaign
    {
        return $this->tenant->run(fn () => Campaign::create(array_merge([
            'title' => 'Clean Water',
            'slug' => 'clean-water',
            'goal_amount' => 500000,
            'currency' => 'USD',
            'status' => Campaign::STATUS_ACTIVE,
        ], $attributes)));
    }

    public function test_a_campaign_can_be_created_with_a_template(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->post($this->url('/campaigns'), [
                'title' => 'Hero Campaign',
                'goal_amount' => 1000,
                'currency' => 'USD',
                'status' => 'active',
                'template' => 'hero',
            ])
            ->assertRedirect();

        $this->tenant->run(function () {
            $this->assertSame('hero', Campaign::query()->firstWhere('title', 'Hero Campaign')->template);
        });
    }

    public function test_an_invalid_template_is_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->from($this->url('/campaigns/create'))
            ->post($this->url('/campaigns'), [
                'title' => 'Bad',
                'goal_amount' => 1000,
                'currency' => 'USD',
                'status' => 'active',
                'template' => 'nope',
            ])
            ->assertSessionHasErrors('template');
    }

    public function test_a_cover_image_can_be_uploaded_and_served(): void
    {
        Storage::fake('campaigns');
        $admin = $this->admin();
        $campaign = $this->campaign();

        $this->actingAs($admin)
            ->post($this->url("/campaigns/{$campaign->id}/image"), [
                'image' => UploadedFile::fake()->image('cover.jpg', 1200, 630),
            ])
            ->assertRedirect();

        $fresh = $this->tenant->run(fn () => Campaign::find($campaign->id));

        $this->assertNotNull($fresh->image_path);
        // Stored under the tenant id on the shared campaigns disk.
        $this->assertStringStartsWith($this->tenant->getTenantKey(), $fresh->image_path);
        Storage::disk('campaigns')->assertExists($fresh->image_path);
        // Served from the shared, host-agnostic /storage path.
        $this->assertSame('/storage/campaigns/'.$fresh->image_path, $fresh->imageUrl());
    }

    public function test_a_non_image_upload_is_rejected(): void
    {
        Storage::fake('campaigns');
        $admin = $this->admin();
        $campaign = $this->campaign();

        $this->actingAs($admin)
            ->from($this->url("/campaigns/{$campaign->id}/edit"))
            ->post($this->url("/campaigns/{$campaign->id}/image"), [
                'image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf'),
            ])
            ->assertSessionHasErrors('image');
    }

    public function test_removing_the_cover_image_clears_it(): void
    {
        Storage::fake('campaigns');
        $admin = $this->admin();
        $campaign = $this->campaign(['image_path' => 'x/cover.jpg']);

        $this->actingAs($admin)
            ->delete($this->url("/campaigns/{$campaign->id}/image"))
            ->assertRedirect();

        $this->assertNull($this->tenant->run(fn () => Campaign::find($campaign->id))->image_path);
    }

    public function test_the_public_page_exposes_the_template_and_image(): void
    {
        $campaign = $this->campaign(['template' => 'hero', 'image_path' => 'x/cover.jpg']);

        $this->get($this->url("/c/{$campaign->slug}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('public/campaign')
                ->where('campaign.template', 'hero')
                ->where('campaign.image_url', '/storage/campaigns/x/cover.jpg'));
    }
}
