<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A platform API key (central DB). Only the SHA-256 hash is stored; the plaintext
 * token is shown once at creation.
 *
 * @property int $id
 * @property string $name
 * @property string $prefix
 * @property string $token_hash
 * @property CarbonInterface|null $last_used_at
 * @property bool $is_active
 */
class ApiKey extends Model
{
    use CentralConnection;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Mint a new key, returning the model and the one-time plaintext token.
     *
     * @return array{0: self, 1: string}
     */
    public static function mint(string $name): array
    {
        $token = 'bpk_'.Str::random(40);

        $key = static::query()->create([
            'name' => $name,
            'prefix' => substr($token, 0, 12),
            'token_hash' => hash('sha256', $token),
            'is_active' => true,
        ]);

        return [$key, $token];
    }
}
