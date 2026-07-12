<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('volunteers', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->json('skills')->nullable();
            $table->json('availability')->nullable();
            $table->string('status')->default('pending'); // pending | active | inactive
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('status');
        });

        // Logged volunteer contributions (minutes stored for precision).
        Schema::create('volunteer_hours', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('volunteer_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('minutes');
            $table->date('date');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index('volunteer_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('volunteer_hours');
        Schema::dropIfExists('volunteers');
    }
};
