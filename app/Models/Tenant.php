<?php

namespace App\Models;

use App\Support\PlanFeatures;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Laravel\Cashier\Billable as StripeBillable;
use Laravel\Paddle\Billable as PaddleBillable;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

/**
 * The central Tenant record. One tenant == one isolated database + one (or more)
 * subdomains. Business/billing metadata lives in real columns (see getCustomColumns);
 * anything else is transparently stored in the `data` JSON column by stancl/tenancy.
 *
 * @property string $id
 * @property string $name
 * @property string|null $plan_id
 * @property Carbon|null $trial_ends_at
 * @property Carbon|null $suspended_at
 * @property string|null $owner_name
 * @property string|null $owner_email
 * @property string|null $stripe_connect_id
 * @property bool $stripe_connect_charges_enabled
 * @property bool $stripe_connect_details_submitted
 * @property string|null $primary_color virtual (data JSON) — org brand colour
 * @property string|null $logo_url virtual (data JSON) — org logo URL
 * @property string|null $tagline virtual (data JSON) — org tagline
 * @property string|null $description virtual (data JSON) — org description
 * @property string|null $timezone virtual (data JSON) — org timezone
 * @property string|null $currency virtual (data JSON) — org display currency
 * @property string|null $phone virtual (data JSON) — customer contact phone
 * @property string|null $country virtual (data JSON) — customer country (ISO-3166 alpha-2)
 * @property string|null $language virtual (data JSON) — customer preferred language
 * @property string|null $onboarded_at virtual (data JSON) — onboarding completion timestamp
 * @property string|null $tax_id virtual (data JSON) — org tax / charity number
 * @property string|null $receipt_statement virtual (data JSON) — receipt footer statement
 * @property bool|null $receipts_enabled virtual (data JSON) — issue tax receipts
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use HasDatabase;
    use HasDomains;

    // Stripe Cashier (primary) + Paddle Cashier run side by side. Stripe wins the
    // shared method names; Paddle's are aliased behind a `paddle`/`Paddle` prefix
    // so both providers are usable on the tenant.
    use PaddleBillable, StripeBillable {
        StripeBillable::charge insteadof PaddleBillable;
        StripeBillable::checkout insteadof PaddleBillable;
        StripeBillable::hasExpiredGenericTrial insteadof PaddleBillable;
        StripeBillable::hasExpiredTrial insteadof PaddleBillable;
        StripeBillable::newSubscription insteadof PaddleBillable;
        StripeBillable::onGenericTrial insteadof PaddleBillable;
        StripeBillable::onPrice insteadof PaddleBillable;
        StripeBillable::onProduct insteadof PaddleBillable;
        StripeBillable::onTrial insteadof PaddleBillable;
        StripeBillable::subscribed insteadof PaddleBillable;
        StripeBillable::subscribedToPrice insteadof PaddleBillable;
        StripeBillable::subscribedToProduct insteadof PaddleBillable;
        StripeBillable::subscription insteadof PaddleBillable;
        StripeBillable::subscriptions insteadof PaddleBillable;
        StripeBillable::trialEndsAt insteadof PaddleBillable;
        PaddleBillable::charge as paddleCharge;
        PaddleBillable::checkout as paddleCheckout;
        PaddleBillable::hasExpiredGenericTrial as paddleHasExpiredGenericTrial;
        PaddleBillable::hasExpiredTrial as paddleHasExpiredTrial;
        PaddleBillable::newSubscription as newPaddleSubscription;
        PaddleBillable::onGenericTrial as paddleOnGenericTrial;
        PaddleBillable::onPrice as paddleOnPrice;
        PaddleBillable::onProduct as paddleOnProduct;
        PaddleBillable::onTrial as paddleOnTrial;
        PaddleBillable::subscribed as paddleSubscribed;
        PaddleBillable::subscribedToPrice as paddleSubscribedToPrice;
        PaddleBillable::subscribedToProduct as paddleSubscribedToProduct;
        PaddleBillable::subscription as paddleSubscription;
        PaddleBillable::subscriptions as paddleSubscriptions;
        PaddleBillable::trialEndsAt as paddleTrialEndsAt;
    }

    /** Fallback brand colour (emerald) when the org hasn't picked one. */
    public const DEFAULT_PRIMARY_COLOR = '#10b981';

    /**
     * The org's brand colour, falling back to the platform default. Stored in the
     * tenant `data` JSON (not a custom column), so no migration is required.
     */
    public function primaryColor(): string
    {
        $color = $this->primary_color;

        return is_string($color) && $color !== '' ? $color : self::DEFAULT_PRIMARY_COLOR;
    }

    /**
     * Branding + identity settings surfaced to the frontend (hosted pages,
     * sidebar, previews).
     *
     * @return array{primary_color: string, logo_url: string|null, tagline: string|null}
     */
    public function branding(): array
    {
        return [
            'primary_color' => $this->primaryColor(),
            'logo_url' => is_string($this->logo_url) ? $this->logo_url : null,
            'tagline' => is_string($this->tagline) ? $this->tagline : null,
        ];
    }

    /**
     * The email Stripe associates with this tenant's customer record.
     */
    public function stripeEmail(): ?string
    {
        return $this->owner_email;
    }

    /**
     * The name Stripe associates with this tenant's customer record.
     */
    public function stripeName(): ?string
    {
        return $this->name;
    }

    /**
     * Columns that are stored as real database columns rather than inside the
     * `data` JSON blob. Everything listed here must exist on the `tenants` table.
     *
     * @return array<int, string>
     */
    public static function getCustomColumns(): array
    {
        return [
            'id',
            'name',
            'plan_id',
            'trial_ends_at',
            'suspended_at',
            'trial_notices',
            'owner_name',
            'owner_email',
            // Cashier billing columns (wired up in the billing phase):
            'stripe_id',
            'pm_type',
            'pm_last_four',
            // Stripe Connect columns (per-tenant donation payouts):
            'stripe_connect_id',
            'stripe_connect_charges_enabled',
            'stripe_connect_details_submitted',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'trial_ends_at' => 'datetime',
            'suspended_at' => 'datetime',
            'trial_notices' => 'array',
            'stripe_connect_charges_enabled' => 'boolean',
            'stripe_connect_details_submitted' => 'boolean',
        ];
    }

    /**
     * Whether a trial-lifecycle notice (e.g. "reminder_3", "payment_required")
     * has already been sent to this workspace.
     */
    public function trialNoticeSent(string $key): bool
    {
        return in_array($key, (array) ($this->trial_notices ?? []), true);
    }

    /**
     * Mark a trial-lifecycle notice as sent so the automation never repeats it.
     */
    public function markTrialNotice(string $key): void
    {
        $notices = (array) ($this->trial_notices ?? []);
        $notices[] = $key;
        $this->forceFill(['trial_notices' => array_values(array_unique($notices))])->save();
    }

    /**
     * Whether this tenant has a fully onboarded Stripe Connect account that can
     * accept charges — the precondition for routing donations to its own payouts.
     */
    public function connectReady(): bool
    {
        return filled($this->stripe_connect_id) && $this->stripe_connect_charges_enabled;
    }

    /**
     * Whether the tenant has an active paid subscription with EITHER billing
     * provider (Stripe Cashier or Paddle Cashier). Trials are handled separately.
     */
    public function hasActiveSubscription(): bool
    {
        return $this->subscribed() || $this->paddleSubscribed();
    }

    /**
     * The subscription plan this tenant is currently on (central DB).
     *
     * @return BelongsTo<Plan, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Whether the tenant has been suspended by a platform administrator.
     */
    public function isSuspended(): bool
    {
        return $this->suspended_at !== null;
    }

    /**
     * Whether the org has completed the post-signup onboarding wizard.
     */
    public function isOnboarded(): bool
    {
        return filled($this->onboarded_at);
    }

    /**
     * Tax-receipt configuration (stored in the tenant `data` JSON).
     *
     * @return array{tax_id: string|null, statement: string|null, enabled: bool}
     */
    public function receiptSettings(): array
    {
        return [
            'tax_id' => is_string($this->tax_id) ? $this->tax_id : null,
            'statement' => is_string($this->receipt_statement) ? $this->receipt_statement : null,
            'enabled' => (bool) ($this->receipts_enabled ?? true),
        ];
    }

    /**
     * Mark onboarding as complete (stored in the tenant `data` JSON).
     */
    public function markOnboarded(): void
    {
        $this->forceFill(['onboarded_at' => now()->toIso8601String()])->save();
    }

    /**
     * Whether the tenant's current plan unlocks the given feature flag. Falls
     * back to the platform defaults when the tenant has no plan yet (trial).
     */
    public function planAllows(string $flag): bool
    {
        $plan = $this->plan;

        if ($plan) {
            return $plan->allowsFeature($flag);
        }

        return (bool) (PlanFeatures::defaults()['flags'][$flag] ?? false);
    }

    /**
     * The numeric cap for the given limit key on the tenant's plan, or null for
     * unlimited (also null when no plan / default is unlimited).
     */
    public function planLimit(string $key): ?int
    {
        $plan = $this->plan;

        if ($plan) {
            return $plan->limit($key);
        }

        $default = PlanFeatures::defaults()['limits'][$key] ?? null;

        return $default === null ? null : (int) $default;
    }

    /**
     * Whether adding one more of the given resource stays within the plan limit.
     * Unlimited (null) always passes.
     */
    public function withinLimit(string $key, int $current): bool
    {
        $limit = $this->planLimit($key);

        return $limit === null || $current < $limit;
    }

    /**
     * The tenant permissions unlocked by the current plan (used to gate spatie
     * permission checks). Falls back to the platform defaults during trials.
     *
     * @return array<int, string>
     */
    public function planPermissions(): array
    {
        $plan = $this->plan;

        if ($plan) {
            return $plan->gatedPermissions();
        }

        return PlanFeatures::defaults()['permissions'];
    }

    /**
     * The tenant's subdomain label (e.g. "acme"), as stored in the domains table.
     * stancl's subdomain identification matches on this label, not the FQDN.
     */
    public function subdomain(): ?string
    {
        return $this->domains()->value('domain');
    }

    /**
     * The primary central domain the platform is served from (e.g. "localhost").
     */
    public static function centralDomain(): string
    {
        return config('tenancy.central_domains')[0];
    }

    /**
     * The tenant's fully-qualified hostname, e.g. "acme.localhost".
     */
    public function hostname(): ?string
    {
        $subdomain = $this->subdomain();

        return $subdomain ? $subdomain.'.'.static::centralDomain() : null;
    }

    /**
     * The tenant's absolute base URL, preserving the scheme and port from APP_URL
     * (so e.g. http://acme.localhost:8000 during local development).
     */
    public function url(string $path = '/'): ?string
    {
        $hostname = $this->hostname();

        if ($hostname === null) {
            return null;
        }

        $base = parse_url((string) config('app.url'));
        $scheme = $base['scheme'] ?? 'http';
        $port = isset($base['port']) ? ':'.$base['port'] : '';

        return $scheme.'://'.$hostname.$port.'/'.ltrim($path, '/');
    }
}
