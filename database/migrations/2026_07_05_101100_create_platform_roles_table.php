<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dynamic platform-staff roles (central DB). Each role selects a subset of the
 * fixed permission groups. The built-in roles are seeded here so existing
 * behaviour is preserved; super-admins can then add/edit/remove roles.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();      // slug used on users.platform_role
            $table->string('label');
            $table->json('permissions');           // list of permission-group keys
            $table->boolean('is_system')->default(false); // built-in (undeletable)
            $table->timestamps();
        });

        $all = ['Billing', 'Customers', 'Plans', 'Coupons', 'Invoices', 'Settings', 'Analytics', 'Logs'];
        $now = now();

        $seed = [
            ['owner', 'Owner', $all],
            ['super_admin', 'Super admin', $all],
            ['finance', 'Finance', ['Billing', 'Invoices', 'Analytics']],
            ['support', 'Support', ['Customers', 'Logs']],
            ['developer', 'Developer', ['Settings', 'Logs']],
            ['viewer', 'Viewer', ['Analytics']],
        ];

        foreach ($seed as [$name, $label, $permissions]) {
            DB::table('platform_roles')->insert([
                'name' => $name,
                'label' => $label,
                'permissions' => json_encode($permissions),
                'is_system' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_roles');
    }
};
