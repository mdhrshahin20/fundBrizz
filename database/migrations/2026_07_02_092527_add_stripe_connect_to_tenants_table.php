<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stripe Connect columns on the central `tenants` table. A tenant connects its
 * own Stripe account so donations to its campaigns are paid out to it directly
 * (destination charges), rather than to the platform account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->string('stripe_connect_id')->nullable()->after('pm_last_four');
            $table->boolean('stripe_connect_charges_enabled')->default(false)->after('stripe_connect_id');
            $table->boolean('stripe_connect_details_submitted')->default(false)->after('stripe_connect_charges_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn([
                'stripe_connect_id',
                'stripe_connect_charges_enabled',
                'stripe_connect_details_submitted',
            ]);
        });
    }
};
