<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            // Donor-facing payment instructions for "offline" mode (bank transfer,
            // cheque, cash), shown after a pledge and stored as plain text.
            $table->text('instructions')->nullable()->after('mode');
        });
    }

    public function down(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            $table->dropColumn('instructions');
        });
    }
};
