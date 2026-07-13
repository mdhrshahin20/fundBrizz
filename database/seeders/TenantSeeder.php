<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\EnterpriseAccount;
use App\Models\Tenant;
use App\Models\User;
use App\Support\RolesAndPermissions;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Seeds demo tenants for local development. Each tenant gets its own isolated
 * database (created + migrated + role-seeded by the TenantCreated pipeline), an
 * owner, and a few members. Every seeded user has the password "password".
 *
 * Run explicitly: php artisan db:seed --class=Database\Seeders\TenantSeeder
 */
class TenantSeeder extends Seeder
{
    /**
     * @var array<int, array{name: string, subdomain: string, owner: array{0: string, 1: string}, members: array<int, array{0: string, 1: string, 2: string}>}>
     */
    private const TENANTS = [
        [
            'name' => 'Acme Inc',
            'subdomain' => 'acme',
            'owner' => ['Alice Owner', 'alice@acme.test'],
            'members' => [
                ['Bob Admin', 'bob@acme.test', RolesAndPermissions::ADMIN],
                ['Carol Member', 'carol@acme.test', RolesAndPermissions::MEMBER],
            ],
        ],
        [
            'name' => 'Globex Corporation',
            'subdomain' => 'globex',
            'owner' => ['Dave Owner', 'dave@globex.test'],
            'members' => [
                ['Erin Member', 'erin@globex.test', RolesAndPermissions::MEMBER],
            ],
        ],
        [
            'name' => 'Initech',
            'subdomain' => 'initech',
            'owner' => ['Frank Owner', 'frank@initech.test'],
            'members' => [],
        ],
    ];

    public function run(): void
    {
        // Demo data only — never provision throwaway tenants in production.
        if (app()->isProduction()) {
            return;
        }

        foreach (self::TENANTS as $spec) {
            $this->seedTenant($spec);
        }

        $this->linkDemoEnterpriseGroup();
    }

    /**
     * Group the Acme + Globex demo workspaces under a shared enterprise account
     * so the org-of-orgs console has something to show. Idempotent.
     */
    private function linkDemoEnterpriseGroup(): void
    {
        // Idempotent: the demo group is created at most once.
        if (EnterpriseAccount::query()->where('name', 'Acme Group')->exists()) {
            return;
        }

        $tenantIds = Domain::query()
            ->whereIn('domain', ['acme', 'globex'])
            ->pluck('tenant_id');

        if ($tenantIds->count() < 2) {
            return;
        }

        $account = EnterpriseAccount::create([
            'name' => 'Acme Group',
            'owner_email' => 'alice@acme.test',
        ]);

        Tenant::query()
            ->whereIn('id', $tenantIds)
            ->update(['enterprise_account_id' => $account->id]);
    }

    /**
     * @param  array{name: string, subdomain: string, owner: array{0: string, 1: string}, members: array<int, array{0: string, 1: string, 2: string}>}  $spec
     */
    private function seedTenant(array $spec): void
    {
        // Idempotent: skip a subdomain that already exists.
        if (Domain::query()->where('domain', $spec['subdomain'])->exists()) {
            return;
        }

        [$ownerName, $ownerEmail] = $spec['owner'];

        $tenant = Tenant::create([
            'name' => $spec['name'],
            'owner_name' => $ownerName,
            'owner_email' => $ownerEmail,
            'trial_ends_at' => now()->addDays(14),
            // Demo tenants skip the first-run onboarding wizard.
            'onboarded_at' => now()->toIso8601String(),
        ]);

        $tenant->domains()->create(['domain' => $spec['subdomain']]);

        // Create the users and sample business data inside the tenant's own database.
        $tenant->run(function () use ($spec, $ownerName, $ownerEmail): void {
            $this->makeUser($ownerName, $ownerEmail, RolesAndPermissions::OWNER);

            foreach ($spec['members'] as [$name, $email, $role]) {
                $this->makeUser($name, $email, $role);
            }

            $this->seedFundraising();
        });
    }

    /**
     * Seed sample campaigns, donors, and donations. Runs inside the tenant
     * database context (called from within Tenant::run).
     */
    private function seedFundraising(): void
    {
        /** @var array<int, int> $userIds */
        $userIds = User::query()->pluck('id')->all();

        $donors = Donor::factory()->count(random_int(8, 15))->create();

        Campaign::factory()
            ->count(random_int(3, 5))
            ->create(['created_by' => fn (): int => Arr::random($userIds)])
            ->each(function (Campaign $campaign) use ($donors): void {
                Donation::factory()
                    ->count(random_int(5, 20))
                    ->create([
                        'campaign_id' => $campaign->id,
                        'currency' => $campaign->currency,
                        'donor_id' => fn (): ?int => random_int(1, 10) <= 8 ? $donors->random()->id : null,
                        'is_anonymous' => fn (array $attributes): bool => $attributes['donor_id'] === null,
                    ]);
            });
    }

    private function makeUser(string $name, string $email, string $role): void
    {
        $user = new User;

        // forceFill so we can set email_verified_at (not mass-assignable).
        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ])->save();

        $user->assignRole($role);
    }
}
