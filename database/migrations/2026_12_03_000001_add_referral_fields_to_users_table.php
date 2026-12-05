<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Every member's own code; a new member must register with an existing code.
            $table->string('referral_code', 16)->nullable()->unique()->after('email');
            // Direct sponsor = the member whose referral code was used (Sponsor 1, client answer Q3).
            $table->foreignId('sponsor_id')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            // The platform's company account: top of the tree and fallback when a sponsor level is missing (Q3).
            $table->boolean('is_company')->default(false)->after('is_active');
            // Global join order (for the single-leg downline, Q4).
            $table->unsignedBigInteger('join_sequence')->nullable()->unique()->after('is_company');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sponsor_id');
            $table->dropUnique(['referral_code']);
            $table->dropUnique(['join_sequence']);
            $table->dropColumn(['referral_code', 'is_company', 'join_sequence']);
        });
    }
};
