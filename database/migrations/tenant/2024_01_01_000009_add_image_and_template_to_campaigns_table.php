<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A campaign cover/hero image (stored on the non-tenant-suffixed `campaigns`
 * public disk; only the path is kept here) and the public page template the
 * hosted campaign page renders with (classic | hero | minimal | story).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('story');
            $table->string('template')->default('classic')->after('image_path');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'template']);
        });
    }
};
