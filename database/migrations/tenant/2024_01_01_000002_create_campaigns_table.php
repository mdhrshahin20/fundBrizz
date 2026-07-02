<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fundraising domain (tenant database): campaigns. A campaign is a hosted
 * fundraising page with a goal, story, and deadline that donations are made
 * against. Uses the default (tenant) connection, so it is automatically
 * tenant-scoped.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary')->nullable();
            $table->text('story')->nullable();
            $table->unsignedBigInteger('goal_amount')->default(0); // minor units (cents)
            $table->string('currency', 3)->default('USD');
            $table->string('status')->default('draft'); // draft | active | paused | completed
            $table->date('deadline')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campaigns');
    }
};
