<?php

namespace Tests\Feature\Tenant;

use App\Mail\ReceiptMail;
use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Receipt;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReportsReceiptsTest extends TestCase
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
            'name' => 'Report Co',
            'trial_ends_at' => now()->addDays(14),
            'onboarded_at' => now()->toIso8601String(),
        ]);
        $this->tenant->domains()->create(['domain' => 'report']);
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
        return 'http://report.'.Tenant::centralDomain().$path;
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

    public function test_an_admin_can_update_receipt_settings(): void
    {
        $admin = $this->tenantUser(RolesAndPermissions::ADMIN, 'admin@report.test');

        $this->actingAs($admin)
            ->patch($this->url('/organization/receipts'), [
                'receipts_enabled' => true,
                'tax_id' => '12-3456789',
                'receipt_statement' => 'No goods were provided.',
            ])
            ->assertRedirect();

        $this->tenant->refresh();
        $settings = $this->tenant->receiptSettings();
        $this->assertTrue($settings['enabled']);
        $this->assertSame('12-3456789', $settings['tax_id']);
    }

    public function test_the_report_summarizes_completed_donations_in_range(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@report.test');

        $this->tenant->run(function () {
            $campaign = Campaign::factory()->create();
            $donor = Donor::factory()->create();

            Donation::factory()->count(2)->create([
                'campaign_id' => $campaign->id,
                'donor_id' => $donor->id,
                'amount' => 5000,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now(),
            ]);
            // Out of range — excluded.
            Donation::factory()->create([
                'campaign_id' => $campaign->id,
                'amount' => 9999,
                'status' => Donation::STATUS_COMPLETED,
                'donated_at' => now()->subMonths(6),
            ]);
        });

        $this->actingAs($owner)
            ->get($this->url('/reports'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('tenant/reports')
                ->where('summary.raised', 10000)
                ->where('summary.count', 2)
                ->has('donations', 2)
            );
    }

    public function test_the_report_exports_a_csv(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@report.test');

        $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create(['title' => 'Winter'])->id,
            'status' => Donation::STATUS_COMPLETED,
            'donated_at' => now(),
        ]));

        $response = $this->actingAs($owner)->get($this->url('/reports/export'));

        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('content-type'));
        $this->assertStringContainsString('Winter', $response->streamedContent());
    }

    public function test_issuing_a_receipt_creates_it_and_redirects_to_the_printable_page(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@report.test');

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'status' => Donation::STATUS_COMPLETED,
        ])->id);

        $this->actingAs($owner)
            ->get($this->url("/receipts/{$donationId}"))
            ->assertRedirectContains('/r/');

        $token = $this->tenant->run(function () use ($donationId) {
            $receipt = Receipt::where('donation_id', $donationId)->first();
            $this->assertNotNull($receipt);
            $this->assertSame(1, $receipt->number);

            return $receipt->token;
        });

        // The printable page is public (no auth) and reachable by token.
        $this->get($this->url("/r/{$token}"))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('public/receipt'));
    }

    public function test_a_receipt_pdf_can_be_downloaded(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@report.test');

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create(['title' => 'Spring Drive'])->id,
            'donor_id' => Donor::factory()->create(['name' => 'Grace Hopper'])->id,
            'status' => Donation::STATUS_COMPLETED,
            'donated_at' => now(),
        ])->id);

        // Issue the receipt (creates it) and grab its public token.
        $this->actingAs($owner)->get($this->url("/receipts/{$donationId}"));
        $token = $this->tenant->run(fn () => Receipt::where('donation_id', $donationId)->first()->token);

        $response = $this->get($this->url("/r/{$token}/pdf"));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }

    public function test_a_receipt_is_emailed_when_a_public_donation_completes(): void
    {
        Mail::fake();

        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'slug' => 'spring-appeal',
        ])->slug);

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '40',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => false,
            'name' => 'Grace Hopper',
            'email' => 'grace@example.com',
        ])->assertRedirect();

        Mail::assertQueued(ReceiptMail::class);
    }

    public function test_no_receipt_is_emailed_for_an_anonymous_gift(): void
    {
        Mail::fake();

        $slug = $this->tenant->run(fn () => Campaign::factory()->create([
            'status' => Campaign::STATUS_ACTIVE,
            'slug' => 'quiet-appeal',
        ])->slug);

        $this->post($this->url("/c/{$slug}/donate"), [
            'amount' => '25',
            'frequency' => Donation::FREQUENCY_ONE_TIME,
            'is_anonymous' => true,
        ])->assertRedirect();

        Mail::assertNothingQueued();
    }

    public function test_a_receipt_cannot_be_issued_for_an_incomplete_donation(): void
    {
        $owner = $this->tenantUser(RolesAndPermissions::OWNER, 'owner@report.test');

        $donationId = $this->tenant->run(fn () => Donation::factory()->create([
            'campaign_id' => Campaign::factory()->create()->id,
            'status' => Donation::STATUS_PENDING,
        ])->id);

        $this->actingAs($owner)
            ->get($this->url("/receipts/{$donationId}"))
            ->assertNotFound();
    }
}
