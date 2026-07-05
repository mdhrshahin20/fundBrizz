<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform tax rate (central DB) applied to subscription invoices, e.g. UK VAT
 * at 20%. Rates are stored in basis points to stay integer-exact.
 *
 * @property int $id
 * @property string $name
 * @property string|null $country
 * @property string $type
 * @property int $rate_bps
 * @property bool $reverse_charge
 * @property bool $is_active
 */
class TaxRate extends Model
{
    use CentralConnection;

    public const TYPE_VAT = 'vat';

    public const TYPE_GST = 'gst';

    public const TYPE_SALES = 'sales';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_bps' => 'integer',
            'reverse_charge' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The tax owed on a subtotal (cents), in cents. Reverse-charge rates collect
     * nothing (the customer self-accounts).
     */
    public function taxOn(int $subtotal): int
    {
        if ($this->reverse_charge) {
            return 0;
        }

        return (int) round($subtotal * $this->rate_bps / 10000);
    }

    /**
     * The rate as a human percentage, e.g. 20 or 8.5.
     */
    public function percent(): float
    {
        return round($this->rate_bps / 100, 2);
    }

    /**
     * The active rate for a country (falls back to a country-less default rate).
     */
    public static function forCountry(?string $country): ?self
    {
        return static::query()
            ->where('is_active', true)
            ->where(fn ($q) => $q->where('country', $country)->orWhereNull('country'))
            ->orderByRaw('country is null')
            ->first();
    }
}
