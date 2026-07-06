<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tracks which trial-lifecycle notices have already been sent to a workspace so
 * the automation (reminder → reminder → payment required → suspend) never sends
 * a step twice. Must also be listed in Tenant::getCustomColumns().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->json('trial_notices')->nullable()->after('suspended_at');
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->dropColumn('trial_notices');
        });
    }
};
