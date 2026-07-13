<?php

namespace Tests\Feature\Tenant;

use App\Models\AiJob;
use App\Models\Tenant;
use App\Models\User;
use App\Support\PlatformSettings;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiAssistantTest extends TestCase
{
    use RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::forget('platform.settings');

        if (tenancy()->initialized) {
            tenancy()->end();
        }

        $this->tenant = Tenant::create([
            'name' => 'Bright Futures',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'bright']);
    }

    protected function tearDown(): void
    {
        Cache::forget('platform.settings');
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

    private function enableAi(): void
    {
        PlatformSettings::put([
            'ai_enabled' => '1',
            'ai_api_key' => Crypt::encryptString('sk-ant-test'),
            'ai_model' => 'claude-haiku-4-5-20251001',
        ]);
    }

    public function test_it_reports_unavailable_when_ai_is_off(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => 'Help kids read'])
            ->assertOk()
            ->assertJsonPath('available', false);

        $this->tenant->run(fn () => $this->assertSame(0, AiJob::count()));
    }

    public function test_it_returns_a_grounded_draft_and_records_a_job(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'title' => 'Clean Water for Rural Schools',
                        'summary' => 'Bring safe water to 5 schools.',
                        'story' => 'Every child deserves clean water.',
                        'suggested_amounts' => [25, 50, 100],
                    ]),
                ]],
            ], 200),
        ]);

        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), [
                'brief' => 'Raise $10k for clean water in 5 rural schools',
            ])
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('ok', true)
            ->assertJsonPath('draft.title', 'Clean Water for Rural Schools')
            ->assertJsonPath('draft.suggested_amounts.0', 25);

        Http::assertSent(fn ($request) => str_contains($request->url(), 'anthropic.com')
            && $request->hasHeader('x-api-key', 'sk-ant-test'));

        $this->tenant->run(function (): void {
            $job = AiJob::first();
            $this->assertNotNull($job);
            $this->assertSame(AiJob::TYPE_CAMPAIGN_DRAFT, $job->type);
            $this->assertSame(AiJob::STATUS_COMPLETED, $job->status);
        });
    }

    public function test_a_failed_api_call_records_a_failed_job(): void
    {
        Http::fake(['api.anthropic.com/*' => Http::response('error', 500)]);

        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => 'Something'])
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('ok', false);

        $this->tenant->run(function (): void {
            $this->assertSame(AiJob::STATUS_FAILED, AiJob::first()->status);
        });
    }

    public function test_the_brief_is_required(): void
    {
        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => ''])
            ->assertStatus(422);
    }

    public function test_a_user_without_permission_is_forbidden(): void
    {
        $this->enableAi();
        $viewer = $this->tenant->run(function () {
            $user = User::create([
                'name' => 'Viewer',
                'email' => 'viewer@bright.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);

            return $user;
        });

        $this->actingAs($viewer)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => 'Hi'])
            ->assertForbidden();
    }
}
