<?php

namespace App\Console\Commands;

use App\Mail\TrialStatusMail;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Support\EmailTemplates;
use App\Support\PlatformSettings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Drives the trial lifecycle across all workspaces:
 *
 *   Trial started → reminder → reminder → expires → payment required → suspend
 *
 * Reminder emails fire at the configured days-before-expiry (default 3 and 1);
 * at expiry a payment-required notice is sent and the workspace is suspended.
 * Each notice is sent at most once (tracked on tenants.trial_notices).
 *
 * Runs in the central context (operates on the central `tenants` table); never
 * touches tenant donation data.
 */
class ProcessTrials extends Command
{
    protected $signature = 'trials:process';

    protected $description = 'Send trial reminders and suspend workspaces whose trial expired without a subscription';

    public function handle(): int
    {
        $notify = PlatformSettings::get('notify.trial_ending', '1') === '1';

        /** @var list<int> $reminderDays */
        $reminderDays = collect(explode(',', PlatformSettings::get('trial_reminder_days', '3,1')))
            ->map(fn (string $d): int => (int) trim($d))
            ->filter(fn (int $d): bool => $d > 0)
            ->sortDesc()
            ->values()
            ->all();

        $subscribedTenantIds = Subscription::query()->active()->pluck('tenant_id')->unique();

        $suspended = [];

        $tenants = Tenant::query()
            ->whereNull('suspended_at')
            ->whereNotNull('trial_ends_at')
            ->whereNotIn('id', $subscribedTenantIds)
            ->get();

        // @phpstan-ignore-next-line argument.type (stancl's TenantCollection isn't generically typed as <Tenant>)
        $tenants->each(function (Tenant $tenant) use ($notify, $reminderDays, &$suspended): void {
            $endsAt = $tenant->trial_ends_at;

            if ($endsAt === null) {
                return;
            }

            if ($endsAt->isFuture()) {
                $this->maybeRemind($tenant, (int) ceil(now()->diffInDays($endsAt, false)), $reminderDays, $notify);

                return;
            }

            // Trial has ended: payment-required notice, then suspend.
            if ($notify && ! $tenant->trialNoticeSent('payment_required')) {
                $this->send($tenant, [
                    'subject' => EmailTemplates::subject('payment_required', 'Your trial has ended — action required', ['workspace' => $tenant->name]),
                    'heading' => 'Your trial has ended',
                    'body' => EmailTemplates::body('payment_required', 'Your free trial has ended and your workspace is now suspended. Choose a plan to restore access right away.', ['workspace' => $tenant->name]),
                    'days_left' => 0,
                ]);
                $tenant->markTrialNotice('payment_required');
            }

            $tenant->update(['suspended_at' => now()]);
            $suspended[] = $tenant->name;
        });

        $this->info('Trial sweep complete — '.count($suspended).' suspended: '.implode(', ', $suspended));

        return self::SUCCESS;
    }

    /**
     * Send the most-urgent not-yet-sent reminder for a workspace still in trial.
     *
     * @param  list<int>  $reminderDays
     */
    private function maybeRemind(Tenant $tenant, int $daysLeft, array $reminderDays, bool $notify): void
    {
        if (! $notify) {
            return;
        }

        foreach ($reminderDays as $threshold) {
            if ($daysLeft <= $threshold && ! $tenant->trialNoticeSent("reminder_{$threshold}")) {
                $vars = ['workspace' => $tenant->name, 'days_left' => $daysLeft];
                $this->send($tenant, [
                    'subject' => EmailTemplates::subject('trial_ending', "Your trial ends in {$daysLeft} ".str('day')->plural($daysLeft), $vars),
                    'heading' => 'Your trial is ending soon',
                    'body' => EmailTemplates::body('trial_ending', "Your free trial ends in {$daysLeft} ".str('day')->plural($daysLeft).'. Add a plan now to keep your workspace and data active.', $vars),
                    'days_left' => $daysLeft,
                ]);
                $tenant->markTrialNotice("reminder_{$threshold}");

                return;
            }
        }
    }

    /**
     * Queue a trial-status email to the workspace owner, if it has one.
     *
     * @param  array{subject: string, heading: string, body: string, days_left: int}  $content
     */
    private function send(Tenant $tenant, array $content): void
    {
        if (blank($tenant->owner_email)) {
            return;
        }

        Mail::to($tenant->owner_email)->queue(new TrialStatusMail([
            ...$content,
            'workspace' => $tenant->name,
            'billing_url' => $tenant->url('/billing'),
        ]));
    }
}
