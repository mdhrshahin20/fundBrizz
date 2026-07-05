<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campaign FAQ (JSON array of {question, answer}) rendered as an accordion on the
 * hosted page, and a scheduled-publish timestamp used by the queued publisher to
 * flip a draft campaign live automatically.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->json('faq')->nullable()->after('story');
            $table->timestamp('scheduled_for')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $table) {
            $table->dropColumn(['faq', 'scheduled_for']);
        });
    }
};
