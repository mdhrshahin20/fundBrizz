<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BlogSeeder extends Seeder
{
    public function run(): void
    {
        if (BlogPost::exists()) {
            return;
        }

        $author = User::query()->where('is_super_admin', true)->first()
            ?? User::query()->first();

        $categories = collect(['Fundraising', 'Product', 'Guides', 'Nonprofit'])
            ->map(fn (string $name) => BlogCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'description' => "Posts about {$name}."],
            ));

        $seed = [
            ['10 email subject lines that doubled our year-end gifts', 'Fundraising', true],
            ['Introducing AI-drafted thank-you notes', 'Product', false],
            ['The complete guide to recurring donations', 'Guides', false],
            ['How small nonprofits win major donors', 'Nonprofit', false],
            ['Design a campaign page that converts', 'Guides', false],
            ['Why your donation form is losing gifts', 'Fundraising', false],
        ];

        foreach ($seed as [$title, $categoryName, $featured]) {
            $takeaways = array_map(fn (): string => fake()->sentence(), range(1, 3));
            $body = '<h2>Why this matters</h2><p>'
                .fake()->paragraph(6).'</p><p>'.fake()->paragraph(5)
                .'</p><h3>Key takeaways</h3><ul><li>'
                .implode('</li><li>', $takeaways)
                .'</li></ul><p>'.fake()->paragraph(4).'</p>';

            $post = BlogPost::create([
                'blog_category_id' => $categories->firstWhere('name', $categoryName)?->id,
                'author_id' => $author?->id,
                'title' => $title,
                'slug' => Str::slug($title),
                'excerpt' => fake()->sentence(16),
                'body' => $body,
                'status' => BlogPost::STATUS_PUBLISHED,
                'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
                'is_featured' => $featured,
                'reading_minutes' => BlogPost::estimateReadingMinutes($body),
                'views' => fake()->numberBetween(20, 4000),
                'tags' => fake()->randomElements(['fundraising', 'donors', 'growth', 'product', 'guide'], 2),
                'meta_description' => fake()->sentence(18),
            ]);

            // A few approved comments + one awaiting moderation per post.
            BlogComment::factory()->count(fake()->numberBetween(1, 3))
                ->for($post, 'post')->create();
            BlogComment::factory()->pending()->for($post, 'post')->create();
        }
    }
}
