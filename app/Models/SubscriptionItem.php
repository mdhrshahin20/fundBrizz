<?php

namespace App\Models;

use Laravel\Cashier\SubscriptionItem as CashierSubscriptionItem;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier subscription item pinned to the central database (see Subscription).
 */
class SubscriptionItem extends CashierSubscriptionItem
{
    use CentralConnection;
}
