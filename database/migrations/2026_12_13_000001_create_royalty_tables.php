<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('royalty_runs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date')->unique();                          // the Sunday that ends the week
            $table->string('status', 20)->index();
            $table->decimal('inflow_amount', 18, 2)->default(0);         // new Club Fund money this run counted; never counted again
            $table->decimal('distributable_amount', 18, 2)->default(0);  // both pools together
            foreach ([1, 2] as $no) {
                $table->decimal("carried{$no}", 18, 2)->default(0);      // part of the pool left over from the run before
                $table->decimal("pool{$no}", 18, 2)->default(0);
                $table->unsignedInteger("eligible{$no}")->default(0);
                $table->decimal("paid{$no}", 18, 2)->default(0);
            }
            $table->decimal('paid_total', 18, 2)->default(0);
            $table->decimal('unpaid_total', 18, 2)->default(0);          // goes to the next run
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('royalty_payouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('run_id')->constrained('royalty_runs')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('ledger_entry_id')->unique()->constrained('demo_ledger_entries')->restrictOnDelete();
            $table->unsignedTinyInteger('royalty_no');
            $table->decimal('share_amount', 18, 2);
            $table->decimal('paid_amount', 18, 2);
            $table->decimal('cap_remaining_after', 18, 2);
            $table->timestamps();
            $table->unique(['run_id', 'user_id', 'royalty_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('royalty_payouts');
        Schema::dropIfExists('royalty_runs');
    }
};
