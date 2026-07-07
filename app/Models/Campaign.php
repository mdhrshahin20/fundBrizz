<?php

namespace App\Models;

use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A fundraising campaign inside a tenant's database. Uses the default
 * connection, which the tenancy bootstrapper points at the current tenant — so
 * this is automatically tenant-scoped (do NOT add the CentralConnection trait).
 *
 * Monetary amounts (goal_amount and donation amounts) are stored in minor
 * units (cents).
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property string|null $summary
 * @property string|null $story
 * @property string|null $image_path
 * @property string $template
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property int $goal_amount
 * @property string $currency
 * @property string $status
 * @property Carbon|null $scheduled_for
 * @property array<int, array{question: string, answer: string}>|null $faq
 * @property Carbon|null $deadline
 * @property int|null $created_by
 * @property-read string|null $image_url
 */
class Campaign extends Model
{
    /** @use HasFactory<CampaignFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_PAUSED = 'paused';

    public const STATUS_COMPLETED = 'completed';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_ACTIVE,
        self::STATUS_PAUSED,
        self::STATUS_COMPLETED,
    ];

    /**
     * The public single-campaign page designs an organiser can choose from.
     */
    public const TEMPLATES = ['classic', 'hero', 'minimal', 'story'];

    protected $guarded = [];

    /**
     * The public URL of the cover image, or null. Deliberately RELATIVE (served
     * from the shared /storage symlink) so it resolves on any tenant subdomain.
     */
    public function imageUrl(): ?string
    {
        return $this->image_path !== null ? '/storage/campaigns/'.$this->image_path : null;
    }

    /**
     * Expose `image_url` as a model attribute for serialization.
     */
    public function getImageUrlAttribute(): ?string
    {
        return $this->imageUrl();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'goal_amount' => 'integer',
            'deadline' => 'date',
            'scheduled_for' => 'datetime',
            'faq' => 'array',
        ];
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * @return HasMany<CampaignUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(CampaignUpdate::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasMany<CampaignVisit, $this>
     */
    public function visits(): HasMany
    {
        return $this->hasMany(CampaignVisit::class);
    }

    /**
     * Total raised so far (completed donations only), in minor units.
     */
    public function raisedAmount(): int
    {
        return (int) $this->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->sum('amount');
    }

    /**
     * SEO title — a per-campaign override, else the campaign title.
     */
    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    /**
     * SEO description — a per-campaign override, else the summary.
     */
    public function seoDescription(): ?string
    {
        return $this->meta_description ?: $this->summary;
    }
}
