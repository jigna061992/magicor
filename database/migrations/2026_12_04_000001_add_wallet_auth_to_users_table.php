<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Wallet sign-in. Existing columns are reused: `name` is the display name, `is_active` the status.
 * Email and password stay for the admin and older demo accounts, so they become optional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('wallet_address', 42)->nullable()->unique()->after('email');   // lowercase 0x...
            $table->timestamp('wallet_verified_at')->nullable()->after('wallet_address');
        });

        // Sponsor links are permanent: a member who sponsored someone cannot be deleted.
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['sponsor_id']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('sponsor_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    /**
     * Email/password stay nullable: wallet accounts have neither, so NOT NULL could not be restored safely.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['sponsor_id']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('sponsor_id')->references('id')->on('users')->nullOnDelete();
            $table->dropUnique(['wallet_address']);
            $table->dropColumn(['wallet_address', 'wallet_verified_at']);
        });
    }
};
