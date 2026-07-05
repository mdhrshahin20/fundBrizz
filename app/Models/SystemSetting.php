<?php

namespace App\Models;

use App\Support\PlatformSettings;
use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A single platform-level key/value setting (central DB). Read through
 * {@see PlatformSettings}; uses the central connection so it is
 * reachable from tenant subdomains too.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 */
class SystemSetting extends Model
{
    use CentralConnection;

    protected $guarded = [];
}
