<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A tenant's donation payment gateway configuration (tenant DB, single row).
 * The secret key is encrypted at rest. Uses the default (tenant) connection.
 *
 * @property int $id
 * @property string|null $mode
 * @property string|null $publishable_key
 * @property string|null $secret_key
 * @property bool $is_active
 */
class PaymentGateway extends Model
{
    public const MODE_CONNECT = 'connect';

    public const MODE_KEYS = 'keys';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret_key' => 'encrypted',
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
}
