<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Enriches plans with per-period pricing (monthly / yearly / lifetime), marketing
 * badges, and a per-period gateway price-id cache. The legacy `price` + `interval`
 * columns are kept as the plan's PRIMARY recurring price (used by billing, MRR, and
 * price->plan reconciliation) and are always derived from the period prices.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->unsignedInteger('monthly_price')->nullable()->after('price');
            $table->unsignedInteger('yearly_price')->nullable()->after('monthly_price');
            $table->unsignedInteger('lifetime_price')->nullable()->after('yearly_price');
            $table->boolean('is_popular')->default(false)->after('is_active');
            $table->boolean('is_recommended')->default(false)->after('is_popular');
            // { "stripe": {"month": "price_..", "year": ".."}, "paddle": {..} }
            $table->json('gateway_prices')->nullable()->after('paddle_product_id');
        });

        // Backfill the period prices from the existing single price + interval.
        DB::table('plans')->where('interval', 'month')->update(['monthly_price' => DB::raw('price')]);
        DB::table('plans')->where('interval', 'year')->update(['yearly_price' => DB::raw('price')]);
    }

    public function down(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_price', 'yearly_price', 'lifetime_price',
                'is_popular', 'is_recommended', 'gateway_prices',
            ]);
        });
    }
};
