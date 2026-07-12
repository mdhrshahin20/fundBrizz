<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_type_id')->constrained()->cascadeOnDelete();
            $table->foreignId('donor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_reference', 32); // groups tickets bought together
            $table->string('code', 32)->unique();   // QR content, scanned at check-in
            $table->string('holder_name');
            $table->string('holder_email')->nullable();
            $table->unsignedBigInteger('amount')->default(0); // price paid, cents
            $table->string('status')->default('confirmed'); // confirmed | reserved
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();

            $table->index('event_id');
            $table->index('order_reference');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
