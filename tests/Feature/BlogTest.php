<?php

namespace Tests\Feature;

use App\Mail\CommentReviewMail;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BlogTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        if (tenancy()->initialized) {
            tenancy()->end();
        }
        Tenant::all()->each->delete();

        parent::tearDown();
    }

    public function test_the_blog_index_lists_only_published_posts(): void
    {
        BlogPost::factory()->create(['title' => 'Live one']);
        BlogPost::factory()->draft()->create(['title' => 'Hidden draft']);
        // A future-dated published post is not yet live.
        BlogPost::factory()->create([
            'title' => 'Scheduled',
            'published_at' => now()->addWeek(),
        ]);

        $this->get('/blog')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('marketing/blog/index')
                ->has('posts.data', 1)
                ->where('posts.data.0.title', 'Live one'));
    }

    public function test_a_published_post_renders_with_seo_and_counts_a_view(): void
    {
        $post = BlogPost::factory()->create([
            'title' => 'SEO Post',
            'slug' => 'seo-post',
            'meta_description' => 'A custom description.',
            'views' => 4,
        ]);

        $this->get('/blog/seo-post')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('marketing/blog/show')
                ->where('post.title', 'SEO Post')
                ->where('seo.description', 'A custom description.')
                ->where('seo.canonical', url('/blog/seo-post'))
                ->has('seo.title')
                ->has('related'));

        $this->assertSame(5, $post->fresh()->views);
    }

    public function test_a_draft_post_is_not_publicly_visible(): void
    {
        $post = BlogPost::factory()->draft()->create(['slug' => 'draft-post']);

        $this->get('/blog/draft-post')->assertNotFound();
    }

    public function test_a_visitor_comment_is_held_for_moderation(): void
    {
        BlogPost::factory()->create(['slug' => 'commentable']);

        $this->post('/blog/commentable/comments', [
            'author_name' => 'Reader',
            'author_email' => 'reader@example.com',
            'body' => 'Really useful, thanks!',
        ])->assertRedirect();

        $this->assertDatabaseHas('blog_comments', [
            'author_email' => 'reader@example.com',
            'status' => 'pending',
        ]);
    }

    public function test_a_honeypot_submission_is_silently_dropped(): void
    {
        BlogPost::factory()->create(['slug' => 'trap']);

        $this->post('/blog/trap/comments', [
            'author_name' => 'Bot',
            'author_email' => 'bot@spam.test',
            'body' => 'Buy now',
            'website' => 'http://spam.example', // honeypot filled
        ])->assertRedirect();

        $this->assertDatabaseCount('blog_comments', 0);
    }

    public function test_link_flooded_comments_are_filed_as_spam(): void
    {
        BlogPost::factory()->create(['slug' => 'linky']);

        $this->post('/blog/linky/comments', [
            'author_name' => 'Spammer',
            'author_email' => 'spam@spam.test',
            'body' => 'Check http://a.com http://b.com and http://c.com now',
        ])->assertRedirect();

        $this->assertDatabaseHas('blog_comments', [
            'author_email' => 'spam@spam.test',
            'status' => 'spam',
        ]);
    }

    public function test_moderators_are_emailed_when_a_comment_needs_review(): void
    {
        Mail::fake();
        $moderator = User::factory()->create(['email' => 'mod@example.com']);
        $moderator->is_super_admin = true;
        $moderator->save();
        BlogPost::factory()->create(['slug' => 'notify-me']);

        $this->post('/blog/notify-me/comments', [
            'author_name' => 'Reader',
            'author_email' => 'reader@example.com',
            'body' => 'Genuinely helpful, thanks.',
        ])->assertRedirect();

        Mail::assertQueued(
            CommentReviewMail::class,
            fn (CommentReviewMail $mail): bool => $mail->hasTo('mod@example.com'),
        );
    }

    public function test_spam_and_honeypot_submissions_do_not_notify_moderators(): void
    {
        Mail::fake();
        $moderator = User::factory()->create();
        $moderator->is_super_admin = true;
        $moderator->save();
        BlogPost::factory()->create(['slug' => 'quiet']);

        // Honeypot filled — dropped, no notification.
        $this->post('/blog/quiet/comments', [
            'author_name' => 'Bot',
            'author_email' => 'bot@spam.test',
            'body' => 'hi',
            'website' => 'http://spam.example',
        ]);
        // Link-flood — filed as spam, no notification.
        $this->post('/blog/quiet/comments', [
            'author_name' => 'Spammer',
            'author_email' => 'spam@spam.test',
            'body' => 'http://a.com http://b.com http://c.com',
        ]);

        Mail::assertNothingQueued();
    }

    public function test_only_approved_comments_and_a_toc_are_exposed(): void
    {
        $post = BlogPost::factory()->create([
            'slug' => 'with-comments',
            'body' => '<h2>First heading</h2><p>Body.</p><h3>Second heading</h3>',
        ]);
        BlogComment::factory()->for($post, 'post')->create(['body' => 'Approved one']);
        BlogComment::factory()->pending()->for($post, 'post')->create(['body' => 'Hidden one']);

        $this->get('/blog/with-comments')
            ->assertInertia(fn (Assert $page) => $page
                ->has('comments', 1)
                ->where('comments.0.body', 'Approved one')
                ->has('post.toc', 2)
                ->where('post.toc.0.text', 'First heading')
                ->where('post.toc.0.level', 2));
    }

    public function test_the_sitemap_lists_published_posts_only(): void
    {
        BlogPost::factory()->create(['slug' => 'indexed-post']);
        BlogPost::factory()->draft()->create(['slug' => 'draft-post']);
        BlogPost::factory()->create(['slug' => 'noindex-post', 'noindex' => true]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml');
        $response->assertSee('/blog/indexed-post', false);
        $response->assertDontSee('/blog/draft-post', false);
        $response->assertDontSee('/blog/noindex-post', false);
    }
}
