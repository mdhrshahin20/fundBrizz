<?php

namespace App\Support\Billing;

use App\Models\Tenant;
use Laravel\Cashier\Subscription as StripeSubscription;
use Laravel\Paddle\Subscription as PaddleSubscription;

/**
 * Resolves a workspace's canonical billing state and the operations available
 * from it. This is the single source of truth for the billing engine's lifecycle
 * — the tenant billing page, the operator's tenant detail, and any automation all
 * read state from here so the definitions never drift.
 *
 * States: trial, active, past_due, grace_period, paused, canceled, expired,
 * suspended. Operations: upgrade, downgrade, renew, pause, resume, refund, retry,
 * cancel.
 */
class BillingState
{
    public const TRIAL = 'trial';

    public const ACTIVE = 'active';

    public const PAST_DUE = 'past_due';

    public const GRACE_PERIOD = 'grace_period';

    public const PAUSED = 'paused';

    public const CANCELED = 'canceled';

    public const EXPIRED = 'expired';

    public const SUSPENDED = 'suspended';

    /**
     * @var array<string, array{label: string, description: string}>
     */
    private const META = [
        self::TRIAL => ['label' => 'Trial', 'description' => 'On a free trial.'],
        self::ACTIVE => ['label' => 'Active', 'description' => 'Subscription is active and paid.'],
        self::PAST_DUE => ['label' => 'Past due', 'description' => 'The last payment failed — retry to restore access.'],
        self::GRACE_PERIOD => ['label' => 'Grace period', 'description' => 'Cancelled — access remains until the period ends.'],
        self::PAUSED => ['label' => 'Paused', 'description' => 'Subscription is paused; billing has stopped.'],
        self::CANCELED => ['label' => 'Canceled', 'description' => 'Subscription has ended.'],
        self::EXPIRED => ['label' => 'Expired', 'description' => 'The trial ended without a subscription.'],
        self::SUSPENDED => ['label' => 'Suspended', 'description' => 'Suspended by a platform administrator.'],
    ];

    /**
     * The full billing snapshot for a tenant: state, labels, and which operations
     * are available from that state.
     *
     * @return array{
     *     state: string, label: string, description: string,
     *     operations: array{upgrade: bool, downgrade: bool, renew: bool, pause: bool, resume: bool, refund: bool, retry: bool, cancel: bool}
     * }
     */
    public static function for(Tenant $tenant): array
    {
        $state = self::resolve($tenant);

        return [
            'state' => $state,
            'label' => self::META[$state]['label'],
            'description' => self::META[$state]['description'],
            'operations' => self::operations($state),
        ];
    }

    /**
     * Compute the canonical state, most-specific first.
     */
    public static function resolve(Tenant $tenant): string
    {
        if ($tenant->isSuspended()) {
            return self::SUSPENDED;
        }

        $stripe = $tenant->subscription('default');
        if ($stripe !== null) {
            return self::fromStripe($stripe);
        }

        $paddle = $tenant->paddleSubscription();
        if ($paddle !== null) {
            return self::fromPaddle($paddle);
        }

        return self::fromTrial($tenant);
    }

    /**
     * The operations available from a given state.
     *
     * @return array{upgrade: bool, downgrade: bool, renew: bool, pause: bool, resume: bool, refund: bool, retry: bool, cancel: bool}
     */
    public static function operations(string $state): array
    {
        return [
            'upgrade' => in_array($state, [self::ACTIVE, self::TRIAL, self::PAST_DUE, self::GRACE_PERIOD], true),
            'downgrade' => in_array($state, [self::ACTIVE, self::TRIAL, self::PAST_DUE, self::GRACE_PERIOD], true),
            'renew' => in_array($state, [self::GRACE_PERIOD, self::CANCELED, self::EXPIRED], true),
            'pause' => $state === self::ACTIVE,
            'resume' => in_array($state, [self::PAUSED, self::GRACE_PERIOD], true),
            'refund' => in_array($state, [self::ACTIVE, self::PAST_DUE, self::GRACE_PERIOD, self::CANCELED], true),
            'retry' => $state === self::PAST_DUE,
            'cancel' => in_array($state, [self::ACTIVE, self::TRIAL, self::PAST_DUE, self::PAUSED], true),
        ];
    }

    private static function fromStripe(StripeSubscription $s): string
    {
        if (in_array($s->stripe_status, ['past_due', 'unpaid', 'incomplete'], true)) {
            return self::PAST_DUE;
        }

        if ($s->onGracePeriod()) {
            return self::GRACE_PERIOD;
        }

        if ($s->onTrial()) {
            return self::TRIAL;
        }

        if ($s->active()) {
            return self::ACTIVE;
        }

        return self::CANCELED;
    }

    private static function fromPaddle(PaddleSubscription $s): string
    {
        if ($s->paused()) {
            return self::PAUSED;
        }

        if ($s->pastDue()) {
            return self::PAST_DUE;
        }

        if ($s->onGracePeriod()) {
            return self::GRACE_PERIOD;
        }

        if ($s->onTrial()) {
            return self::TRIAL;
        }

        if ($s->active()) {
            return self::ACTIVE;
        }

        return self::CANCELED;
    }

    /**
     * No subscription: fall back to the generic (pre-checkout) trial window.
     */
    private static function fromTrial(Tenant $tenant): string
    {
        if (($tenant->onGenericTrial() || $tenant->onTrial())
            && $tenant->trial_ends_at !== null
            && $tenant->trial_ends_at->isFuture()) {
            return self::TRIAL;
        }

        return self::EXPIRED;
    }
}
