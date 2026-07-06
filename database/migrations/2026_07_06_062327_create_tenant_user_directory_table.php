<?php

use App\Observers\UserDirectoryObserver;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A central index of "which workspace does this email belong to". Tenant users
 * live in per-tenant databases, so the central /login can't see them directly —
 * this directory lets a tenant member sign in from the central login and be
 * routed into their workspace. Kept in sync by {@see UserDirectoryObserver}.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_user_directory', function (Blueprint $table) {
            $table->id();
            $table->string('tenant_id');
            $table->string('email')->index();
            $table->string('tenant_user_id'); // the user's id inside the tenant DB
            $table->timestamps();

            $table->unique(['tenant_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_user_directory');
    }
};
