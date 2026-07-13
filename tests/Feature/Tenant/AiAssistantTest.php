<?php

namespace Tests\Feature\Tenant;

use App\Models\AiJob;
use App\Models\Campaign;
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

    private function enableAi(string $provider = 'anthropic', string $model = 'claude-haiku-4-5-20251001'): void
    {
        PlatformSettings::put([
            'ai_enabled' => '1',
            'ai_provider' => $provider,
            'ai_api_key' => Crypt::encryptString('secret-key'),
            'ai_model' => $model,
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
            && $request->hasHeader('x-api-key', 'secret-key'));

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

    public function test_it_can_use_the_openai_provider(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'choices' => [[
                    'message' => ['content' => json_encode([
                        'title' => 'From OpenAI',
                        'summary' => 'ok',
                        'story' => 'story',
                        'suggested_amounts' => [10, 20],
                    ])],
                ]],
            ], 200),
        ]);

        $this->enableAi('openai', 'gpt-4o-mini');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => 'Test'])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('draft.title', 'From OpenAI');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'openai.com')
            && $request->hasHeader('Authorization', 'Bearer secret-key'));
    }

    public function test_it_can_use_the_gemini_provider(): void
    {
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [[
                        'text' => json_encode([
                            'title' => 'From Gemini',
                            'summary' => 'ok',
                            'story' => 'story',
                            'suggested_amounts' => [10, 20],
                        ]),
                    ]]],
                ]],
            ], 200),
        ]);

        $this->enableAi('gemini', 'gemini-2.0-flash');
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/campaign-draft'), ['brief' => 'Test'])
            ->assertOk()
            ->assertJsonPath('draft.title', 'From Gemini');

        Http::assertSent(fn ($request) => str_contains($request->url(), 'generativelanguage.googleapis.com')
            && $request->hasHeader('x-goog-api-key', 'secret-key'));
    }

    public function test_the_coach_scores_a_campaign_and_records_a_job(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'score' => 72,
                        'summary' => 'Strong start, keep the momentum.',
                        'fixes' => [[
                            'title' => 'Post an update',
                            'detail' => 'Share progress to re-engage donors.',
                            'impact' => 'high',
                        ]],
                    ]),
                ]],
            ], 200),
        ]);

        $this->enableAi();
        $admin = $this->admin();
        $campaignId = $this->tenant->run(fn () => Campaign::factory()->create()->id);

        $this->actingAs($admin)
            ->postJson($this->url("/ai/campaign-coach/{$campaignId}"))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('coach.score', 72)
            ->assertJsonPath('coach.fixes.0.impact', 'high');

        $this->tenant->run(function (): void {
            $this->assertSame(AiJob::TYPE_COACH, AiJob::first()->type);
        });
    }

    public function test_it_generates_email_copy_and_records_a_job(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'subject' => 'Help us reach the finish line',
                        'body' => 'Hi {{ first_name }}, your gift matters.',
                    ]),
                ]],
            ], 200),
        ]);

        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/copy'), [
                'kind' => 'email',
                'tone' => 'urgent',
                'instructions' => 'Mention the year-end match.',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('kind', 'email')
            ->assertJsonPath('copy.subject', 'Help us reach the finish line');

        $this->tenant->run(function (): void {
            $job = AiJob::first();
            $this->assertNotNull($job);
            $this->assertSame(AiJob::TYPE_COPY, $job->type);
            $this->assertSame(AiJob::STATUS_COMPLETED, $job->status);
        });
    }

    public function test_it_drafts_a_grant_proposal_and_records_a_job(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'title' => 'Literacy for Every Child',
                        'sections' => [
                            ['heading' => 'Executive Summary', 'body' => 'We request support for literacy.'],
                            ['heading' => 'Statement of Need', 'body' => 'Many children lack access to books.'],
                        ],
                    ]),
                ]],
            ], 200),
        ]);

        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/grant'), [
                'project' => 'After-school literacy program',
                'funder' => 'Ford Foundation',
                'amount' => 50000,
                'focus' => 'Serving under-resourced schools.',
            ])
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('proposal.title', 'Literacy for Every Child')
            ->assertJsonPath('proposal.sections.0.heading', 'Executive Summary');

        $this->tenant->run(function (): void {
            $job = AiJob::first();
            $this->assertNotNull($job);
            $this->assertSame(AiJob::TYPE_GRANT, $job->type);
            $this->assertSame(AiJob::STATUS_COMPLETED, $job->status);
        });
    }

    public function test_a_grant_requires_a_project(): void
    {
        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/grant'), ['funder' => 'Ford'])
            ->assertStatus(422);
    }

    public function test_copy_requires_a_valid_kind(): void
    {
        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/copy'), ['kind' => 'blog_post'])
            ->assertStatus(422);
    }

    public function test_it_builds_a_donor_strategy_and_records_a_job(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [[
                    'type' => 'text',
                    'text' => json_encode([
                        'summary' => 'A handful of loyal donors have gone quiet.',
                        'lapsed_actions' => ['Send a personal win-back email.'],
                        'upgrade_actions' => ['Invite top donors to a monthly circle.'],
                    ]),
                ]],
            ], 200),
        ]);

        $this->enableAi();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->postJson($this->url('/ai/donor-strategy'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('strategy.lapsed_actions.0', 'Send a personal win-back email.');

        $this->tenant->run(function (): void {
            $job = AiJob::first();
            $this->assertNotNull($job);
            $this->assertSame(AiJob::TYPE_INSIGHTS, $job->type);
            $this->assertSame(AiJob::STATUS_COMPLETED, $job->status);
        });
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
