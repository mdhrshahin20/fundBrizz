<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The runtime feature-flag engine (central DB). Distinct from plan entitlements
 * (which gate by subscription tier): these gate by operational rollout — beta
 * features, gradual percentage rollout, per-workspace targeting, and kill switch.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature_flags', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();               // stable code identifier
            $table->string('name');
            $table->string('description')->nullable();
            $table->string('status')->default('off');       // on | off | partial
            $table->unsignedTinyInteger('rollout_percentage')->default(0); // for partial
            $table->json('enabled_tenants')->nullable();    // force-on workspace ids
            $table->json('disabled_tenants')->nullable();   // force-off workspace ids
            $table->boolean('is_active')->default(true);    // kill switch
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feature_flags');
    }
};
