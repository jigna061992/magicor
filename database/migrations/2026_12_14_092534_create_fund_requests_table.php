<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo funds that go from the admin to a member's own Activation Fund (client 2026-12-14). One row is either a member's request
 * that the admin approves or rejects (source = request), or a transfer the admin made without a request (source = admin).
 * Additive only: no existing table is changed. SIMULATION ONLY: the amounts are demo credits.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fund_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();   // the member who receives the fund
            $table->string('source', 20)->default('request');                  // request | admin
            $table->decimal('requested_amount', 18, 2)->nullable();            // what the member asked for
            $table->decimal('amount', 18, 2);                                  // what is (or will be) given
            $table->string('note', 255)->nullable();
            $table->string('status', 20)->default('pending');                  // pending | approved | rejected
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_requests');
    }
};
