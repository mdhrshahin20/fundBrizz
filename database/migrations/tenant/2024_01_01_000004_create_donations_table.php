<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fundraising domain (tenant database): donations. Each donation belongs to a
 * campaign and optionally to a donor (anonymous gifts have no donor). Amounts
 * are stored in minor units (cents) to avoid floating-point money bugs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('amount'); // minor units (cents)
            $table->string('currency', 3)->default('USD');
            $table->string('frequency')->default('one_time'); // one_time | weekly | monthly | yearly
            $table->string('status')->default('completed'); // pending | completed | failed | refunded
            $table->boolean('is_anonymous')->default(false);
            $table->string('payment_method')->nullable(); // stripe | paypal | offline | ...
            $table->string('transaction_reference')->nullable();
            $table->text('message')->nullable();
            $table->timestamp('donated_at')->nullable();
            $table->timestamps();

            $table->index(['campaign_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
    }
};
