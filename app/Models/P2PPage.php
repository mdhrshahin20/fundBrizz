<?php

namespace App\Models;

use Database\Factories\P2PPageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A peer-to-peer fundraising page: a supporter raises money on a campaign's
 * behalf. Gifts made through it carry `p2p_page_id` (and still `campaign_id`, so
 * they roll up to the parent campaign total). Lives in the tenant DB.
 *
 * @property int $id
 * @property int $campaign_id
 * @property string $slug
 * @property string $fundraiser_name
 * @property string|null $fundraiser_email
 * @property string $title
 * @property string|null $story
 * @property int $goal_amount minor units (cents)
 * @property string|null $image_path
 * @property string $manage_token
 * @property string $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Campaign $campaign
 */
class P2PPage extends Model
{
    /** @use HasFactory<P2PPageFactory> */
    use HasFactory;

    protected $table = 'p2p_pages';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'campaign_id',
        'slug',
        'fundraiser_name',
        'fundraiser_email',
        'title',
        'story',
        'goal_amount',
        'image_path',
        'manage_token',
        'status',
    ];

    protected function casts(): array
    {
        return ['goal_amount' => 'integer'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsTo<Campaign, $this>
     */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        // Explicit FK: Laravel would snake-case P2PPage to `p2_p_page_id`.
        return $this->hasMany(Donation::class, 'p2p_page_id');
    }

    /**
     * Total raised through this page (completed gifts only), in cents.
     */
    public function raisedAmount(): int
    {
        return (int) $this->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->sum('amount');
    }

    /**
     * The page cover image URL, or null (host-agnostic, from the shared symlink).
     */
    public function imageUrl(): ?string
    {
        return is_string($this->image_path) && $this->image_path !== ''
            ? '/storage/campaigns/'.$this->image_path
            : null;
    }

    public static function newManageToken(): string
    {
        return Str::random(48);
    }
}
