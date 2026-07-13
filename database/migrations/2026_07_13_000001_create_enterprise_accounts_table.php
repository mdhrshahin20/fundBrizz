<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An "org-of-orgs" grouping: a parent enterprise that owns several tenant
 * workspaces (e.g. a national charity with regional chapters). Lives in the
 * central DB; each tenant optionally points at one account.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enterprise_accounts', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('owner_email')->nullable();
            $table->timestamps();
        });

        Schema::table('tenants', function (Blueprint $table): void {
            $table->foreignId('enterprise_account_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table): void {
            $table->dropColumn('enterprise_account_id');
        });

        Schema::dropIfExists('enterprise_accounts');
    }
};
