<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\PlanFeatures;
use App\Support\PlatformRoles;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Contracts\Permission;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property Carbon|null $tour_completed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    // Roles & permissions apply to tenant users (the tables live in the tenant
    // database). We alias spatie's permission check so we can short-circuit it
    // in the central context, where those tables don't exist.
    use HasRoles {
        checkPermissionTo as protected spatieCheckPermissionTo;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'tour_completed_at' => 'datetime',
            'is_super_admin' => 'boolean',
        ];
    }

    /**
     * This central operator's platform-staff role label (defaults by super-admin
     * flag when unset).
     */
    public function platformRole(): string
    {
        $role = $this->getAttribute('platform_role');

        if (is_string($role) && $role !== '') {
            return $role;
        }

        return $this->isSuperAdmin() ? 'super_admin' : 'viewer';
    }

    /**
     * Whether this central user operates the platform at all (super-admin or an
     * explicitly assigned staff role).
     */
    public function isPlatformStaff(): bool
    {
        return $this->isSuperAdmin() || filled($this->getAttribute('platform_role'));
    }

    /**
     * Whether this operator may access a given platform permission group.
     */
    public function canAccessPlatformGroup(string $group): bool
    {
        return $this->isSuperAdmin()
            || PlatformRoles::roleCan($this->platformRole(), $group);
    }

    /**
     * The permission groups this operator can access (all, for super-admins).
     *
     * @return list<string>
     */
    public function platformGroups(): array
    {
        if ($this->isSuperAdmin()) {
            return PlatformRoles::GROUPS;
        }

        return $this->isPlatformStaff()
            ? PlatformRoles::groupsFor($this->platformRole())
            : [];
    }

    /**
     * Whether this (central) user operates the platform super-admin panel.
     */
    public function isSuperAdmin(): bool
    {
        return (bool) ($this->is_super_admin ?? false);
    }

    /**
     * Guard spatie's permission resolution so gate checks on the central domain
     * (where the permission tables don't exist) never hit the database, and
     * enforce plan-wise gating: a gateable permission requires BOTH the user's
     * role to grant it AND the tenant's plan to unlock it.
     *
     * @param  Permission|string|int  $permission
     * @param  string|null  $guardName
     */
    public function checkPermissionTo($permission, $guardName = null): bool
    {
        if (! tenancy()->initialized) {
            return false;
        }

        if (! $this->spatieCheckPermissionTo($permission, $guardName)) {
            return false;
        }

        // Plan gating only applies to string permission names that the platform
        // has marked as gateable (see PlanFeatures). Everything else passes.
        if (is_string($permission) && PlanFeatures::isGatedPermission($permission)) {
            return in_array($permission, tenant()->planPermissions(), true);
        }

        return true;
    }
}
