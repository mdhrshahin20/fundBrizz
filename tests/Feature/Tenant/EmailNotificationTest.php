<?php

namespace Tests\Feature\Tenant;

use App\Mail\TenantNotificationMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\EmailTemplate;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use App\Support\TenantEmailTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EmailNotificationTest extends TestCase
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
            'owner_email' => 'team@hope.test',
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

    public function test_the_email_centre_renders_with_templates(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@test.com');

        $this->actingAs($owner)
            ->get($this->url('/emails'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/emails')
                ->where('settings.from_name', 'Hope Foundation')
                ->has('templates', 2)
                ->has('tags')
                ->has('sampleContext'));
    }

    public function test_an_admin_can_save_sender_settings(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->patch($this->url('/emails/settings'), [
                'enabled' => true,
                'from_name' => 'Hope Team',
                'from_address' => 'hello@hope.test',
                'reply_to' => 'reply@hope.test',
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $settings = $this->tenant->emailSettings();
        $this->assertSame('Hope Team', $settings['from_name']);
        $this->assertSame('hello@hope.test', $settings['from_address']);
        $this->assertSame('reply@hope.test', $settings['reply_to']);
    }

    public function test_an_admin_can_edit_a_template(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->patch($this->url('/emails/templates/'.TenantEmailTemplates::DONOR_THANK_YOU), [
                'subject' => 'Cheers {{ donor_name }}',
                'body' => 'Thanks for {{ amount }}!',
                'enabled' => true,
            ])
            ->assertRedirect();

        $this->tenant->run(function (): void {
            $resolved = EmailTemplate::resolve(TenantEmailTemplates::DONOR_THANK_YOU);
            $this->assertSame('Cheers {{ donor_name }}', $resolved['subject']);
            $this->assertSame('Thanks for {{ amount }}!', $resolved['body']);
        });
    }

    public function test_an_admin_can_send_a_test_email(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $this->actingAs($admin)
            ->post($this->url('/emails/templates/'.TenantEmailTemplates::DONOR_THANK_YOU.'/test'))
            ->assertRedirect();

        Mail::assertQueued(TenantNotificationMail::class, fn ($mail) => $mail->hasTo('admin@test.com'));
    }

    public function test_a_completed_donation_notifies_the_donor_and_the_owner(): void
    {
        Mail::fake();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $donationId = $this->tenant->run(function (): int {
            $campaign = Campaign::factory()->create(['status' => Campaign::STATUS_ACTIVE]);
            $donor = Donor::factory()->create(['email' => 'donor@test.com']);

            return Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_PENDING,
                'is_anonymous' => false,
            ])->id;
        });

        $this->actingAs($admin)
            ->patch($this->url("/donations/{$donationId}/confirm"))
            ->assertRedirect();

        Mail::assertQueued(TenantNotificationMail::class, fn ($mail) => $mail->hasTo('donor@test.com'));
        Mail::assertQueued(TenantNotificationMail::class, fn ($mail) => $mail->hasTo('team@hope.test'));
    }

    public function test_disabling_notifications_sends_nothing(): void
    {
        Mail::fake();
        $this->tenant->forceFill(['email_notifications_enabled' => false])->save();
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@test.com');

        $donationId = $this->tenant->run(function (): int {
            $campaign = Campaign::factory()->create(['status' => Campaign::STATUS_ACTIVE]);
            $donor = Donor::factory()->create(['email' => 'donor@test.com']);

            return Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'status' => Donation::STATUS_PENDING,
                'is_anonymous' => false,
            ])->id;
        });

        $this->actingAs($admin)
            ->patch($this->url("/donations/{$donationId}/confirm"))
            ->assertRedirect();

        Mail::assertNotQueued(TenantNotificationMail::class);
    }

    public function test_a_member_cannot_manage_email_settings(): void
    {
        $member = $this->tenantUser(RolesAndPermissions::MEMBER, 'member@test.com');

        $this->actingAs($member)
            ->patch($this->url('/emails/settings'), ['enabled' => true])
            ->assertForbidden();
    }
}
