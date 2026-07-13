<?php

namespace App\Support;

/**
 * Canonical catalogue of everything a plan can control (its "entitlements"):
 *
 *  - FLAGS       : boolean feature toggles a tenant either has or doesn't.
 *  - LIMITS      : numeric caps (null value on a plan == unlimited). Each limit
 *                  declares a unit so the editor + usage screens can render it.
 *  - gated perms : the subset of tenant permissions (see RolesAndPermissions)
 *                  that a plan can switch on/off. A gated permission is granted
 *                  only when BOTH the user's role has it AND the plan unlocks it.
 *
 * This is the single source of truth for the plan editor (super-admin), the
 * entitlements enforcement on the Plan/Tenant models, and the tenant frontend.
 * Extend these lists as the product grows.
 */
final class PlanFeatures
{
    // Feature flag keys.
    public const API_ACCESS = 'api_access';

    public const CUSTOM_DOMAIN = 'custom_domain';

    public const ADVANCED_ROLES = 'advanced_roles';

    public const AUDIT_LOG = 'audit_log';

    public const PRIORITY_SUPPORT = 'priority_support';

    public const WHITE_LABEL = 'white_label';

    public const ADVANCED_ANALYTICS = 'advanced_analytics';

    public const INTEGRATIONS = 'integrations';

    public const SSO = 'sso';

    public const DATA_EXPORT = 'data_export';

    public const DATA_IMPORT = 'data_import';

    public const AI_ASSISTANT = 'ai_assistant';

    public const MULTI_WORKSPACE = 'multi_workspace';

    // Usage limit keys.
    public const LIMIT_MEMBERS = 'members';

    public const LIMIT_WORKSPACES = 'workspaces';

    public const LIMIT_CAMPAIGNS = 'campaigns';

    public const LIMIT_DONORS = 'donors';

    public const LIMIT_STORAGE = 'storage_mb';

    public const LIMIT_API_CALLS = 'api_calls';

    public const LIMIT_AI_CREDITS = 'ai_credits';

    public const LIMIT_EMAIL_SENDS = 'email_sends';

    public const LIMIT_CUSTOM_DOMAINS = 'custom_domains';

    public const LIMIT_WEBHOOKS = 'webhooks';

    public const LIMIT_AUTOMATIONS = 'automations';

    public const LIMIT_FILE_UPLOAD = 'file_upload_mb';

    /**
     * Every feature flag with a human label, keyed by flag key.
     *
     * @return array<string, string>
     */
    public static function flags(): array
    {
        return [
            self::API_ACCESS => 'API access',
            self::WHITE_LABEL => 'White label / custom branding',
            self::PRIORITY_SUPPORT => 'Priority support',
            self::ADVANCED_ANALYTICS => 'Advanced analytics',
            self::INTEGRATIONS => 'Integrations',
            self::SSO => 'SSO',
            self::AI_ASSISTANT => 'AI Assistant',
            self::MULTI_WORKSPACE => 'Multi-workspace (org-of-orgs)',
            self::AUDIT_LOG => 'Audit logs',
            self::ADVANCED_ROLES => 'Roles & permissions',
            self::CUSTOM_DOMAIN => 'Custom domain',
            self::DATA_EXPORT => 'Export',
            self::DATA_IMPORT => 'Import',
        ];
    }

    /**
     * Every usage limit with a human label, keyed by limit key.
     *
     * @return array<string, string>
     */
    public static function limits(): array
    {
        return array_map(fn (array $meta): string => $meta['label'], self::limitMeta());
    }

    /**
     * Limit metadata: label + unit suffix, keyed by limit key. `unit` is a short
     * suffix ('' for plain counts) shown next to the number in the UI.
     *
     * @return array<string, array{label: string, unit: string}>
     */
    public static function limitMeta(): array
    {
        return [
            self::LIMIT_MEMBERS => ['label' => 'Users', 'unit' => ''],
            self::LIMIT_WORKSPACES => ['label' => 'Workspaces', 'unit' => ''],
            self::LIMIT_CAMPAIGNS => ['label' => 'Campaigns', 'unit' => ''],
            self::LIMIT_DONORS => ['label' => 'Donors', 'unit' => ''],
            self::LIMIT_STORAGE => ['label' => 'Storage', 'unit' => 'MB'],
            self::LIMIT_API_CALLS => ['label' => 'API calls', 'unit' => '/mo'],
            self::LIMIT_AI_CREDITS => ['label' => 'AI credits', 'unit' => '/mo'],
            self::LIMIT_EMAIL_SENDS => ['label' => 'Email sends', 'unit' => '/mo'],
            self::LIMIT_CUSTOM_DOMAINS => ['label' => 'Custom domains', 'unit' => ''],
            self::LIMIT_WEBHOOKS => ['label' => 'Webhooks', 'unit' => ''],
            self::LIMIT_AUTOMATIONS => ['label' => 'Automations', 'unit' => ''],
            self::LIMIT_FILE_UPLOAD => ['label' => 'File upload size', 'unit' => 'MB'],
        ];
    }

    /**
     * Tenant permissions that a plan is allowed to gate. Permissions NOT in this
     * list are always available (role-permitting) regardless of plan.
     *
     * @return array<int, string>
     */
    public static function gatedPermissions(): array
    {
        return [
            RolesAndPermissions::MEMBERS_INVITE,
            RolesAndPermissions::MEMBERS_UPDATE,
            RolesAndPermissions::MEMBERS_DELETE,
            RolesAndPermissions::BILLING_MANAGE,
        ];
    }

    /**
     * Whether the given permission is subject to plan gating.
     */
    public static function isGatedPermission(string $permission): bool
    {
        return in_array($permission, self::gatedPermissions(), true);
    }

    /**
     * The entitlements a tenant falls back to when it has no plan assigned yet
     * (e.g. during the trial before checkout). Deliberately generous so trials
     * feel complete; tighten to taste.
     *
     * @return array{flags: array<string, bool>, limits: array<string, int|null>, permissions: array<int, string>}
     */
    public static function defaults(): array
    {
        return [
            'flags' => array_fill_keys(array_keys(self::flags()), false),
            'limits' => array_fill_keys(array_keys(self::limits()), null),
            'permissions' => self::gatedPermissions(),
        ];
    }
}
