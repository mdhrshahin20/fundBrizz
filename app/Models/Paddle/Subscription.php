<?php

namespace App\Models\Paddle;

use Laravel\Paddle\Subscription as CashierSubscription;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier Paddle subscription, in the prefixed `paddle_subscriptions` table.
 */
class Subscription extends CashierSubscription
{
    use CentralConnection;

    protected $table = 'paddle_subscriptions';
}
