<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A runtime feature flag (central DB). Evaluated per-workspace by the engine so a
 * feature can be rolled out gradually, targeted, or killed without a deploy.
 *
 * @property int $id
 * @property string $key
 * @property string $name
 * @property string|null $description
 * @property string $status
 * @property int $rollout_percentage
 * @property list<string>|null $enabled_tenants
 * @property list<string>|null $disabled_tenants
 * @property bool $is_active
 */
class FeatureFlag extends Model
{
    use CentralConnection;

    public const STATUS_ON = 'on';

    public const STATUS_OFF = 'off';

    public const STATUS_PARTIAL = 'partial';

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rollout_percentage' => 'integer',
            'enabled_tenants' => 'array',
            'disabled_tenants' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Whether this flag is enabled for a given workspace (null = central / no
     * workspace context). Resolution order: kill switch → off → per-workspace
     * deny → per-workspace allow → on → deterministic percentage bucket.
     */
    public function isEnabledFor(?string $tenantId): bool
    {
        // Kill switch overrides everything.
        if (! $this->is_active) {
            return false;
        }

        // Explicit per-workspace targeting beats the global status.
        if ($tenantId !== null) {
            if (in_array($tenantId, $this->disabled_tenants ?? [], true)) {
                return false;
            }

            if (in_array($tenantId, $this->enabled_tenants ?? [], true)) {
                return true;
            }
        }

        if ($this->status === self::STATUS_OFF) {
            return false;
        }

        if ($this->status === self::STATUS_ON) {
            return true;
        }

        // Partial rollout: a stable per-workspace bucket in [0, 100).
        if ($tenantId === null) {
            return false;
        }

        return $this->bucket($tenantId) < $this->rollout_percentage;
    }

    /**
     * A deterministic 0–99 bucket for a workspace, stable across requests so a
     * workspace's rollout membership never flickers.
     */
    private function bucket(string $tenantId): int
    {
        return (int) (crc32($this->key.':'.$tenantId) % 100);
    }
}
