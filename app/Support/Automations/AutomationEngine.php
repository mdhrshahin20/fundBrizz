<?php

namespace App\Support\Automations;

use App\Models\Automation;
use App\Models\AutomationRun;
use App\Models\Donation;
use App\Models\Donor;
use App\Models\Message;
use App\Support\Channels\ChannelManager;
use App\Support\TenantEmailTemplates;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * Drives marketing automations: scans for donors to enrol against each trigger,
 * then advances every due run one step (rendering + delivering its message).
 * Idempotent — safe to run every hour. Scoped to the current tenant.
 */
class AutomationEngine
{
    /** A pending gift is "abandoned" once it's older than this. */
    private const ABANDONED_AFTER_HOURS = 1;

    /** How far back scans look, to bound their work. */
    private const LOOKBACK_DAYS = 30;

    public function __construct(private ChannelManager $channels) {}

    /**
     * One full cycle: enrol new donors, then process due steps.
     */
    public function run(): void
    {
        $this->enrolCompletedDonations();
        $this->enrolAbandonedDonations();
        $this->processDueRuns();
    }

    private function enrolCompletedDonations(): void
    {
        $automations = Automation::query()->enabled()
            ->where('trigger', Automation::TRIGGER_DONATION_COMPLETED)
            ->get();

        if ($automations->isEmpty()) {
            return;
        }

        $this->contactableDonations(Donation::STATUS_COMPLETED)
            ->each(fn (Donation $donation) => $this->enrolAgainst($automations, $donation));
    }

    private function enrolAbandonedDonations(): void
    {
        $automations = Automation::query()->enabled()
            ->where('trigger', Automation::TRIGGER_DONATION_ABANDONED)
            ->get();

        if ($automations->isEmpty()) {
            return;
        }

        $this->contactableDonations(Donation::STATUS_PENDING)
            ->where('created_at', '<=', now()->subHours(self::ABANDONED_AFTER_HOURS))
            ->each(fn (Donation $donation) => $this->enrolAgainst($automations, $donation));
    }

    /**
     * Base query for recent donations of a status that have a contactable donor.
     *
     * @return Builder<Donation>
     */
    private function contactableDonations(string $status): Builder
    {
        return Donation::query()
            ->where('status', $status)
            ->whereNotNull('donor_id')
            ->where('created_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->whereHas('donor', fn ($q) => $q->whereNotNull('email')
                ->where('email', '!=', '')
                ->where('email_opt_out', false))
            ->with('donor');
    }

    /**
     * @param  Collection<int, Automation>  $automations
     */
    private function enrolAgainst($automations, Donation $donation): void
    {
        foreach ($automations as $automation) {
            if (! $this->conditionsMatch($automation, $donation)) {
                continue;
            }

            $firstStep = $automation->stepAt(0);

            if ($firstStep === null) {
                continue;
            }

            AutomationRun::query()->firstOrCreate(
                ['automation_id' => $automation->id, 'donation_id' => $donation->id],
                [
                    'donor_id' => $donation->donor_id,
                    'step_index' => 0,
                    'status' => AutomationRun::STATUS_ACTIVE,
                    'next_run_at' => now()->addHours((int) $firstStep['delay_hours']),
                ],
            );
        }
    }

    private function conditionsMatch(Automation $automation, Donation $donation): bool
    {
        $min = $automation->conditions['min_amount'] ?? null;

        return $min === null || $donation->amount >= (int) $min;
    }

    private function processDueRuns(): void
    {
        AutomationRun::query()->due()
            ->with(['automation', 'donor', 'donation.campaign'])
            ->chunkById(200, function ($runs): void {
                foreach ($runs as $run) {
                    $this->advance($run);
                }
            });
    }

    private function advance(AutomationRun $run): void
    {
        if (! $this->stillValid($run)) {
            $run->update(['status' => AutomationRun::STATUS_CANCELLED, 'next_run_at' => null]);

            return;
        }

        $step = $run->automation->stepAt($run->step_index);

        if ($step === null) {
            $run->update(['status' => AutomationRun::STATUS_COMPLETED, 'next_run_at' => null]);

            return;
        }

        $this->deliver($run, $step);

        $nextIndex = $run->step_index + 1;
        $nextStep = $run->automation->stepAt($nextIndex);

        $run->update($nextStep === null
            ? ['step_index' => $nextIndex, 'status' => AutomationRun::STATUS_COMPLETED, 'next_run_at' => null]
            : ['step_index' => $nextIndex, 'next_run_at' => now()->addHours((int) $nextStep['delay_hours'])]);
    }

    /**
     * A run is abandoned mid-flight if the donor opted out, or (for abandoned-gift
     * recovery) the donation was since completed — don't nag someone who gave.
     */
    private function stillValid(AutomationRun $run): bool
    {
        if ($run->donor->email_opt_out) {
            return false;
        }

        if ($run->automation->trigger === Automation::TRIGGER_DONATION_ABANDONED
            && $run->donation?->status !== Donation::STATUS_PENDING) {
            return false;
        }

        return true;
    }

    /**
     * @param  array{delay_hours: int, channel: string, subject: string, body: string}  $step
     */
    private function deliver(AutomationRun $run, array $step): void
    {
        $donor = $run->donor;
        $context = $this->context($run);
        $subject = TenantEmailTemplates::render($step['subject'], $context);
        $body = TenantEmailTemplates::render($step['body'], $context);
        $channel = $this->channels->for($step['channel']);

        $sent = $channel !== null && $channel->send($donor, $subject, $body);

        Message::create([
            'automation_id' => $run->automation_id,
            'donor_id' => $donor->id,
            'channel' => $step['channel'],
            'to_address' => (string) $donor->email,
            'status' => $sent ? Message::STATUS_SENT : Message::STATUS_FAILED,
            'sent_at' => now(),
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function context(AutomationRun $run): array
    {
        $donor = $run->donor;
        $donation = $run->donation;

        return [
            'donor_name' => (string) $donor->name,
            'first_name' => Str::of((string) $donor->name)->trim()->explode(' ')->first() ?: (string) $donor->name,
            'organization' => (string) tenant()->name,
            'amount' => $donation !== null ? (string) Number::currency($donation->amount / 100, $donation->currency) : '',
            'campaign' => $donation?->campaign->title ?? '',
        ];
    }
}
