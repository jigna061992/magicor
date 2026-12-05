<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Circle N income needs N activated direct referrals (client 2026-12-05). Until then the income waits here.
 * Additive only: no existing table or column changes. SIMULATION ONLY.
 */
return new class extends Migration
{
    public function up(): void
    {
        // When a member became eligible to receive the income of one circle, and through which direct.
        Schema::create('circle_referral_eligibilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('directs_required');   // = the circle level
            $table->foreignId('direct_referral_user_id')->constrained('users')->restrictOnDelete();   // the direct that completed the number
            $table->timestamp('qualified_at');
            $table->timestamps();

            $table->unique(['user_id', 'circle_id']);   // one qualification per member and circle
        });

        // Circle income that arrived before the member was eligible. The amount itself is in demo_ledger_entries.
        Schema::create('circle_held_incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_entry_id')->unique()->constrained('demo_ledger_entries')->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_membership_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_position_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('recycle_no');
            $table->unsignedTinyInteger('position_no');
            $table->decimal('amount', 18, 2);
            $table->boolean('circle_fifteen_rule')->default(false);   // released to Club Fund and Activation Fund instead of the member
            $table->string('status', 10)->default('hold')->index();   // hold | released
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'circle_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_held_incomes');
        Schema::dropIfExists('circle_referral_eligibilities');
    }
};
