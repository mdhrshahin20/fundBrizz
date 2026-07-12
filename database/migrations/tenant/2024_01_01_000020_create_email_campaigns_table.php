<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One-off marketing broadcasts sent to a donor segment (or all donors).
        Schema::create('email_campaigns', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('subject');
            $table->text('body');
            $table->foreignId('segment_id')
                ->nullable()
                ->constrained('donor_segments')
                ->nullOnDelete();
            $table->string('status')->default('draft'); // draft | scheduled | sending | sent
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->timestamps();

            $table->index('status');
        });

        // Per-message delivery log (analytics + future multi-channel).
        Schema::create('messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('email_campaign_id')
                ->nullable()
                ->constrained('email_campaigns')
                ->cascadeOnDelete();
            $table->foreignId('donor_id')
                ->nullable()
                ->constrained('donors')
                ->nullOnDelete();
            $table->string('channel')->default('email'); // email | sms | whatsapp | push
            $table->string('to_address');
            $table->string('status')->default('sent'); // sent | failed
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index('email_campaign_id');
        });

        // Consent: donors can opt out of marketing (transactional receipts still send).
        Schema::table('donors', function (Blueprint $table): void {
            $table->boolean('email_opt_out')->default(false)->after('tags');
            $table->string('unsubscribe_token', 64)->nullable()->unique()->after('email_opt_out');
        });
    }

    public function down(): void
    {
        Schema::table('donors', function (Blueprint $table): void {
            $table->dropColumn(['email_opt_out', 'unsubscribe_token']);
        });

        Schema::dropIfExists('messages');
        Schema::dropIfExists('email_campaigns');
    }
};
