<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The plan is the source of truth. The gateway product/price ids are now internal
 * caches auto-provisioned via the Stripe/Paddle API — never entered by an admin.
 * Product ids let us reuse one product across price changes (prices are immutable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->string('stripe_product_id')->nullable()->after('stripe_price_id');
            $table->string('paddle_product_id')->nullable()->after('paddle_price_id');
        });
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn(['stripe_product_id', 'paddle_product_id']);
        });
    }
};
