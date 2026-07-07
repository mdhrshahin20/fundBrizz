<?php

namespace App\Http\Controllers;

use App\Actions\NotifyCommentModerators;
use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Support\BlogContent;
use App\Support\SpamGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public marketing blog (central domain). Serves only published posts and
 * exposes full SEO metadata for each post.
 */
class BlogController extends Controller
{
    public function index(Request $request): Response
    {
        $categorySlug = $request->string('category')->toString() ?: null;

        $activeCategory = $categorySlug !== null
            ? BlogCategory::where('slug', $categorySlug)->first()
            : null;

        $posts = BlogPost::query()
            ->published()
            ->with(['category:id,name,slug', 'author:id,name'])
            ->when($activeCategory !== null, fn ($q) => $q->where('blog_category_id', $activeCategory->id))
            ->latest('published_at')
            ->paginate(9)
            ->withQueryString()
            ->through(fn (BlogPost $post): array => $this->card($post));

        // The most recent featured post headlines the page (only on page 1, no filter).
        $featured = null;
        if ($request->integer('page', 1) === 1 && $activeCategory === null) {
            $featured = BlogPost::query()
                ->published()
                ->where('is_featured', true)
                ->with(['category:id,name,slug', 'author:id,name'])
                ->latest('published_at')
                ->first();
        }

        return Inertia::render('marketing/blog/index', [
            'posts' => $posts,
            'featured' => $featured !== null ? $this->card($featured) : null,
            'categories' => BlogCategory::query()
                ->whereHas('posts', fn (Builder $q) => $q
                    ->where('status', BlogPost::STATUS_PUBLISHED)
                    ->whereNotNull('published_at')
                    ->where('published_at', '<=', now()))
                ->orderBy('name')
                ->get(['id', 'name', 'slug'])
                ->map(fn (BlogCategory $c): array => [
                    'name' => $c->name,
                    'slug' => $c->slug,
                ]),
            'activeCategory' => $activeCategory?->slug,
        ]);
    }

    public function show(BlogPost $post): Response
    {
        abort_unless($post->isPublished(), 404);

        $post->loadMissing(['category:id,name,slug', 'author:id,name']);

        // Best-effort view counter; don't bump updated_at (used for SEO lastmod).
        BlogPost::withoutTimestamps(fn () => $post->increment('views'));

        $related = BlogPost::query()
            ->published()
            ->whereKeyNot($post->id)
            ->when($post->blog_category_id !== null, fn ($q) => $q->where('blog_category_id', $post->blog_category_id))
            ->latest('published_at')
            ->take(3)
            ->get()
            ->map(fn (BlogPost $p): array => $this->card($p));

        // Fill related with any recent posts if the category had too few.
        if ($related->count() < 3) {
            $fill = BlogPost::query()
                ->published()
                ->whereKeyNot($post->id)
                ->whereNotIn('id', $related->pluck('id'))
                ->latest('published_at')
                ->take(3 - $related->count())
                ->get()
                ->map(fn (BlogPost $p): array => $this->card($p));
            $related = $related->concat($fill);
        }

        $processed = BlogContent::withToc($post->body);

        return Inertia::render('marketing/blog/show', [
            'post' => [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'body' => $processed['html'],
                'toc' => $processed['toc'],
                'cover_url' => $post->coverUrl(),
                'category' => $post->category ? ['name' => $post->category->name, 'slug' => $post->category->slug] : null,
                'author' => $post->author?->name,
                'tags' => $post->tags ?? [],
                'reading_minutes' => $post->reading_minutes,
                'published_at' => $post->published_at?->toIso8601String(),
                'published_label' => $post->published_at?->format('F j, Y'),
                'updated_at' => $post->updated_at?->toIso8601String(),
            ],
            'seo' => [
                'title' => $post->seoTitle(),
                'description' => $post->seoDescription(),
                'canonical' => $post->canonical_url ?: url($post->url),
                'og_image' => $post->ogImageUrl() !== null ? url($post->ogImageUrl()) : null,
                'noindex' => $post->noindex,
                'url' => url($post->url),
                'published_time' => $post->published_at?->toIso8601String(),
                'modified_time' => $post->updated_at?->toIso8601String(),
                'author' => $post->author?->name,
                'section' => $post->category?->name,
                'tags' => $post->tags ?? [],
            ],
            'related' => $related,
            'comments' => $this->comments($post),
            'shareUrl' => url($post->url),
        ]);
    }

    /**
     * Store a visitor comment. It stays hidden until a moderator approves it.
     */
    public function comment(Request $request, BlogPost $post): RedirectResponse
    {
        abort_unless($post->isPublished(), 404);

        $confirmation = 'Thanks! Your comment will appear once approved.';

        // Honeypot: bots fill the hidden field. Pretend success and store nothing
        // so they don't learn they were blocked.
        if (SpamGuard::honeypotTripped($request->input('website'))) {
            return back()->with('status', $confirmation);
        }

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:80'],
            'author_email' => ['required', 'email', 'max:120'],
            'body' => ['required', 'string', 'max:2000'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        // Replies may only attach to an approved comment on this same post.
        $parentId = null;
        if (! empty($data['parent_id'])) {
            $parent = BlogComment::query()
                ->where('id', $data['parent_id'])
                ->where('blog_post_id', $post->id)
                ->where('status', BlogComment::STATUS_APPROVED)
                ->first();
            $parentId = $parent?->id;
        }

        // Obvious spam is filed under Spam (kept for review) rather than Pending.
        $status = SpamGuard::looksLikeSpam($data['body'])
            ? BlogComment::STATUS_SPAM
            : BlogComment::STATUS_PENDING;

        $comment = $post->comments()->create([
            'parent_id' => $parentId,
            'author_name' => $data['author_name'],
            'author_email' => $data['author_email'],
            'body' => $data['body'],
            'status' => $status,
            'ip' => $request->ip(),
        ]);

        // Notify moderators only for comments that actually need review.
        if ($status === BlogComment::STATUS_PENDING) {
            app(NotifyCommentModerators::class)->handle($comment);
        }

        return back()->with('status', $confirmation);
    }

    /**
     * Approved top-level comments with their approved replies, oldest first.
     *
     * @return array<int, array<string, mixed>>
     */
    private function comments(BlogPost $post): array
    {
        $approved = $post->comments()
            ->approved()
            ->with(['replies' => fn ($q) => $q->approved()->oldest()])
            ->whereNull('parent_id')
            ->oldest()
            ->get();

        return $approved->map(fn (BlogComment $c): array => [
            'id' => $c->id,
            'author_name' => $c->author_name,
            'body' => $c->body,
            'created_label' => $c->created_at?->format('M j, Y'),
            'replies' => $c->replies->map(fn (BlogComment $r): array => [
                'id' => $r->id,
                'author_name' => $r->author_name,
                'body' => $r->body,
                'created_label' => $r->created_at?->format('M j, Y'),
            ])->all(),
        ])->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function card(BlogPost $post): array
    {
        return [
            'title' => $post->title,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'cover_url' => $post->coverUrl(),
            'category' => $post->category ? ['name' => $post->category->name, 'slug' => $post->category->slug] : null,
            'author' => $post->author?->name,
            'reading_minutes' => $post->reading_minutes,
            'published_at' => $post->published_at?->toIso8601String(),
            'published_label' => $post->published_at?->format('M j, Y'),
        ];
    }
}
