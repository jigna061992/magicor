<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row. The defaults are the poster's figures (p.29).
        Schema::create('direct_referral_incentive_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->boolean('carry_forward_unpaid')->default(true);
            $table->decimal('incentive_percent', 5, 2)->default(50);
            foreach ([1 => [10, 1, 25], 2 => [20, 5, 175], 3 => [20, 15, 400]] as $tier => [$percent, $directs, $cap]) {
                $table->decimal("tier{$tier}_percent", 5, 2)->default($percent);
                $table->unsignedInteger("tier{$tier}_required_directs")->default($directs);
                $table->decimal("tier{$tier}_cap", 18, 2)->default($cap);
            }
            $table->timestamps();
        });

        Schema::create('direct_referral_incentive_runs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date')->unique();
            $table->string('status', 20)->index();
            $table->decimal('inflow_amount', 18, 2)->default(0);          // new Club Fund money this run counted; never counted again
            $table->decimal('distributable_amount', 18, 2)->default(0);   // the three pools together
            foreach ([1, 2, 3] as $tier) {
                $table->decimal("carried{$tier}", 18, 2)->default(0);     // part of the pool left over from the run before
                $table->decimal("pool{$tier}", 18, 2)->default(0);
                $table->unsignedInteger("eligible{$tier}")->default(0);
                $table->decimal("paid{$tier}", 18, 2)->default(0);
            }
            $table->decimal('paid_total', 18, 2)->default(0);
            $table->decimal('unpaid_total', 18, 2)->default(0);
            $table->boolean('carry_forward')->default(true);              // does the unpaid part go to the next run's pools?
            $table->json('settings')->nullable();                         // the rules this run used
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('direct_referral_incentive_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('direct_referral_incentive_runs', indexName: 'dri_payout_run')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users', indexName: 'dri_payout_member')->restrictOnDelete();
            $table->foreignId('ledger_entry_id')->constrained('demo_ledger_entries', indexName: 'dri_payout_entry')->restrictOnDelete();
            $table->unsignedTinyInteger('tier');
            $table->unsignedInteger('direct_count_at_run');
            $table->decimal('share_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2);
            $table->decimal('cap_remaining_after', 18, 2);
            $table->timestamps();
            $table->unique(['run_id', 'user_id', 'tier'], 'dri_payout_once');
            $table->unique('ledger_entry_id', 'dri_payout_entry_once');
            $table->index(['user_id', 'id'], 'dri_payout_user');
        });

        // A member appears here when they first reach a tier, and stays.
        Schema::create('direct_referral_incentive_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users', indexName: 'dri_progress_member')->restrictOnDelete();
            $table->unsignedTinyInteger('tier');
            $table->decimal('earned_total', 18, 2)->default(0);
            $table->dateTime('qualified_at');
            $table->timestamps();
            $table->unique(['user_id', 'tier'], 'dri_progress_once');
            $table->index(['tier', 'qualified_at'], 'dri_progress_tier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_referral_incentive_progress');
        Schema::dropIfExists('direct_referral_incentive_payouts');
        Schema::dropIfExists('direct_referral_incentive_runs');
        Schema::dropIfExists('direct_referral_incentive_settings');
    }
};
