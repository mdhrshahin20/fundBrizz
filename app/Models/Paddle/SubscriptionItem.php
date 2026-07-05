<?php

namespace App\Models\Paddle;

use Laravel\Paddle\SubscriptionItem as CashierSubscriptionItem;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier Paddle subscription item, in the prefixed `paddle_subscription_items`
 * table.
 */
class SubscriptionItem extends CashierSubscriptionItem
{
    use CentralConnection;

    protected $table = 'paddle_subscription_items';
}
