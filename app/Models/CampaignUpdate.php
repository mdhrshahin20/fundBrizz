<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A progress update posted to a campaign (tenant database).
 *
 * @property int $id
 * @property int $campaign_id
 * @property string $title
 * @property string $body
 * @property int|null $created_by
 */
class CampaignUpdate extends Model
{
    protected $guarded = [];

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
