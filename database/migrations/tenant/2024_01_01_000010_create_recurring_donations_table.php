<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A recurring donation "subscription": a donor's standing gift to a campaign that
 * renews automatically. The scheduled processor charges due active plans and runs
 * dunning (retry with backoff) on failures. `manage_token` powers the donor's
 * password-less self-service portal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('amount'); // minor units (cents)
            $table->string('currency', 3)->default('USD');
            $table->string('frequency')->default('monthly'); // weekly | monthly | yearly
            $table->string('status')->default('active');      // active | paused | cancelled
            $table->timestamp('next_charge_at')->nullable();
            $table->timestamp('last_charged_at')->nullable();
            $table->unsignedInteger('failed_attempts')->default(0);
            $table->string('manage_token', 64)->unique();
            $table->timestamps();

            $table->index(['status', 'next_charge_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_donations');
    }
};
