<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A tenant's API key for the public REST API (tenant DB). Only the SHA-256 hash
 * is stored; the plaintext token is revealed once at creation.
 *
 * @property int $id
 * @property string $name
 * @property string $prefix
 * @property string $token_hash
 * @property array<int, string> $scopes
 * @property bool $is_active
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $created_at
 */
class TenantApiKey extends Model
{
    protected $table = 'api_keys';

    /** Granular permissions a key can be granted. */
    public const SCOPES = [
        'campaigns:read',
        'donors:read',
        'donors:write',
        'donations:read',
        'donations:write',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'scopes' => 'array',
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /**
     * Mint a new key, returning the model and the one-time plaintext token.
     *
     * @param  list<string>  $scopes
     * @return array{0: self, 1: string}
     */
    public static function mint(string $name, array $scopes): array
    {
        $token = 'sk_'.Str::random(48);

        $key = static::query()->create([
            'name' => $name,
            'prefix' => substr($token, 0, 11),
            'token_hash' => hash('sha256', $token),
            'scopes' => array_values(array_intersect(self::SCOPES, $scopes)),
            'is_active' => true,
        ]);

        return [$key, $token];
    }

    /**
     * Find the active, unexpired key matching a plaintext token, if any.
     */
    public static function findByToken(string $token): ?self
    {
        $key = static::query()->where('token_hash', hash('sha256', $token))->first();

        return $key !== null && $key->isUsable() ? $key : null;
    }

    public function isUsable(): bool
    {
        return $this->is_active
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function hasScope(string $scope): bool
    {
        return in_array($scope, $this->scopes ?? [], true);
    }

    /**
     * Stamp last-used, at most once a minute to avoid a write per request.
     */
    public function touchUsage(): void
    {
        if ($this->last_used_at === null || $this->last_used_at->lt(now()->subMinute())) {
            $this->forceFill(['last_used_at' => now()])->save();
        }
    }
}
