<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Structured plan entitlements: feature flags, usage limits, and the subset
     * of tenant permissions the plan unlocks. Kept separate from the marketing
     * `features` bullet list so display and enforcement never conflict.
     *
     * Shape: { "flags": {"api_access": true}, "limits": {"members": 25},
     *          "permissions": ["members.invite", ...] }
     */
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->json('entitlements')->nullable()->after('features');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn('entitlements');
        });
    }
};
