<?php

namespace App\Console\Commands;

use App\Models\Subscription;
use App\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Drives the trial lifecycle across all workspaces: suspends workspaces whose
 * trial has expired without an active subscription. Reminder emails are logged
 * here as the hook point for a notification integration.
 *
 * Runs in the central context (operates on the central `tenants` table); never
 * touches tenant donation data.
 */
class ProcessTrials extends Command
{
    protected $signature = 'trials:process';

    protected $description = 'Suspend workspaces whose trial has expired without a subscription';

    public function handle(): int
    {
        $subscribedTenantIds = Subscription::query()->active()->pluck('tenant_id')->unique();

        // Expired trials, still active, with no paid subscription → suspend.
        $expired = Tenant::query()
            ->whereNull('suspended_at')
            ->whereNotNull('trial_ends_at')
            ->where('trial_ends_at', '<', now())
            ->whereNotIn('id', $subscribedTenantIds);

        $names = $expired->pluck('name');
        $suspended = $expired->update(['suspended_at' => now()]);

        $this->info("Trial sweep complete — {$suspended} suspended: ".$names->implode(', '));

        return self::SUCCESS;
    }
}
