<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adds the flag that gives a client the default scopes when it requests none.
 * Every client that exists now keeps them. Clients created later must name
 * their scopes. See ADR 0004.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('oauth_client_policies', function (Blueprint $table): void {
            $table->boolean('implicit_default_scopes')->default(false)->after('allowed_scopes');
        });

        DB::table('oauth_client_policies')->update(['implicit_default_scopes' => true]);
    }

    public function down(): void
    {
        Schema::table('oauth_client_policies', function (Blueprint $table): void {
            $table->dropColumn('implicit_default_scopes');
        });
    }
};
