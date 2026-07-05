<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number')->unique();
            $table->string('tenant_id')->nullable()->index();
            $table->string('plan_id')->nullable();
            $table->string('stripe_invoice_id')->nullable()->index();
            $table->integer('subtotal')->default(0);   // cents
            $table->integer('discount')->default(0);
            $table->integer('tax')->default(0);
            $table->integer('total')->default(0);
            $table->string('currency', 3)->default('usd');
            $table->string('status')->default('pending'); // paid|pending|failed|refunded|void
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'paid_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_invoices');
    }
};
