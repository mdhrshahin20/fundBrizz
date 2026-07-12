<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\P2PPage;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<P2PPage>
 */
class P2PPageFactory extends Factory
{
    protected $model = P2PPage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->name();
        $title = $name."'s fundraiser";

        return [
            'campaign_id' => Campaign::factory(),
            'slug' => Str::slug($name).'-'.fake()->unique()->numerify('####'),
            'fundraiser_name' => $name,
            'fundraiser_email' => fake()->safeEmail(),
            'title' => $title,
            'story' => fake()->paragraph(),
            'goal_amount' => fake()->numberBetween(500, 5000) * 100,
            'image_path' => null,
            'manage_token' => P2PPage::newManageToken(),
            'status' => P2PPage::STATUS_ACTIVE,
        ];
    }
}
