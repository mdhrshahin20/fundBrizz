<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\BlogCommentFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Stancl\Tenancy\Database\Concerns\CentralConnection;

/**
 * A visitor comment on a blog post (central DB). New comments land as `pending`
 * and are shown publicly only once a moderator approves them.
 *
 * @property int $id
 * @property int $blog_post_id
 * @property int|null $parent_id
 * @property string $author_name
 * @property string $author_email
 * @property string $body
 * @property string $status
 * @property string|null $ip
 * @property CarbonInterface|null $created_at
 */
class BlogComment extends Model
{
    use CentralConnection;

    /** @use HasFactory<BlogCommentFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SPAM = 'spam';

    /**
     * @var list<string>
     */
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_SPAM,
    ];

    protected $guarded = [];

    /**
     * @return BelongsTo<BlogPost, $this>
     */
    public function post(): BelongsTo
    {
        return $this->belongsTo(BlogPost::class, 'blog_post_id');
    }

    /**
     * @return HasMany<BlogComment, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(BlogComment::class, 'parent_id');
    }

    /**
     * @param  Builder<BlogComment>  $query
     */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::STATUS_APPROVED);
    }
}
