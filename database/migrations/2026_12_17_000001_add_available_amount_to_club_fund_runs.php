<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client 2026-12-07: the admin can distribute less than the new Club Fund money (e.g. 400 of 500).
 * available_amount = the new money there was when the admin limited the run; inflow_amount stays what the run counted.
 * Null = nothing was limited (every run before this migration). Only new nullable columns: no existing row changes.
 */
return new class extends Migration
{
    private const TABLES = ['direct_referral_incentive_runs', 'value_back_bonus_runs', 'royalty_runs', 'salary_runs', 'company_share_runs'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            if (! Schema::hasColumn($name, 'available_amount')) {
                Schema::table($name, fn (Blueprint $table) => $table->decimal('available_amount', 18, 2)->nullable()->after('inflow_amount'));
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            if (Schema::hasColumn($name, 'available_amount')) {
                Schema::table($name, fn (Blueprint $table) => $table->dropColumn('available_amount'));
            }
        }
    }
};
