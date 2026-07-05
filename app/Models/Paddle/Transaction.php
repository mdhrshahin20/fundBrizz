<?php

namespace App\Models\Paddle;

use Laravel\Paddle\Transaction as CashierTransaction;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Cashier Paddle transaction, in the prefixed `paddle_transactions` table.
 */
class Transaction extends CashierTransaction
{
    use CentralConnection;

    protected $table = 'paddle_transactions';
}
