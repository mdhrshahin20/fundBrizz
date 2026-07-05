<?php

namespace App\Console\Commands;

use App\Models\Donation;
use App\Models\RecurringDonation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Charges due recurring donations across every tenant. On success a Donation is
 * recorded and the plan advances; on failure the plan enters dunning (retry with
 * backoff, cancel after the max attempts). Runs daily via the scheduler.
 *
 * In demo mode (no gateway) charges always succeed. With a live gateway, Stripe's
 * own subscription drives renewals and this command is a no-op for those plans.
 */
#[Signature('donations:process-recurring')]
#[Description('Charge due recurring donations and run dunning.')]
class ProcessRecurringDonations extends Command
{
    public function handle(): int
    {
        $charged = 0;

        tenancy()->runForMultiple(null, function () use (&$charged): void {
            $due = RecurringDonation::query()
                ->active()
                ->whereNotNull('next_charge_at')
                ->where('next_charge_at', '<=', now())
                ->with('donor')
                ->get();

            foreach ($due as $recurring) {
                if ($this->charge($recurring)) {
                    Donation::create([
                        'campaign_id' => $recurring->campaign_id,
                        'donor_id' => $recurring->donor_id,
                        'amount' => $recurring->amount,
                        'currency' => $recurring->currency,
                        'frequency' => $recurring->frequency,
                        'status' => Donation::STATUS_COMPLETED,
                        'is_anonymous' => $recurring->donor_id === null,
                        'payment_method' => 'recurring',
                        'donated_at' => now(),
                    ]);

                    $recurring->markCharged(now());
                    $charged++;
                } else {
                    $recurring->markFailed(now());
                }
            }
        });

        $this->info("Processed {$charged} recurring donation(s).");

        return self::SUCCESS;
    }

    /**
     * Attempt the charge. Demo mode always succeeds; swap in a gateway call here.
     */
    private function charge(RecurringDonation $recurring): bool
    {
        return true;
    }
}
