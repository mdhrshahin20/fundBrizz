<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Laravel\Cashier\Billable;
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
 * @property \Illuminate\Support\Carbon|null $trial_ends_at
 * @property \Illuminate\Support\Carbon|null $suspended_at
 * @property string|null $owner_name
 * @property string|null $owner_email
 */
class Tenant extends BaseTenant implements TenantWithDatabase
{
    use Billable;
    use HasDatabase;
    use HasDomains;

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
            'owner_name',
            'owner_email',
            // Cashier billing columns (wired up in the billing phase):
            'stripe_id',
            'pm_type',
            'pm_last_four',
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
        ];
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
