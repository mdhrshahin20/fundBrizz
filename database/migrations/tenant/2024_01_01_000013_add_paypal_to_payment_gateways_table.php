<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            // PayPal REST (Orders v2) credentials. The secret is encrypted at rest
            // (see the model cast); the environment picks the sandbox/live API host.
            $table->string('paypal_client_id')->nullable()->after('secret_key');
            $table->text('paypal_secret')->nullable()->after('paypal_client_id');
            $table->string('paypal_environment')->default('sandbox')->after('paypal_secret');
        });
    }

    public function down(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            $table->dropColumn(['paypal_client_id', 'paypal_secret', 'paypal_environment']);
        });
    }
};
