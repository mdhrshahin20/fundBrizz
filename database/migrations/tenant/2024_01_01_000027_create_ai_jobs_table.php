<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A record of each AI generation (grounded in the tenant's own data).
        // Serves as an audit trail + usage counter; outputs are editable drafts.
        Schema::create('ai_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('type'); // campaign_draft | coach | copy | grant | insights
            $table->json('input')->nullable();
            $table->longText('output')->nullable();
            $table->string('status')->default('completed'); // completed | failed
            $table->string('model')->nullable();
            $table->unsignedBigInteger('created_by')->nullable(); // acting user id
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_jobs');
    }
};
