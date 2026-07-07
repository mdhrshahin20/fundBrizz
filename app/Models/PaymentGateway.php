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

    /**
     * A server-authoritative summary of whether this tenant can accept donations,
     * and how. Stripe Connect only counts as ready once its onboarding is complete,
     * so pass tenant()->connectReady(). Reused by the payment-setup screen, the
     * dashboard nudge, and the activation checklist.
     *
     * @return array{ready: bool, live: bool, method: string|null, label: string, headline: string, detail: string}
     */
    public function readiness(bool $connectReady = false): array
    {
        if ($this->usesConnect()) {
            return $connectReady
                ? $this->summary(true, true, 'stripe_connect', 'Stripe', 'You’re ready to accept donations.', 'Card payments are collected through your connected Stripe account.')
                : $this->summary(false, false, 'stripe_connect', 'Stripe', 'Finish connecting Stripe.', 'Your Stripe account is linked but onboarding isn’t complete, so donations can’t be collected yet.');
        }

        if ($this->usesOwnKeys()) {
            return $this->summary(true, true, 'stripe_keys', 'Stripe', 'You’re ready to accept donations.', 'Card payments are collected with your own Stripe keys.');
        }

        if ($this->usesPayPal()) {
            return $this->summary(true, true, 'paypal', 'PayPal', 'You’re ready to accept donations.', 'Donations are collected through PayPal.');
        }

        if ($this->usesOffline()) {
            return $this->summary(true, false, 'offline', 'Offline', 'You’re accepting offline donations.', 'Donors pledge and pay by bank transfer, cheque, or cash — you confirm each gift manually.');
        }

        return $this->summary(false, false, null, 'None', 'You can’t receive donations yet.', 'Choose how you’d like to accept donations below. Until then, gifts are recorded in demo mode without a real charge.');
    }

    /**
     * @return array{ready: bool, live: bool, method: string|null, label: string, headline: string, detail: string}
     */
    private function summary(bool $ready, bool $live, ?string $method, string $label, string $headline, string $detail): array
    {
        return [
            'ready' => $ready,
            'live' => $live,
            'method' => $method,
            'label' => $label,
            'headline' => $headline,
            'detail' => $detail,
        ];
    }
}
