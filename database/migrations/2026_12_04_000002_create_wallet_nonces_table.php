<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single-use sign-in challenges (EIP-4361 style).
        Schema::create('wallet_nonces', function (Blueprint $table) {
            $table->id();
            $table->string('nonce', 64)->unique();
            $table->string('wallet_address', 42)->index();
            $table->string('purpose', 20);                      // register | login
            $table->foreignId('sponsor_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('domain');
            $table->unsignedInteger('chain_id');
            $table->text('message');
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('consumed_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_nonces');
    }
};
