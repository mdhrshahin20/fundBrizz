<?php

namespace Database\Factories;

use App\Models\BlogComment;
use App\Models\BlogPost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlogComment>
 */
class BlogCommentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'blog_post_id' => BlogPost::factory(),
            'parent_id' => null,
            'author_name' => $this->faker->name(),
            'author_email' => $this->faker->safeEmail(),
            'body' => $this->faker->paragraph(),
            'status' => BlogComment::STATUS_APPROVED,
            'ip' => $this->faker->ipv4(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => ['status' => BlogComment::STATUS_PENDING]);
    }

    public function spam(): static
    {
        return $this->state(fn () => ['status' => BlogComment::STATUS_SPAM]);
    }
}
