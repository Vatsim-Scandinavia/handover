<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets one manager group have rules for both `Malmo` and `Malmö`. The unique
 * index saw them as the same rule, so the second one was never saved.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->setCollation('utf8mb4_bin');
    }

    public function down(): void
    {
        $this->setCollation('utf8mb4_unicode_ci');
    }

    private function setCollation(string $collation): void
    {
        // SQLite already compares exactly.
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        Schema::table('group_manager_rules_by_attribute', function (Blueprint $table) use ($collation): void {
            $table->string('target_attribute_value', 255)->charset('utf8mb4')->collation($collation)->change();
        });
    }
};
