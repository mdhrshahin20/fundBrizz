<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Saved donor segments — named filters (by tag and/or minimum lifetime value)
 * surfaced as quick filters on the donor list.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donor_segments', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('tag')->nullable();
            $table->unsignedBigInteger('min_value')->nullable(); // cents
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donor_segments');
    }
};
