<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Per-workspace activity trail: who did what inside this tenant. Distinct
        // from the central platform audit log (super-admin actions).
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');              // e.g. member.invited
            $table->string('module');              // e.g. members
            $table->string('subject')->nullable(); // affected record label
            $table->json('changes')->nullable();   // {old, new}
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['module', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
