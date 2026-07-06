<?php

namespace App\Console\Commands;

use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Observers\UserDirectoryObserver;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Rebuilds the central email → workspace directory from every tenant database.
 * The directory is normally kept in sync by {@see UserDirectoryObserver},
 * but this backfills existing installs (or repairs drift).
 */
class IndexTenantUsers extends Command
{
    protected $signature = 'tenants:index-users';

    protected $description = 'Rebuild the central email → workspace directory from all tenant databases';

    public function handle(): int
    {
        $indexed = 0;

        tenancy()->runForMultiple(null, function () use (&$indexed): void {
            $tenantId = (string) tenant()->getTenantKey();

            User::query()->get(['id', 'email'])->each(function (User $user) use ($tenantId, &$indexed): void {
                TenantUserDirectory::query()->updateOrCreate(
                    ['tenant_id' => $tenantId, 'email' => Str::lower($user->email)],
                    ['tenant_user_id' => (string) $user->getKey()],
                );
                $indexed++;
            });
        });

        $this->info("Indexed {$indexed} tenant users into the central directory.");

        return self::SUCCESS;
    }
}
