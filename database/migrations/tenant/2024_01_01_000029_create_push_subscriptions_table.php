<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Browser web-push subscriptions captured on the hosted site. Keyed by
        // the push service endpoint; the p256dh/auth keys encrypt the payload.
        Schema::create('push_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->text('endpoint');
            $table->string('endpoint_hash', 64)->unique();
            $table->string('public_key');   // p256dh
            $table->string('auth_token');    // auth
            $table->foreignId('user_id')->nullable(); // set when a signed-in member subscribes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
    }
};
