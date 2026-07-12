<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('p2p_pages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('campaign_id')->constrained()->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('fundraiser_name');
            $table->string('fundraiser_email')->nullable();
            $table->string('title');
            $table->text('story')->nullable();
            $table->unsignedBigInteger('goal_amount')->default(0); // minor units (cents)
            $table->string('image_path')->nullable();
            // Magic-link token for the (passwordless) fundraiser dashboard.
            $table->string('manage_token', 64)->unique();
            $table->string('status')->default('active'); // active | closed
            $table->timestamps();

            $table->index('campaign_id');
        });

        // Attribute a gift to the peer-to-peer page it came through (rolls up to
        // the parent campaign automatically via campaign_id).
        Schema::table('donations', function (Blueprint $table): void {
            $table->foreignId('p2p_page_id')
                ->nullable()
                ->after('referrer_host')
                ->constrained('p2p_pages')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('donations', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('p2p_page_id');
        });

        Schema::dropIfExists('p2p_pages');
    }
};
