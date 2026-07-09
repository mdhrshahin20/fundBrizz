<?php

namespace Database\Factories;

use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<BlogPost>
 */
class BlogPostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = Str::title($this->faker->unique()->sentence(5));
        $paragraphs = array_map(fn (): string => $this->faker->paragraph(), range(1, 4));
        $body = '<p>'.implode('</p><p>', $paragraphs).'</p>';

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.$this->faker->unique()->numberBetween(1, 999999),
            'excerpt' => $this->faker->sentence(14),
            'body' => $body,
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => $this->faker->dateTimeBetween('-3 months', 'now'),
            'is_featured' => false,
            'reading_minutes' => BlogPost::estimateReadingMinutes($body),
            'views' => $this->faker->numberBetween(0, 5000),
            'tags' => $this->faker->randomElements(
                ['fundraising', 'nonprofit', 'donors', 'product', 'guide', 'growth'],
                $this->faker->numberBetween(1, 3)
            ),
            'meta_description' => $this->faker->sentence(16),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn () => [
            'status' => BlogPost::STATUS_DRAFT,
            'published_at' => null,
        ]);
    }

    public function featured(): static
    {
        return $this->state(fn () => ['is_featured' => true]);
    }
}
