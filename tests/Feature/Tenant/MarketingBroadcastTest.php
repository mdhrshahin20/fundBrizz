<?php

namespace Tests\Feature\Tenant;

use App\Mail\TenantNotificationMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\DonorSegment;
use App\Models\EmailCampaign;
use App\Models\Message;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MarketingBroadcastTest extends TestCase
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

    private function tenantUser(?string $role, string $email): User
    {
        return $this->tenant->run(function () use ($role, $email) {
            $user = User::create([
                'name' => 'Test User',
                'email' => $email,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);

            if ($role !== null) {
                $user->assignRole($role);
            }

            return $user;
        });
    }

    public function test_the_broadcasts_index_renders_for_an_admin(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $this->actingAs($admin)
            ->get($this->url('/broadcasts'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/broadcasts/index')
                ->has('campaigns', 0)
                ->where('stats.total', 0));
    }

    public function test_sending_a_broadcast_reaches_contactable_donors_and_logs_messages(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $this->tenant->run(function (): void {
            Donor::factory()->create(['name' => 'Alex Rivera', 'email' => 'alex@example.com']);
            Donor::factory()->create(['name' => 'Blair Cruz', 'email' => 'blair@example.com']);
            // Excluded: opted out, and no email.
            Donor::factory()->create(['email' => 'optout@example.com', 'email_opt_out' => true]);
            Donor::factory()->create(['email' => null]);
        });

        $this->actingAs($admin)
            ->post($this->url('/broadcasts'), [
                'name' => 'March update',
                'subject' => 'Hi {{ first_name }}!',
                'body' => 'Thanks {{ donor_name }} for supporting {{ organization }}.',
                'segment_id' => null,
                'action' => 'send',
            ])
            ->assertRedirect();

        Mail::assertQueued(TenantNotificationMail::class, 2);

        $this->tenant->run(function (): void {
            $campaign = EmailCampaign::first();
            $this->assertSame(EmailCampaign::STATUS_SENT, $campaign->status);
            $this->assertSame(2, $campaign->sent_count);
            $this->assertSame(2, $campaign->recipients_count);
            $this->assertSame(2, Message::where('status', Message::STATUS_SENT)->count());
        });
    }

    public function test_a_broadcast_can_target_a_segment(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $segmentId = $this->tenant->run(function (): int {
            $campaign = Campaign::factory()->create();

            // Major donor (lifetime >= 50000) — in segment.
            $major = Donor::factory()->create(['email' => 'major@example.com']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $major->id,
                'amount' => 60000,
                'status' => Donation::STATUS_COMPLETED,
            ]);

            // Small donor — below the floor, excluded.
            $small = Donor::factory()->create(['email' => 'small@example.com']);
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $small->id,
                'amount' => 1000,
                'status' => Donation::STATUS_COMPLETED,
            ]);

            return DonorSegment::create([
                'name' => 'Major donors',
                'tag' => null,
                'min_value' => 50000,
            ])->id;
        });

        $this->actingAs($admin)
            ->post($this->url('/broadcasts'), [
                'name' => 'Major donor thanks',
                'subject' => 'Thank you',
                'body' => 'You are amazing.',
                'segment_id' => $segmentId,
                'action' => 'send',
            ])
            ->assertRedirect();

        Mail::assertQueued(TenantNotificationMail::class, 1);

        $this->tenant->run(function (): void {
            $this->assertSame(1, EmailCampaign::first()->sent_count);
        });
    }

    public function test_a_draft_is_saved_without_sending(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $this->tenant->run(fn () => Donor::factory()->create(['email' => 'a@example.com']));

        $this->actingAs($admin)
            ->post($this->url('/broadcasts'), [
                'name' => 'Later',
                'subject' => 'Draft subject',
                'body' => 'Draft body',
                'action' => 'draft',
            ])
            ->assertRedirect();

        Mail::assertNothingQueued();

        $this->tenant->run(function (): void {
            $this->assertSame(EmailCampaign::STATUS_DRAFT, EmailCampaign::first()->status);
        });
    }

    public function test_a_scheduled_broadcast_is_sent_by_the_command_when_due(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@hope.com');

        $this->tenant->run(fn () => Donor::factory()->create(['email' => 'due@example.com']));

        // Schedule in the future, then force it due so the command picks it up.
        $this->actingAs($admin)
            ->post($this->url('/broadcasts'), [
                'name' => 'Scheduled',
                'subject' => 'Soon',
                'body' => 'Body',
                'action' => 'schedule',
                'scheduled_at' => now()->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect();

        Mail::assertNothingQueued();

        $this->tenant->run(function (): void {
            EmailCampaign::query()->update(['scheduled_at' => now()->subMinute()]);
        });

        $this->artisan('broadcasts:send-scheduled')->assertSuccessful();

        Mail::assertQueued(TenantNotificationMail::class, 1);

        $this->tenant->run(function (): void {
            $this->assertSame(EmailCampaign::STATUS_SENT, EmailCampaign::first()->status);
        });
    }

    public function test_a_donor_can_unsubscribe_via_their_token(): void
    {
        $token = $this->tenant->run(function (): string {
            $donor = Donor::factory()->create(['email' => 'bye@example.com']);

            return $donor->unsubscribeToken();
        });

        $this->get($this->url('/unsubscribe/'.$token))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('public/unsubscribe')
                ->where('email', 'bye@example.com'));

        $this->tenant->run(function (): void {
            $this->assertTrue(Donor::first()->email_opt_out);
        });
    }

    public function test_composing_a_broadcast_requires_permission(): void
    {
        $noRole = $this->tenantUser(null, 'norole@hope.com');

        $this->actingAs($noRole)
            ->get($this->url('/broadcasts/create'))
            ->assertForbidden();
    }
}
