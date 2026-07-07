<?php

namespace App\Actions;

use App\Mail\CommentReviewMail;
use App\Models\BlogComment;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Emails every blog moderator (platform staff with the `Content` group, plus
 * super-admins) that a comment is awaiting review. Best-effort: failures are
 * reported but never bubble up to block the visitor's submission.
 */
class NotifyCommentModerators
{
    public function handle(BlogComment $comment): void
    {
        try {
            $comment->loadMissing('post');

            $recipients = User::query()
                ->where(fn ($q) => $q->where('is_super_admin', true)->orWhereNotNull('platform_role'))
                ->get()
                ->filter(fn (User $user): bool => $user->canAccessPlatformGroup('Content'))
                ->pluck('email')
                ->filter()
                ->unique();

            if ($recipients->isEmpty()) {
                return;
            }

            $data = [
                'post_title' => $comment->post->title,
                'author' => $comment->author_name,
                'excerpt' => Str::limit($comment->body, 200),
                'moderate_url' => route('admin.blog-comments.index'),
            ];

            foreach ($recipients as $email) {
                Mail::to($email)->queue(new CommentReviewMail($data));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
