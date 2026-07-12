<?php

namespace Database\Factories;

use App\Models\Volunteer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Volunteer>
 */
class VolunteerFactory extends Factory
{
    protected $model = Volunteer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional()->phoneNumber(),
            'skills' => fake()->randomElements(
                ['Fundraising', 'Event setup', 'Driving', 'Admin', 'Outreach', 'First aid'],
                fake()->numberBetween(1, 3),
            ),
            'availability' => fake()->randomElements(Volunteer::AVAILABILITY, fake()->numberBetween(1, 2)),
            'status' => Volunteer::STATUS_ACTIVE,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (): array => ['status' => Volunteer::STATUS_PENDING]);
    }
}
