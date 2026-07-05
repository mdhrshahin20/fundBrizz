<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform-staff role (central DB). Maps a role name to the permission groups
 * it can access. Built-in roles carry is_system = true (undeletable).
 *
 * @property int $id
 * @property string $name
 * @property string $label
 * @property array<int, string> $permissions
 * @property bool $is_system
 */
class PlatformRole extends Model
{
    use CentralConnection;

    /**
     * Roles whose permissions are always "everything" and can't be edited/removed.
     */
    public const LOCKED = ['owner', 'super_admin'];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_system' => 'boolean',
        ];
    }

    public function isLocked(): bool
    {
        return in_array($this->name, self::LOCKED, true);
    }
}
