<?php

namespace Database\Seeders;

use App\Support\RolesAndPermissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds a freshly-created tenant database with its default roles & permissions.
 * Runs automatically when a tenant is created (see TenancyServiceProvider's
 * TenantCreated pipeline) and executes inside the tenant's database context.
 */
class TenantDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RolesAndPermissions::permissions() as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (RolesAndPermissions::roles() as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
