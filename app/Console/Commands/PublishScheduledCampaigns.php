<?php

namespace App\Console\Commands;

use App\Models\Campaign;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Flips draft campaigns live once their scheduled time has arrived. Runs across
 * every tenant database (the scheduler invokes this every minute).
 */
#[Signature('campaigns:publish-scheduled')]
#[Description('Publish campaigns whose scheduled time has arrived.')]
class PublishScheduledCampaigns extends Command
{
    public function handle(): int
    {
        $published = 0;

        // Run across every tenant database (null = all tenants).
        tenancy()->runForMultiple(null, function () use (&$published): void {
            $due = Campaign::query()
                ->where('status', Campaign::STATUS_DRAFT)
                ->whereNotNull('scheduled_for')
                ->where('scheduled_for', '<=', now())
                ->get();

            foreach ($due as $campaign) {
                $campaign->update([
                    'status' => Campaign::STATUS_ACTIVE,
                    'scheduled_for' => null,
                ]);
                $published++;
            }
        });

        $this->info("Published {$published} scheduled campaign(s).");

        return self::SUCCESS;
    }
}
