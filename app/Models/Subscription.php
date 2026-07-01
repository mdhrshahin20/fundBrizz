<?php

namespace App\Models;

use Laravel\Cashier\Subscription as CashierSubscription;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier subscription pinned to the central database. Billing data lives
 * centrally, so this model must ignore the active tenant connection when a
 * request is running on a tenant subdomain.
 */
class Subscription extends CashierSubscription
{
    use CentralConnection;
}
