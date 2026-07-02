<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A tenant's donation payment gateway configuration (single row per tenant DB).
 * Two mutually-exclusive modes:
 *  - "connect": funds flow through Stripe Connect (account id on central tenants).
 *  - "keys":    the tenant's OWN Stripe API keys (secret stored encrypted here),
 *               charging their Stripe account directly.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('mode')->nullable();          // connect | keys
            $table->string('publishable_key')->nullable();
            $table->text('secret_key')->nullable();       // encrypted (see model cast)
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_gateways');
    }
};
