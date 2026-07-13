<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * A record of one AI generation for the tenant (tenant DB). The output is an
 * editable draft; the row doubles as an audit trail + usage counter.
 *
 * @property int $id
 * @property string $type
 * @property array<string, mixed>|null $input
 * @property string|null $output
 * @property string $status
 * @property string|null $model
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class AiJob extends Model
{
    public const TYPE_CAMPAIGN_DRAFT = 'campaign_draft';

    public const TYPE_COACH = 'coach';

    public const TYPE_COPY = 'copy';

    public const TYPE_GRANT = 'grant';

    public const TYPE_INSIGHTS = 'insights';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['input' => 'array'];
    }
}
