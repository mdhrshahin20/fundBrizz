<?php

namespace Database\Seeders;

use App\Models\FeatureFlag;
use Illuminate\Database\Seeder;

/**
 * Seeds a few example runtime feature flags covering each rollout mode.
 */
class FeatureFlagSeeder extends Seeder
{
    public function run(): void
    {
        $flags = [
            [
                'key' => 'new_donation_form',
                'name' => 'New donation form',
                'description' => 'Redesigned multi-step donation flow.',
                'status' => FeatureFlag::STATUS_PARTIAL,
                'rollout_percentage' => 50,
            ],
            [
                'key' => 'ai_assistant',
                'name' => 'AI assistant',
                'description' => 'Draft campaign copy with AI.',
                'status' => FeatureFlag::STATUS_ON,
            ],
            [
                'key' => 'beta_reports',
                'name' => 'Beta reports',
                'description' => 'Experimental analytics reports.',
                'status' => FeatureFlag::STATUS_OFF,
            ],
        ];

        foreach ($flags as $flag) {
            FeatureFlag::query()->updateOrCreate(['key' => $flag['key']], $flag);
        }
    }
}
