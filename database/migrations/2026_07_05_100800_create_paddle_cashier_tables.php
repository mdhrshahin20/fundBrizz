<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cashier Paddle tables, prefixed with `paddle_` so they never collide with the
 * Stripe Cashier `subscriptions` / `subscription_items` tables already in use.
 * The custom models in App\Models\Paddle point at these table names.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paddle_customers', function (Blueprint $table) {
            $table->id();
            // String morph — the billable (Tenant) has a UUID primary key.
            $table->string('billable_type');
            $table->string('billable_id');
            $table->index(['billable_type', 'billable_id']);
            $table->string('paddle_id')->unique();
            $table->string('name');
            $table->string('email');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('paddle_subscriptions', function (Blueprint $table) {
            $table->id();
            // String morph — the billable (Tenant) has a UUID primary key.
            $table->string('billable_type');
            $table->string('billable_id');
            $table->index(['billable_type', 'billable_id']);
            $table->string('type');
            $table->string('paddle_id')->unique();
            $table->string('status');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamps();
        });

        Schema::create('paddle_subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id');
            $table->string('product_id');
            $table->string('price_id');
            $table->string('status');
            $table->integer('quantity');
            $table->timestamps();

            $table->unique(['subscription_id', 'price_id']);
        });

        Schema::create('paddle_transactions', function (Blueprint $table) {
            $table->id();
            // String morph — the billable (Tenant) has a UUID primary key.
            $table->string('billable_type');
            $table->string('billable_id');
            $table->index(['billable_type', 'billable_id']);
            $table->string('paddle_id')->unique();
            $table->string('paddle_subscription_id')->nullable()->index();
            $table->string('invoice_number')->nullable();
            $table->string('status');
            $table->string('total');
            $table->string('tax');
            $table->string('currency', 3);
            $table->timestamp('billed_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paddle_transactions');
        Schema::dropIfExists('paddle_subscription_items');
        Schema::dropIfExists('paddle_subscriptions');
        Schema::dropIfExists('paddle_customers');
    }
};
