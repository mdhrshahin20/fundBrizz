<?php

namespace App\Support;

/**
 * Canonical roles & permissions seeded into every tenant database. This is the
 * single source of truth used by the tenant seeder, member management, and tests.
 *
 * Permissions are intentionally business-agnostic building blocks — extend the
 * PERMISSIONS list and the ROLES map as your product grows.
 */
final class RolesAndPermissions
{
    // Roles
    public const OWNER = 'Owner';

    public const ADMIN = 'Admin';

    public const MEMBER = 'Member';

    // Permissions
    public const MEMBERS_VIEW = 'members.view';

    public const MEMBERS_INVITE = 'members.invite';

    public const MEMBERS_UPDATE = 'members.update';

    public const MEMBERS_DELETE = 'members.delete';

    public const CAMPAIGNS_VIEW = 'campaigns.view';

    public const CAMPAIGNS_CREATE = 'campaigns.create';

    public const CAMPAIGNS_UPDATE = 'campaigns.update';

    public const CAMPAIGNS_DELETE = 'campaigns.delete';

    public const DONORS_VIEW = 'donors.view';

    public const DONORS_CREATE = 'donors.create';

    public const DONORS_UPDATE = 'donors.update';

    public const DONORS_DELETE = 'donors.delete';

    public const DONATIONS_VIEW = 'donations.view';

    public const DONATIONS_CREATE = 'donations.create';

    public const DONATIONS_DELETE = 'donations.delete';

    public const BILLING_VIEW = 'billing.view';

    public const BILLING_MANAGE = 'billing.manage';

    public const SETTINGS_VIEW = 'settings.view';

    public const SETTINGS_MANAGE = 'settings.manage';

    /**
     * Every permission that exists in a tenant.
     *
     * @return array<int, string>
     */
    public static function permissions(): array
    {
        return [
            self::MEMBERS_VIEW,
            self::MEMBERS_INVITE,
            self::MEMBERS_UPDATE,
            self::MEMBERS_DELETE,
            self::CAMPAIGNS_VIEW,
            self::CAMPAIGNS_CREATE,
            self::CAMPAIGNS_UPDATE,
            self::CAMPAIGNS_DELETE,
            self::DONORS_VIEW,
            self::DONORS_CREATE,
            self::DONORS_UPDATE,
            self::DONORS_DELETE,
            self::DONATIONS_VIEW,
            self::DONATIONS_CREATE,
            self::DONATIONS_DELETE,
            self::BILLING_VIEW,
            self::BILLING_MANAGE,
            self::SETTINGS_VIEW,
            self::SETTINGS_MANAGE,
        ];
    }

    /**
     * Role => permissions map. The Owner implicitly receives every permission.
     *
     * @return array<string, array<int, string>>
     */
    public static function roles(): array
    {
        return [
            self::OWNER => self::permissions(),
            self::ADMIN => [
                self::MEMBERS_VIEW,
                self::MEMBERS_INVITE,
                self::MEMBERS_UPDATE,
                self::MEMBERS_DELETE,
                self::CAMPAIGNS_VIEW,
                self::CAMPAIGNS_CREATE,
                self::CAMPAIGNS_UPDATE,
                self::CAMPAIGNS_DELETE,
                self::DONORS_VIEW,
                self::DONORS_CREATE,
                self::DONORS_UPDATE,
                self::DONORS_DELETE,
                self::DONATIONS_VIEW,
                self::DONATIONS_CREATE,
                self::DONATIONS_DELETE,
                self::BILLING_VIEW,
                self::SETTINGS_VIEW,
                self::SETTINGS_MANAGE,
            ],
            self::MEMBER => [
                self::MEMBERS_VIEW,
                self::CAMPAIGNS_VIEW,
                self::DONORS_VIEW,
                self::DONATIONS_VIEW,
                self::SETTINGS_VIEW,
            ],
        ];
    }

    /**
     * Role names that can be assigned to members through the UI.
     *
     * @return array<int, string>
     */
    public static function assignableRoles(): array
    {
        return array_keys(self::roles());
    }

    /**
     * The three built-in roles. These may have their permissions customised
     * (except Owner) but can never be deleted.
     *
     * @return array<int, string>
     */
    public static function coreRoles(): array
    {
        return [self::OWNER, self::ADMIN, self::MEMBER];
    }

    /**
     * Permissions organised into labelled groups for the roles matrix UI.
     *
     * @return array<int, array{label: string, permissions: array<int, array{key: string, label: string}>}>
     */
    public static function permissionGroups(): array
    {
        $groups = [
            'Members' => [self::MEMBERS_VIEW, self::MEMBERS_INVITE, self::MEMBERS_UPDATE, self::MEMBERS_DELETE],
            'Campaigns' => [self::CAMPAIGNS_VIEW, self::CAMPAIGNS_CREATE, self::CAMPAIGNS_UPDATE, self::CAMPAIGNS_DELETE],
            'Donors' => [self::DONORS_VIEW, self::DONORS_CREATE, self::DONORS_UPDATE, self::DONORS_DELETE],
            'Donations' => [self::DONATIONS_VIEW, self::DONATIONS_CREATE, self::DONATIONS_DELETE],
            'Billing' => [self::BILLING_VIEW, self::BILLING_MANAGE],
            'Settings' => [self::SETTINGS_VIEW, self::SETTINGS_MANAGE],
        ];

        $actionLabels = [
            'view' => 'View',
            'create' => 'Create',
            'invite' => 'Invite',
            'update' => 'Edit',
            'delete' => 'Delete',
            'manage' => 'Manage',
        ];

        return array_map(fn (string $label, array $permissions): array => [
            'label' => $label,
            'permissions' => array_map(fn (string $permission): array => [
                'key' => $permission,
                'label' => $actionLabels[explode('.', $permission)[1] ?? ''] ?? ucfirst($permission),
            ], $permissions),
        ], array_keys($groups), $groups);
    }
}
