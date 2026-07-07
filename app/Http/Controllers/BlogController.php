<?php

namespace App\Http\Controllers;

use App\Models\BlogCategory;
use App\Models\BlogPost;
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
                ->whereHas('posts', fn ($q) => $q->published())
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

        // Best-effort view counter; never blocks rendering.
        $post->incrementQuietly('views');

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

        return Inertia::render('marketing/blog/show', [
            'post' => [
                'title' => $post->title,
                'slug' => $post->slug,
                'excerpt' => $post->excerpt,
                'body' => $post->body,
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
        ]);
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
