<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Comment moderation for the platform blog (central DB). Guarded by the
 * `Content` permission group.
 */
class BlogCommentController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString() ?: BlogComment::STATUS_PENDING;

        $comments = BlogComment::query()
            ->with('post:id,title,slug')
            ->when(
                in_array($status, BlogComment::STATUSES, true),
                fn ($q) => $q->where('status', $status),
            )
            ->latest()
            ->paginate(20)
            ->withQueryString()
            ->through(fn (BlogComment $c): array => [
                'id' => $c->id,
                'author_name' => $c->author_name,
                'author_email' => $c->author_email,
                'body' => $c->body,
                'status' => $c->status,
                'post' => $c->post ? ['title' => $c->post->title, 'slug' => $c->post->slug] : null,
                'created_label' => $c->created_at?->diffForHumans(),
            ]);

        return Inertia::render('admin/blog/comments', [
            'comments' => $comments,
            'filters' => ['status' => $status],
            'counts' => [
                'pending' => BlogComment::query()->where('status', BlogComment::STATUS_PENDING)->count(),
                'approved' => BlogComment::query()->where('status', BlogComment::STATUS_APPROVED)->count(),
                'spam' => BlogComment::query()->where('status', BlogComment::STATUS_SPAM)->count(),
            ],
        ]);
    }

    public function approve(BlogComment $comment): RedirectResponse
    {
        $comment->update(['status' => BlogComment::STATUS_APPROVED]);
        Audit::record('blog.comment.approved', 'blog', $comment->author_name);

        return back()->with('status', 'Comment approved.');
    }

    public function spam(BlogComment $comment): RedirectResponse
    {
        $comment->update(['status' => BlogComment::STATUS_SPAM]);
        Audit::record('blog.comment.spam', 'blog', $comment->author_name);

        return back()->with('status', 'Comment marked as spam.');
    }

    public function destroy(BlogComment $comment): RedirectResponse
    {
        $comment->delete();
        Audit::record('blog.comment.deleted', 'blog', $comment->author_name);

        return back()->with('status', 'Comment deleted.');
    }
}
