<?php

namespace App\Console\Commands;

use App\Actions\SendEmailCampaign;
use App\Models\EmailCampaign;
use Illuminate\Console\Command;

/**
 * Dispatches any marketing broadcast whose scheduled send time has arrived,
 * across every tenant. Runs every minute via the scheduler.
 */
class SendScheduledBroadcasts extends Command
{
    protected $signature = 'broadcasts:send-scheduled';

    protected $description = 'Send marketing broadcasts whose scheduled time has passed';

    public function handle(SendEmailCampaign $sender): int
    {
        // runForMultiple(null, ...) iterates every tenant with tenancy bootstrapped.
        tenancy()->runForMultiple(null, function () use ($sender): void {
            EmailCampaign::query()
                ->where('status', EmailCampaign::STATUS_SCHEDULED)
                ->where('scheduled_at', '<=', now())
                ->get()
                ->each(function (EmailCampaign $campaign) use ($sender): void {
                    $sender->handle($campaign);
                    $this->info("Sent broadcast #{$campaign->id} ({$campaign->name}).");
                });
        });

        return self::SUCCESS;
    }
}
