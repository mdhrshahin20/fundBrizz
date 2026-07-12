<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A trigger → (conditions) → ordered email steps recipe. Enrolls donors
        // via a scan and drips their steps over time.
        Schema::create('automations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('trigger'); // donation.completed | donation.abandoned
            $table->json('conditions')->nullable();
            $table->json('steps'); // [{delay_hours, channel, subject, body}]
            $table->boolean('enabled')->default(false);
            $table->timestamps();

            $table->index(['trigger', 'enabled']);
        });

        // One donor's journey through an automation: which step they're on and
        // when the next step is due. The engine advances these.
        Schema::create('automation_runs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('automation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donation_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->unsignedInteger('step_index')->default(0);
            $table->string('status')->default('active'); // active | completed | cancelled
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'next_run_at']);
            // One enrollment per (automation, donation) — idempotent scans.
            $table->unique(['automation_id', 'donation_id']);
        });

        // Attribute a logged message to the automation that sent it.
        Schema::table('messages', function (Blueprint $table): void {
            $table->foreignId('automation_id')
                ->nullable()
                ->after('email_campaign_id')
                ->constrained()
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('automation_id');
        });

        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('automations');
    }
};
