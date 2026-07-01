<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'title' => rtrim(fake()->sentence(4), '.'),
            'is_completed' => fake()->boolean(35),
            'due_date' => fake()->optional()->dateTimeBetween('-1 week', '+2 months'),
            'assigned_to' => null,
        ];
    }

    /**
     * Mark the task as completed.
     */
    public function completed(): static
    {
        return $this->state(fn (): array => ['is_completed' => true]);
    }
}
