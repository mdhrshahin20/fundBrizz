<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform billing invoice (central DB) — the SaaS charging a workspace for its
 * subscription. Populated from Stripe webhooks (invoice.paid / payment_failed)
 * and available for manual recording. Amounts are in minor units (cents).
 *
 * @property int $id
 * @property string $number
 * @property string|null $tenant_id
 * @property string|null $plan_id
 * @property string|null $stripe_invoice_id
 * @property int $subtotal
 * @property int $discount
 * @property int $tax
 * @property int $total
 * @property string $currency
 * @property string $status
 * @property CarbonInterface|null $paid_at
 */
class PlatformInvoice extends Model
{
    use CentralConnection;

    public const STATUS_PAID = 'paid';

    public const STATUS_PENDING = 'pending';

    public const STATUS_FAILED = 'failed';

    public const STATUS_REFUNDED = 'refunded';

    public const STATUS_VOID = 'void';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'tax' => 'integer',
            'total' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Generate the next sequential invoice number using the configured prefix.
     */
    public static function nextNumber(string $prefix): string
    {
        $count = static::query()->count() + 1;

        return sprintf('%s-%06d', $prefix, $count);
    }
}
