<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client 2026-12-01: "company" means the platform itself. It is not a member and never
 * sponsors anyone, so members no longer need an is_company flag. Amounts that have no
 * sponsor go to the platform account (recorded as `platform_credit` circle events).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_company');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_company')->default(false)->after('is_active');
        });
    }
};
