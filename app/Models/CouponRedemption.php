<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A single redemption of a {@see Coupon} by a workspace (central DB). Rows here
 * enforce per-coupon redemption caps.
 *
 * @property int $id
 * @property int $coupon_id
 * @property string|null $tenant_id
 */
class CouponRedemption extends Model
{
    use CentralConnection;

    protected $guarded = [];

    /**
     * @return BelongsTo<Coupon, $this>
     */
    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }
}
