<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // MariaDB refuses to convert a value that is not a number. VATSIM only
        // sends numbers, so none are expected. The member's next sign-in or
        // daily refresh stores the real rating.
        $invalid = DB::table('users')->distinct()->pluck('pilot_rating')
            ->reject(fn (mixed $rating): bool => is_numeric($rating));

        DB::table('users')->whereIn('pilot_rating', $invalid)->update(['pilot_rating' => '0']);

        Schema::table('users', function (Blueprint $table): void {
            $table->smallInteger('pilot_rating')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('pilot_rating', 4)->change();
        });
    }
};
