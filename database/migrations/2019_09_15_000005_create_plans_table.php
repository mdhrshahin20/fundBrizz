<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Subscription plans offered by the platform. Central database.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->string('id')->primary(); // slug, e.g. "starter", "pro"
            $table->string('name');
            $table->string('description')->nullable();
            $table->unsignedInteger('price')->default(0); // in cents
            $table->string('currency', 3)->default('usd');
            $table->string('interval')->default('month'); // month|year
            $table->string('stripe_price_id')->nullable();
            $table->unsignedInteger('trial_days')->default(0);
            $table->json('features')->nullable(); // list of feature descriptions / limits
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plans');
    }
};
