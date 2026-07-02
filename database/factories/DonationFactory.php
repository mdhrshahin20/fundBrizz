<?php

namespace Database\Factories;

use App\Models\Campaign;
use App\Models\Donation;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donation>
 */
class DonationFactory extends Factory
{
    protected $model = Donation::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $isAnonymous = fake()->boolean(15);

        return [
            'campaign_id' => Campaign::factory(),
            'donor_id' => $isAnonymous ? null : Donor::factory(),
            'amount' => fake()->numberBetween(5, 500) * 100,
            'currency' => 'USD',
            'frequency' => fake()->randomElement([
                Donation::FREQUENCY_ONE_TIME,
                Donation::FREQUENCY_ONE_TIME,
                Donation::FREQUENCY_ONE_TIME,
                Donation::FREQUENCY_MONTHLY,
            ]),
            'status' => Donation::STATUS_COMPLETED,
            'is_anonymous' => $isAnonymous,
            'payment_method' => fake()->randomElement(['stripe', 'paypal', 'offline']),
            'transaction_reference' => fake()->optional()->bothify('txn_########'),
            'message' => fake()->optional()->sentence(),
            'donated_at' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }

    /**
     * A recurring monthly donation.
     */
    public function monthly(): static
    {
        return $this->state(fn (): array => ['frequency' => Donation::FREQUENCY_MONTHLY]);
    }

    /**
     * An anonymous donation (no attributed donor).
     */
    public function anonymous(): static
    {
        return $this->state(fn (): array => [
            'donor_id' => null,
            'is_anonymous' => true,
        ]);
    }
}
