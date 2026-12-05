<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('value_back_bonus_runs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date')->unique();
            $table->string('status', 20)->index();
            $table->decimal('inflow_amount', 18, 2)->default(0);   // new Club Fund money this run counted; never counted again
            $table->decimal('carried', 18, 2)->default(0);         // part of the pool left over from the run before
            $table->decimal('pool', 18, 2)->default(0);
            $table->unsignedInteger('eligible')->default(0);
            $table->decimal('paid_total', 18, 2)->default(0);
            $table->decimal('unpaid_total', 18, 2)->default(0);    // goes to the next run
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('value_back_bonus_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('value_back_bonus_runs')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ledger_entry_id')->unique()->constrained('demo_ledger_entries')->restrictOnDelete();
            $table->decimal('share_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2);
            $table->decimal('cap_remaining_after', 18, 2);
            $table->timestamps();
            $table->unique(['run_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('value_back_bonus_payouts');
        Schema::dropIfExists('value_back_bonus_runs');
    }
};
