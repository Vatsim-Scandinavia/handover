<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('country_name')->nullable()->after('country');
            $table->string('region_name')->nullable()->after('region');
            $table->string('division_name')->nullable()->after('division');
            $table->string('subdivision_name')->nullable()->after('subdivision');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['country_name', 'region_name', 'division_name', 'subdivision_name']);
        });
    }
};
