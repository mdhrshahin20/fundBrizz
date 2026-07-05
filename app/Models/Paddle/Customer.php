<?php

namespace App\Models\Paddle;

use Laravel\Paddle\Customer as CashierCustomer;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier Paddle customer, stored in the prefixed `paddle_customers` table on the
 * central connection (billable = the platform Tenant).
 */
class Customer extends CashierCustomer
{
    use CentralConnection;

    protected $table = 'paddle_customers';
}
