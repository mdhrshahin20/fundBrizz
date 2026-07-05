<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A tenant's donation payment gateway configuration (tenant DB, single row).
 * The secret key is encrypted at rest. Uses the default (tenant) connection.
 *
 * @property int $id
 * @property string|null $mode
 * @property string|null $instructions
 * @property string|null $publishable_key
 * @property string|null $secret_key
 * @property string|null $paypal_client_id
 * @property string|null $paypal_secret
 * @property string $paypal_environment
 * @property bool $is_active
 */
class PaymentGateway extends Model
{
    public const MODE_CONNECT = 'connect';

    public const MODE_KEYS = 'keys';

    public const MODE_PAYPAL = 'paypal';

    public const MODE_OFFLINE = 'offline';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret_key' => 'encrypted',
            'paypal_secret' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The tenant's single gateway row, or a fresh unsaved instance.
     */
    public static function current(): self
    {
        return static::query()->first() ?? new self;
    }

    /**
     * Whether the tenant is charging through their own API keys.
     */
    public function usesOwnKeys(): bool
    {
        return $this->is_active
            && $this->mode === self::MODE_KEYS
            && filled($this->secret_key);
    }

    /**
     * Whether the tenant is charging through Stripe Connect.
     */
    public function usesConnect(): bool
    {
        return $this->is_active && $this->mode === self::MODE_CONNECT;
    }

    /**
     * Whether the tenant is charging through PayPal (Orders v2).
     */
    public function usesPayPal(): bool
    {
        return $this->is_active
            && $this->mode === self::MODE_PAYPAL
            && $this->paypalConfigured();
    }

    /**
     * Whether PayPal credentials are present (regardless of which mode is active).
     */
    public function paypalConfigured(): bool
    {
        return filled($this->paypal_client_id) && filled($this->paypal_secret);
    }

    /**
     * Whether the tenant collects gifts offline (bank transfer, cheque, cash):
     * donors pledge and an admin confirms the payment manually.
     */
    public function usesOffline(): bool
    {
        return $this->is_active && $this->mode === self::MODE_OFFLINE;
    }
}
