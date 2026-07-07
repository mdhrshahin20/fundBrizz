<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BlogPostRequest;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Support\Audit;
use App\Support\HtmlSanitizer;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform blog manager (central DB). Guarded by the `Content` permission group.
 * Body HTML comes from the rich-text editor and is sanitized before storage.
 */
class BlogPostController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $status = $request->string('status')->toString();
        $categoryId = $request->string('category')->toString();

        $posts = BlogPost::query()
            ->with(['category:id,name', 'author:id,name'])
            ->when($search !== '', fn ($q) => $q->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$search}%")
                ->orWhere('excerpt', 'like', "%{$search}%")))
            ->when(in_array($status, BlogPost::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(ctype_digit($categoryId), fn ($q) => $q->where('blog_category_id', (int) $categoryId))
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (BlogPost $post): array => $this->listItem($post));

        return Inertia::render('admin/blog/index', [
            'posts' => $posts,
            'filters' => [
                'search' => $search,
                'status' => $status,
                'category' => $categoryId,
            ],
            'stats' => [
                'total' => BlogPost::count(),
                'published' => BlogPost::query()->published()->count(),
                'drafts' => BlogPost::query()->where('status', BlogPost::STATUS_DRAFT)->count(),
                'scheduled' => BlogPost::query()->where('status', BlogPost::STATUS_SCHEDULED)->count(),
            ],
            'categories' => $this->categories(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/blog/form', [
            'post' => null,
            'categories' => $this->categories(),
            'allTags' => $this->allTags(),
        ]);
    }

    /**
     * Handle an inline image upload from the editor. Returns the public URL as
     * JSON so the editor can insert it.
     */
    public function uploadImage(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ]);

        $path = $request->file('file')?->store('inline', 'blog');

        return response()->json([
            'url' => is_string($path) ? '/storage/blog/'.$path : null,
        ]);
    }

    public function store(BlogPostRequest $request): RedirectResponse
    {
        $post = new BlogPost;
        $this->fill($post, $request);
        $post->author_id = $request->user()?->id;
        $post->save();

        Audit::record('blog.post.created', 'blog', $post->title);

        return redirect()->route('admin.blog.index')
            ->with('status', "Post \"{$post->title}\" created.");
    }

    public function edit(BlogPost $post): Response
    {
        return Inertia::render('admin/blog/form', [
            'post' => $this->editPayload($post),
            'categories' => $this->categories(),
            'allTags' => $this->allTags(),
        ]);
    }

    public function update(BlogPostRequest $request, BlogPost $post): RedirectResponse
    {
        $this->fill($post, $request);
        $post->save();

        Audit::record('blog.post.updated', 'blog', $post->title);

        return redirect()->route('admin.blog.index')
            ->with('status', "Post \"{$post->title}\" updated.");
    }

    public function destroy(BlogPost $post): RedirectResponse
    {
        $this->deleteImage($post->cover_image_path);
        $this->deleteImage($post->og_image_path);
        $title = $post->title;
        $post->delete();

        Audit::record('blog.post.deleted', 'blog', $title);

        return back()->with('status', 'Post deleted.');
    }

    /**
     * Flip a post between published and draft, stamping the publish date.
     */
    public function togglePublish(BlogPost $post): RedirectResponse
    {
        if ($post->status === BlogPost::STATUS_PUBLISHED) {
            $post->update(['status' => BlogPost::STATUS_DRAFT]);
        } else {
            $post->update([
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => $post->published_at ?? now(),
            ]);
        }

        Audit::record('blog.post.'.($post->isPublished() ? 'published' : 'unpublished'), 'blog', $post->title);

        return back()->with('status', $post->isPublished() ? 'Post published.' : 'Post moved to draft.');
    }

    public function duplicate(BlogPost $post): RedirectResponse
    {
        $copy = $post->replicate(['views']);
        $copy->title = $post->title.' (copy)';
        $copy->slug = BlogPost::uniqueSlug($copy->title);
        $copy->status = BlogPost::STATUS_DRAFT;
        $copy->published_at = null;
        $copy->is_featured = false;
        $copy->views = 0;
        $copy->cover_image_path = null; // avoid shared-file deletion surprises
        $copy->og_image_path = null;
        $copy->save();

        Audit::record('blog.post.duplicated', 'blog', $post->title);

        return redirect()->route('admin.blog.edit', $copy)
            ->with('status', 'Post duplicated as a draft.');
    }

    /**
     * Apply the validated request to a post: sanitize the body, derive slug and
     * reading time, resolve the publish date, and store any uploaded images.
     */
    private function fill(BlogPost $post, BlogPostRequest $request): void
    {
        $data = $request->validated();

        $post->title = $data['title'];
        $post->slug = ! empty($data['slug'])
            ? $data['slug']
            : BlogPost::uniqueSlug($data['title'], $post->id);
        $post->blog_category_id = $data['blog_category_id'] ?? null;
        $post->excerpt = $data['excerpt'] ?? null;
        $post->body = HtmlSanitizer::clean($data['body'] ?? null);
        $post->reading_minutes = BlogPost::estimateReadingMinutes($post->body);
        $post->is_featured = (bool) ($data['is_featured'] ?? false);
        $post->tags = array_values(array_unique($data['tags'] ?? []));

        $post->meta_title = $data['meta_title'] ?? null;
        $post->meta_description = $data['meta_description'] ?? null;
        $post->canonical_url = $data['canonical_url'] ?? null;
        $post->noindex = (bool) ($data['noindex'] ?? false);

        $post->status = $data['status'];
        $post->published_at = $this->resolvePublishDate($data);

        if ($request->hasFile('cover')) {
            $this->deleteImage($post->cover_image_path);
            $stored = $request->file('cover')?->store('covers', 'blog');
            $post->cover_image_path = is_string($stored) ? $stored : null;
        }
        if ($request->hasFile('og_image')) {
            $this->deleteImage($post->og_image_path);
            $stored = $request->file('og_image')?->store('og', 'blog');
            $post->og_image_path = is_string($stored) ? $stored : null;
        }
    }

    /**
     * A published post needs a date; a scheduled post keeps its future date; a
     * draft clears nothing the author set.
     *
     * @param  array<string, mixed>  $data
     */
    private function resolvePublishDate(array $data): ?CarbonInterface
    {
        $set = ! empty($data['published_at'])
            ? Carbon::parse($data['published_at'])
            : null;

        return match ($data['status']) {
            BlogPost::STATUS_PUBLISHED => $set ?? now(),
            BlogPost::STATUS_SCHEDULED => $set,
            default => $set,
        };
    }

    private function deleteImage(?string $path): void
    {
        if ($path !== null) {
            Storage::disk('blog')->delete($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function listItem(BlogPost $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'status' => $post->status,
            'is_published' => $post->isPublished(),
            'is_featured' => $post->is_featured,
            'category' => $post->category?->name,
            'author' => $post->author?->name,
            'cover_url' => $post->coverUrl(),
            'reading_minutes' => $post->reading_minutes,
            'views' => $post->views,
            'published_at' => $post->published_at?->toIso8601String(),
            'updated_at' => $post->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function editPayload(BlogPost $post): array
    {
        return [
            'id' => $post->id,
            'title' => $post->title,
            'slug' => $post->slug,
            'blog_category_id' => $post->blog_category_id,
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'status' => $post->status,
            'published_at' => $post->published_at?->format('Y-m-d\TH:i'),
            'is_featured' => $post->is_featured,
            'tags' => $post->tags ?? [],
            'cover_url' => $post->coverUrl(),
            'og_image_url' => $post->og_image_path ? '/storage/blog/'.$post->og_image_path : null,
            'meta_title' => $post->meta_title,
            'meta_description' => $post->meta_description,
            'canonical_url' => $post->canonical_url,
            'noindex' => $post->noindex,
            'reading_minutes' => $post->reading_minutes,
            'views' => $post->views,
            'public_url' => $post->url,
        ];
    }

    /**
     * @return array<int, array{id: int, value: string, label: string, slug: string, description: string|null, posts_count: int}>
     */
    private function categories(): array
    {
        return BlogCategory::query()
            ->withCount('posts')
            ->orderBy('name')
            ->get()
            ->map(fn (BlogCategory $c): array => [
                'id' => $c->id,
                'value' => (string) $c->id,
                'label' => $c->name,
                'slug' => $c->slug,
                'description' => $c->description,
                'posts_count' => (int) $c->getAttribute('posts_count'),
            ])
            ->values()
            ->all();
    }

    /**
     * Every distinct tag in use, sorted.
     *
     * @return array<int, string>
     */
    private function allTags(): array
    {
        return BlogPost::query()
            ->whereNotNull('tags')
            ->pluck('tags')
            ->flatMap(fn ($tags) => is_array($tags) ? $tags : [])
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
