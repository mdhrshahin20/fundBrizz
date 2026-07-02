<?php

namespace Database\Factories;

use App\Models\Campaign;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Campaign>
 */
class CampaignFactory extends Factory
{
    protected $model = Campaign::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = rtrim(fake()->sentence(4), '.');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'summary' => fake()->sentence(),
            'story' => fake()->paragraphs(3, true),
            // A realistic goal (in cents) that comfortably exceeds the total of a
            // handful of seeded donations, so progress bars show partial progress.
            'goal_amount' => fake()->numberBetween(5000, 40000) * 100,
            'currency' => 'USD',
            'status' => fake()->randomElement([
                Campaign::STATUS_ACTIVE,
                Campaign::STATUS_ACTIVE,
                Campaign::STATUS_DRAFT,
                Campaign::STATUS_COMPLETED,
            ]),
            'deadline' => fake()->optional()->dateTimeBetween('+1 week', '+6 months'),
            'created_by' => null,
        ];
    }

    /**
     * Mark the campaign as active (accepting donations).
     */
    public function active(): static
    {
        return $this->state(fn (): array => ['status' => Campaign::STATUS_ACTIVE]);
    }
}
