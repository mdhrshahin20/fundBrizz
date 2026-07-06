<?php

namespace App\Support;

use App\Models\Plan;

/**
 * Serializes the active subscription plans for the PUBLIC marketing site (home +
 * pricing pages). The plan is the single source of truth, so the marketing prices
 * always match what a tenant sees at checkout. Prices are in minor units (cents).
 */
class PublicPlans
{
    /**
     * @return array<int, array{
     *     id: string, name: string, description: string|null, currency: string,
     *     monthly_price: int|null, yearly_price: int|null, lifetime_price: int|null,
     *     features: array<int, string>, is_popular: bool, is_recommended: bool
     * }>
     */
    public static function all(): array
    {
        return Plan::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $plan): array => [
                'id' => $plan->id,
                'name' => $plan->name,
                'description' => $plan->description,
                'currency' => $plan->currency,
                'monthly_price' => $plan->monthly_price,
                'yearly_price' => $plan->yearly_price,
                'lifetime_price' => $plan->lifetime_price,
                'features' => $plan->features ?? [],
                'is_popular' => $plan->is_popular,
                'is_recommended' => $plan->is_recommended,
            ])
            ->all();
    }
}
