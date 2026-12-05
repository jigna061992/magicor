<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Circle N needs N activated directs (client 2026-12-05, second answer). Databases that created this table before
 * that answer get the column here; existing rows keep their data and get NULL (qualified under the earlier
 * "one direct" rule). MariaDB also gave qualified_at "ON UPDATE CURRENT_TIMESTAMP": a qualification date must not move.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('circle_referral_eligibilities', 'directs_required')) {
            Schema::table('circle_referral_eligibilities', function (Blueprint $table) {
                $table->unsignedTinyInteger('directs_required')->nullable()->after('circle_id');
            });
        }

        Schema::table('circle_referral_eligibilities', function (Blueprint $table) {
            $table->timestamp('qualified_at')->useCurrent()->change();
        });
    }

    public function down(): void
    {
        // The column belongs to the table created by 2026_12_16_000001 on new databases: nothing to undo safely.
    }
};
