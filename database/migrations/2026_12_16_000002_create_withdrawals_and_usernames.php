<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo withdrawals from the main wallet, and a username to log in with (client 2026-12-05). Additive only: existing rows
 * are not changed; older accounts have no username and keep logging in with their email. SIMULATION ONLY.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');   // lower case
        });

        // One demo withdrawal: of the amount, 5% to the Company Account, 10% to the member's Activation Fund, 85% to the member.
        // The amounts themselves are in demo_ledger_entries. No real USDT is ever sent.
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->decimal('company_fee', 18, 2);
            $table->decimal('activation_share', 18, 2);
            $table->decimal('net_amount', 18, 2);
            $table->string('status', 20)->default('completed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
