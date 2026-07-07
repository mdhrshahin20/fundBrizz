<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BlogPostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A marketing blog post (central DB), authored by platform staff. Body is
 * sanitized HTML. SEO metadata is stored alongside the content and exposed on
 * the public post page.
 *
 * @property int $id
 * @property int|null $blog_category_id
 * @property int|null $author_id
 * @property string $title
 * @property string $slug
 * @property string|null $excerpt
 * @property string|null $body
 * @property string|null $cover_image_path
 * @property string $status
 * @property CarbonInterface|null $published_at
 * @property bool $is_featured
 * @property int $reading_minutes
 * @property int $views
 * @property array<int, string>|null $tags
 * @property string|null $meta_title
 * @property string|null $meta_description
 * @property string|null $og_image_path
 * @property string|null $canonical_url
 * @property bool $noindex
 * @property-read string|null $cover_url
 * @property-read string $url
 */
class BlogPost extends Model
{
    use CentralConnection;

    /** @use HasFactory<BlogPostFactory> */
    use HasFactory;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_SCHEDULED,
        self::STATUS_PUBLISHED,
    ];

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'is_featured' => 'boolean',
            'noindex' => 'boolean',
            'tags' => 'array',
            'reading_minutes' => 'integer',
            'views' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<BlogCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return HasMany<BlogComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(BlogComment::class);
    }

    /**
     * Posts that are live: published status with a past (or now) publish date.
     *
     * @param  Builder<BlogPost>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', self::STATUS_PUBLISHED)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED
            && $this->published_at !== null
            && $this->published_at->lessThanOrEqualTo(now());
    }

    public function coverUrl(): ?string
    {
        return $this->cover_image_path !== null
            ? '/storage/blog/'.$this->cover_image_path
            : null;
    }

    public function getCoverUrlAttribute(): ?string
    {
        return $this->coverUrl();
    }

    /**
     * The image used for social sharing — a dedicated OG image if set, else the
     * cover image.
     */
    public function ogImageUrl(): ?string
    {
        if ($this->og_image_path !== null) {
            return '/storage/blog/'.$this->og_image_path;
        }

        return $this->coverUrl();
    }

    /**
     * The public URL path for this post.
     */
    public function getUrlAttribute(): string
    {
        return '/blog/'.$this->slug;
    }

    public function seoTitle(): string
    {
        return $this->meta_title ?: $this->title;
    }

    public function seoDescription(): ?string
    {
        return $this->meta_description ?: $this->excerpt;
    }

    /**
     * Estimate reading time (minutes) from HTML body at ~200 words/min.
     */
    public static function estimateReadingMinutes(?string $html): int
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $html)) ?? '');
        $words = $text === '' ? 0 : count(explode(' ', $text));

        return max(1, (int) ceil($words / 200));
    }

    /**
     * A unique slug derived from the title, ignoring the given post id.
     */
    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'post';
        $slug = $base;
        $i = 2;

        while (self::query()
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
