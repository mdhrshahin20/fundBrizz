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
                self::BILLING_VIEW,
                self::SETTINGS_VIEW,
                self::SETTINGS_MANAGE,
            ],
            self::MEMBER => [
                self::MEMBERS_VIEW,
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
}
