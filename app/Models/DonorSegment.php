<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A saved donor segment (tenant database): a named filter by tag and/or minimum
 * lifetime value (in minor units).
 *
 * @property int $id
 * @property string $name
 * @property string|null $tag
 * @property int|null $min_value
 */
class DonorSegment extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_value' => 'integer',
        ];
    }
}
