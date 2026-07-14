<?php

namespace Tests\Feature\Tenant;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PasskeyTest extends TestCase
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

    public function test_a_tenant_has_its_own_passkeys_table(): void
    {
        $this->tenant->run(function (): void {
            $this->assertTrue(Schema::hasTable('passkeys'));
        });
    }

    public function test_a_tenant_member_can_hold_passkeys_in_their_workspace_database(): void
    {
        $this->tenant->run(function (): void {
            $user = User::create([
                'name' => 'Member',
                'email' => 'member@bright.com',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]);

            // The relation reads the tenant passkeys table without error, and a
            // passkey can be stored against the member.
            $this->assertCount(0, $user->passkeys);

            $user->passkeys()->create([
                'name' => 'My laptop',
                'credential_id' => 'tenant-cred-1',
                'credential' => ['publicKey' => 'abc'],
            ]);

            $this->assertSame(1, $user->passkeys()->count());
        });

        // The passkey lives in the tenant database, never the central one.
        $this->assertSame(
            0,
            DB::table('passkeys')->where('credential_id', 'tenant-cred-1')->count(),
        );
    }
}
