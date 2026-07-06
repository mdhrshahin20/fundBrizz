<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * Central email → workspace index (see the migration). One row per (workspace,
 * email); the same email may belong to several workspaces.
 *
 * @property int $id
 * @property string $tenant_id
 * @property string $email
 * @property string $tenant_user_id
 */
class TenantUserDirectory extends Model
{
    use CentralConnection;

    protected $table = 'tenant_user_directory';

    protected $guarded = [];
}
