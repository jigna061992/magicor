<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_share_runs', function (Blueprint $table) {
            $table->id();
            $table->date('run_date')->unique();
            $table->string('status', 20)->index();
            $table->decimal('inflow_amount', 18, 2)->default(0);   // new Club Fund money this run counted; never counted again
            $table->decimal('paid_total', 18, 2)->default(0);      // moved to the Company Account
            $table->text('error_message')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_share_runs');
    }
};
