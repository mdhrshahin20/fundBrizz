<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the fields behind the fuller coupon feature set: a minimum-purchase floor
 * and a discount duration (once vs. forever, the latter powering lifetime
 * discounts). The `type` column already stores the discount kind (percentage,
 * fixed, trial_extension, lifetime_discount).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('min_amount')->nullable()->after('currency'); // cents; null = no minimum
            $table->string('duration')->default('once')->after('type');           // once | forever
            $table->string('stripe_coupon_id')->nullable()->after('duration');    // cached gateway coupon id
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['min_amount', 'duration']);
        });
    }
};
