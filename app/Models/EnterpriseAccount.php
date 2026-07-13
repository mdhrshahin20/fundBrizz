<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * An org-of-orgs grouping (central DB): a parent enterprise that owns several
 * tenant workspaces and gets a combined overview across all of them.
 *
 * @property int $id
 * @property string $name
 * @property string|null $owner_email
 */
class EnterpriseAccount extends Model
{
    use CentralConnection;

    protected $guarded = [];

    /**
     * The tenant workspaces belonging to this enterprise account.
     *
     * @return HasMany<Tenant, $this>
     */
    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class, 'enterprise_account_id');
    }
}
