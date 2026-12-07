<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Withdrawal rule of 2026-12-07: all income waits in the Main Wallet. At withdrawal, 50% of the amount goes to the Club Fund
 * and the other 50% is split 5% Company, 10% Activation Fund, 85% the member. Each withdrawal records which income source
 * (circle, table, bonus) the amount was taken from. SIMULATION ONLY.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->decimal('club_share', 18, 2)->default(0)->after('amount');
        });

        Schema::create('withdrawal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('withdrawal_id')->constrained()->cascadeOnDelete();
            $table->string('source', 40)->index();   // circle:2, table:2, direct_referral_incentive, value_back_bonus, royalty, salary
            $table->decimal('amount', 18, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawal_items');
        Schema::table('withdrawals', function (Blueprint $table) {
            $table->dropColumn('club_share');
        });
    }
};
