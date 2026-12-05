<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Demo credits only, never real USDT. Balances are not stored: they are the sum of the entries.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('demo_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();               // COMPANY, CLUB_FUND, WALLET-30, HOLD-30 …
            $table->string('type', 20)->index();                // App\Enums\DemoAccountType
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'type']);
        });

        Schema::create('demo_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 80)->unique();    // the same event can never be recorded twice
            $table->foreignId('from_account_id')->constrained('demo_accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->constrained('demo_accounts')->restrictOnDelete();
            $table->string('category', 30)->index();            // App\Enums\LedgerCategory
            $table->decimal('amount', 18, 2);
            $table->foreignId('source_user_id')->nullable()->constrained('users')->restrictOnDelete();   // whose ID brought the amount
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_membership_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_position_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('description');
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('demo_ledger_entries');
        Schema::dropIfExists('demo_accounts');
    }
};
