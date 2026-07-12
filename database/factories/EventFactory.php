<?php

namespace Database\Factories;

use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->company().' Gala';
        $starts = fake()->dateTimeBetween('+1 week', '+3 months');

        return [
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numerify('####'),
            'description' => fake()->paragraphs(2, true),
            'venue' => fake()->company().' Hall',
            'starts_at' => $starts,
            'ends_at' => (clone $starts)->modify('+3 hours'),
            'capacity' => fake()->optional()->numberBetween(50, 500),
            'status' => Event::STATUS_PUBLISHED,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => Event::STATUS_DRAFT]);
    }
}
