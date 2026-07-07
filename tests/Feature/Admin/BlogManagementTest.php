<?php

namespace Tests\Feature\Admin;

use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BlogManagementTest extends TestCase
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

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->is_super_admin = true;
        $user->save();

        return $user;
    }

    public function test_a_regular_central_user_cannot_manage_the_blog(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.blog.index'))
            ->assertForbidden();
    }

    public function test_a_super_admin_can_create_a_post_with_a_sanitized_body(): void
    {
        $admin = $this->superAdmin();
        $category = BlogCategory::create(['name' => 'Guides']);

        $this->actingAs($admin)
            ->post(route('admin.blog.store'), [
                'title' => 'My First Post',
                'blog_category_id' => $category->id,
                'excerpt' => 'A short summary.',
                'body' => '<p>Hello</p><script>alert(1)</script>',
                'status' => 'published',
                'tags' => ['guide', 'guide'],
            ])
            ->assertRedirect(route('admin.blog.index'));

        $post = BlogPost::firstWhere('title', 'My First Post');

        $this->assertNotNull($post);
        $this->assertSame('my-first-post', $post->slug);
        $this->assertSame($admin->id, $post->author_id);
        // The <script> block is stripped; safe markup is kept.
        $this->assertStringNotContainsString('script', $post->body);
        $this->assertStringNotContainsString('alert', $post->body);
        $this->assertStringContainsString('<p>Hello</p>', $post->body);
        // De-duplicated tags + a published date was stamped.
        $this->assertSame(['guide'], $post->tags);
        $this->assertNotNull($post->published_at);
        $this->assertGreaterThanOrEqual(1, $post->reading_minutes);
    }

    public function test_slugs_are_kept_unique(): void
    {
        $admin = $this->superAdmin();
        BlogPost::factory()->create(['slug' => 'clash']);

        $this->actingAs($admin)
            ->post(route('admin.blog.store'), [
                'title' => 'Clash',
                'body' => '<p>x</p>',
                'status' => 'draft',
            ])
            ->assertRedirect();

        $this->assertSame(2, BlogPost::where('slug', 'like', 'clash%')->count());
        $this->assertDatabaseHas('blog_posts', ['slug' => 'clash-2']);
    }

    public function test_toggling_publish_stamps_and_clears_the_state(): void
    {
        $admin = $this->superAdmin();
        $post = BlogPost::factory()->draft()->create();

        $this->actingAs($admin)->post(route('admin.blog.toggle', $post));
        $post->refresh();
        $this->assertSame('published', $post->status);
        $this->assertNotNull($post->published_at);

        $this->actingAs($admin)->post(route('admin.blog.toggle', $post));
        $this->assertSame('draft', $post->fresh()->status);
    }

    public function test_a_post_can_be_deleted(): void
    {
        $admin = $this->superAdmin();
        $post = BlogPost::factory()->create();

        $this->actingAs($admin)
            ->delete(route('admin.blog.destroy', $post))
            ->assertRedirect();

        $this->assertDatabaseMissing('blog_posts', ['id' => $post->id]);
    }

    public function test_super_admin_can_upload_an_inline_image(): void
    {
        Storage::fake('blog');

        $this->actingAs($this->superAdmin())
            ->post(route('admin.blog.upload-image'), [
                'file' => UploadedFile::fake()->image('inline.png', 400, 300),
            ])
            ->assertOk()
            ->assertJsonPath('url', fn (?string $url) => is_string($url) && str_starts_with($url, '/storage/blog/inline/'));
    }

    public function test_comments_can_be_approved_marked_spam_and_deleted(): void
    {
        $admin = $this->superAdmin();
        $post = BlogPost::factory()->create();
        $comment = BlogComment::factory()->pending()->for($post, 'post')->create();

        $this->actingAs($admin)->post(route('admin.blog-comments.approve', $comment));
        $this->assertSame('approved', $comment->fresh()->status);

        $this->actingAs($admin)->post(route('admin.blog-comments.spam', $comment));
        $this->assertSame('spam', $comment->fresh()->status);

        $this->actingAs($admin)->delete(route('admin.blog-comments.destroy', $comment));
        $this->assertDatabaseMissing('blog_comments', ['id' => $comment->id]);
    }

    public function test_a_regular_user_cannot_moderate_comments(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.blog-comments.index'))
            ->assertForbidden();
    }
}
