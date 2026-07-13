<?php

namespace App\Models;

use App\Support\BrandFonts;
use App\Support\PlanFeatures;
use App\Support\PlatformSettings;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Laravel\Cashier\Billable as StripeBillable;
use Laravel\Paddle\Billable as PaddleBillable;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Concerns\HasDomains;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;
use Stancl\Tenancy\Database\TenantCollection;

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
 * @property int|null $enterprise_account_id org-of-orgs grouping (central column)
 * @property string|null $primary_color virtual (data JSON) — org brand colour
 * @property string|null $logo_url virtual (data JSON) — org logo URL (legacy / external)
 * @property string|null $logo_path virtual (data JSON) — uploaded logo asset path
 * @property string|null $banner_path virtual (data JSON) — uploaded banner asset path
 * @property string|null $favicon_path virtual (data JSON) — uploaded favicon asset path
 * @property string|null $email_header_path virtual (data JSON) — uploaded email header asset path
 * @property string|null $social_preview_path virtual (data JSON) — uploaded social share image path
 * @property string|null $secondary_color virtual (data JSON) — org secondary brand colour
 * @property string|null $font virtual (data JSON) — chosen typeface key
 * @property bool|null $dark_mode virtual (data JSON) — prefer dark public pages
 * @property string|null $tagline virtual (data JSON) — org tagline
 * @property string|null $description virtual (data JSON) — org description
 * @property string|null $timezone virtual (data JSON) — org timezone
 * @property string|null $currency virtual (data JSON) — org display currency
 * @property string|null $phone virtual (data JSON) — customer contact phone
 * @property string|null $country virtual (data JSON) — customer country (ISO-3166 alpha-2)
 * @property string|null $language virtual (data JSON) — customer preferred language
 * @property string|null $org_type virtual (data JSON) — business discovery: org category
 * @property string|null $team_size virtual (data JSON) — business discovery: team size band
 * @property string|null $expected_raise virtual (data JSON) — business discovery: fundraising ambition band
 * @property string|null $referral_source virtual (data JSON) — how the org found the platform
 * @property string|null $custom_domain virtual (data JSON) — requested white-label domain (FQDN)
 * @property string|null $custom_domain_token virtual (data JSON) — DNS TXT ownership-verification token
 * @property string|null $custom_domain_verified_at virtual (data JSON) — custom-domain verification timestamp
 * @property string|null $onboarded_at virtual (data JSON) — onboarding completion timestamp
 * @property bool|null $white_label_hide_credit virtual (data JSON) — hide the platform credit (white-label plans only)
 * @property string|null $white_label_support_email virtual (data JSON) — donor-facing support address shown in footers
 * @property string|null $white_label_footer_note virtual (data JSON) — custom footer line on hosted pages + emails
 * @property bool|null $sso_enabled virtual (data JSON) — OIDC single sign-on toggle
 * @property string|null $sso_issuer virtual (data JSON) — OIDC issuer / discovery base URL
 * @property string|null $sso_client_id virtual (data JSON) — OIDC client id
 * @property string|null $sso_client_secret virtual (data JSON) — OIDC client secret (encrypted)
 * @property string|null $sso_allowed_domain virtual (data JSON) — restrict sign-in to this email domain
 * @property string|null $sso_default_role virtual (data JSON) — role granted to JIT-provisioned members
 * @property string|null $tax_id virtual (data JSON) — org tax / charity number
 * @property string|null $receipt_statement virtual (data JSON) — receipt footer statement
 * @property bool|null $receipts_enabled virtual (data JSON) — issue tax receipts
 * @property bool|null $email_notifications_enabled virtual (data JSON) — master switch for tenant emails
 * @property string|null $email_from_name virtual (data JSON) — outbound email "from" name
 * @property string|null $email_from_address virtual (data JSON) — outbound email "from" address
 * @property string|null $email_reply_to virtual (data JSON) — outbound email reply-to address
 * @property string|null $home_headline virtual (data JSON) — public home hero headline
 * @property string|null $home_subheadline virtual (data JSON) — public home hero subheadline
 * @property string|null $home_cta_label virtual (data JSON) — public home CTA button label
 * @property string|null $home_about_title virtual (data JSON) — public home about-section title
 * @property string|null $home_about_body virtual (data JSON) — public home about-section body
 * @property bool|null $home_show_stats virtual (data JSON) — show the stats strip
 * @property bool|null $home_show_featured virtual (data JSON) — show the featured campaign
 * @property bool|null $home_show_faq virtual (data JSON) — show the FAQ section
 * @property string|null $home_featured_slug virtual (data JSON) — chosen featured campaign slug
 * @property string|null $seo_title virtual (data JSON) — public site meta title override
 * @property string|null $seo_description virtual (data JSON) — public site meta description override
 * @property string|null $seo_keywords virtual (data JSON) — public site meta keywords
 * @property bool|null $seo_indexable virtual (data JSON) — allow search engines to index
 * @property array<int, array{question: string, answer: string}>|null $faqs virtual (data JSON) — public FAQ entries
 * @property array<int, array{platform: string, url: string}>|null $social_links virtual (data JSON) — social profile links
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
     * Resolve a stored branding-asset path to its public URL (host-agnostic, from
     * the shared /storage symlink), or null.
     */
    private function brandingAssetUrl(string $attribute): ?string
    {
        $path = $this->getAttribute($attribute);

        return is_string($path) && $path !== '' ? '/storage/branding/'.$path : null;
    }

    /**
     * The logo URL — an uploaded asset takes precedence over a legacy logo URL.
     */
    public function logoUrl(): ?string
    {
        return $this->brandingAssetUrl('logo_path')
            ?? (is_string($this->logo_url) ? $this->logo_url : null);
    }

    public function bannerUrl(): ?string
    {
        return $this->brandingAssetUrl('banner_path');
    }

    public function faviconUrl(): ?string
    {
        return $this->brandingAssetUrl('favicon_path');
    }

    public function emailHeaderUrl(): ?string
    {
        return $this->brandingAssetUrl('email_header_path');
    }

    public function socialPreviewUrl(): ?string
    {
        return $this->brandingAssetUrl('social_preview_path');
    }

    public function secondaryColor(): ?string
    {
        $color = $this->secondary_color;

        return is_string($color) && $color !== '' ? $color : null;
    }

    /**
     * The chosen font key, defaulting to the system stack.
     */
    public function fontKey(): string
    {
        $font = $this->font;

        return BrandFonts::isValid(is_string($font) ? $font : null)
            ? (string) $font
            : 'system';
    }

    public function darkMode(): bool
    {
        return (bool) $this->dark_mode;
    }

    /**
     * Branding + identity settings surfaced to the frontend (hosted pages,
     * sidebar, previews).
     *
     * @return array{primary_color: string, secondary_color: string|null, logo_url: string|null, banner_url: string|null, favicon_url: string|null, social_preview_url: string|null, font: string, font_stack: string, font_google: string|null, dark_mode: bool, tagline: string|null}
     */
    public function branding(): array
    {
        $fontKey = $this->fontKey();

        return [
            'primary_color' => $this->primaryColor(),
            'secondary_color' => $this->secondaryColor(),
            'logo_url' => $this->logoUrl(),
            'banner_url' => $this->bannerUrl(),
            'favicon_url' => $this->faviconUrl(),
            'social_preview_url' => $this->socialPreviewUrl(),
            'font' => $fontKey,
            'font_stack' => BrandFonts::FONTS[$fontKey]['stack'],
            'font_google' => BrandFonts::FONTS[$fontKey]['google'],
            'dark_mode' => $this->darkMode(),
            'tagline' => is_string($this->tagline) ? $this->tagline : null,
        ];
    }

    /**
     * The resolved white-label configuration for donor-facing surfaces (hosted
     * pages + emails). Every custom setting is gated on the plan entitlement:
     * workspaces without {@see PlanFeatures::WHITE_LABEL} always show the
     * platform credit and ignore the custom sender/footer overrides.
     *
     * @return array{
     *     enabled: bool,
     *     show_platform_credit: bool,
     *     platform_name: string,
     *     platform_url: string,
     *     support_email: string|null,
     *     footer_note: string|null
     * }
     */
    public function whiteLabel(): array
    {
        $allowed = $this->planAllows(PlanFeatures::WHITE_LABEL);

        $hideCredit = $allowed && (bool) $this->white_label_hide_credit;
        $supportEmail = $allowed && is_string($this->white_label_support_email) && $this->white_label_support_email !== ''
            ? $this->white_label_support_email
            : null;
        $footerNote = $allowed && is_string($this->white_label_footer_note) && $this->white_label_footer_note !== ''
            ? $this->white_label_footer_note
            : null;

        return [
            'enabled' => $allowed,
            'show_platform_credit' => ! $hideCredit,
            'platform_name' => (string) PlatformSettings::get('platform_name'),
            'platform_url' => url('/'),
            'support_email' => $supportEmail,
            'footer_note' => $footerNote,
        ];
    }

    /**
     * Whether OIDC single sign-on is fully configured and unlocked for this
     * workspace (plan feature + enabled + issuer/client credentials present).
     */
    public function ssoActive(): bool
    {
        return $this->planAllows(PlanFeatures::SSO)
            && (bool) $this->sso_enabled
            && is_string($this->sso_issuer) && $this->sso_issuer !== ''
            && is_string($this->sso_client_id) && $this->sso_client_id !== ''
            && is_string($this->sso_client_secret) && $this->sso_client_secret !== '';
    }

    /**
     * The decrypted OIDC client secret, or null when unset/undecryptable.
     */
    public function ssoClientSecret(): ?string
    {
        $stored = $this->sso_client_secret;

        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null;
        }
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
            // Org-of-orgs: the enterprise account this workspace belongs to.
            'enterprise_account_id',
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
     * The enterprise account (org-of-orgs group) this workspace belongs to, if
     * any (central DB).
     *
     * @return BelongsTo<EnterpriseAccount, $this>
     */
    public function enterpriseAccount(): BelongsTo
    {
        return $this->belongsTo(EnterpriseAccount::class);
    }

    /**
     * The sibling workspaces sharing this tenant's enterprise account (including
     * this one), ordered by name. Empty when the workspace isn't in a group.
     */
    public function groupWorkspaces(): TenantCollection
    {
        if ($this->enterprise_account_id === null) {
            return new TenantCollection;
        }

        return self::query()
            ->where('enterprise_account_id', $this->enterprise_account_id)
            ->orderBy('name')
            ->get();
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
     * The tenant's outbound email configuration (stored in the tenant `data`
     * JSON). `from_address` null → the platform default (config mail.from) is used.
     *
     * @return array{enabled: bool, from_name: string, from_address: string|null, reply_to: string|null}
     */
    public function emailSettings(): array
    {
        $fromName = $this->getAttribute('email_from_name');
        $fromAddress = $this->getAttribute('email_from_address');
        $replyTo = $this->getAttribute('email_reply_to');

        return [
            'enabled' => (bool) ($this->getAttribute('email_notifications_enabled') ?? true),
            'from_name' => is_string($fromName) && $fromName !== '' ? $fromName : (string) $this->name,
            'from_address' => is_string($fromAddress) && $fromAddress !== '' ? $fromAddress : null,
            'reply_to' => is_string($replyTo) && $replyTo !== '' ? $replyTo : null,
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
        // A tenant may also have a connected custom-domain row (an FQDN with
        // dots); the subdomain is the bare label, so ignore dotted entries.
        return $this->domains()
            ->where('domain', 'not like', '%.%')
            ->value('domain');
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
        $port = $base['port'] ?? null;

        // If APP_URL omits the port (e.g. `http://localhost`) but we're serving on
        // a non-standard port (e.g. `php artisan serve` on :8000), inherit the
        // current request's port so cross-domain redirects (central → tenant
        // subdomain) point at a host that's actually listening. Standard ports
        // (and request-less console contexts, which report 80) fall through to
        // whatever APP_URL specifies.
        if ($port === null) {
            $requestPort = (int) request()->getPort();

            if (! in_array($requestPort, [0, 80, 443], true)) {
                $port = $requestPort;
            }
        }

        $portPart = $port !== null ? ':'.$port : '';

        return $scheme.'://'.$hostname.$portPart.'/'.ltrim($path, '/');
    }

    /**
     * The custom domain the tenant wants to serve their site from (e.g.
     * "donate.acme.org"), or null if none has been requested.
     */
    public function customDomain(): ?string
    {
        $domain = $this->custom_domain;

        return is_string($domain) && $domain !== '' ? $domain : null;
    }

    /**
     * Whether the custom domain has passed ownership verification (and is thus
     * live in the `domains` table, resolving to this tenant).
     */
    public function customDomainVerified(): bool
    {
        return $this->customDomain() !== null && $this->custom_domain_verified_at !== null;
    }

    /**
     * Connection state for the custom domain: none | pending | active.
     */
    public function customDomainStatus(): string
    {
        if ($this->customDomain() === null) {
            return 'none';
        }

        return $this->customDomainVerified() ? 'active' : 'pending';
    }
}
