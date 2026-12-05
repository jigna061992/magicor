<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('activation_status', 20)->default('pending')->index()->after('is_active');   // App\Enums\ActivationStatus
            $table->timestamp('activated_at')->nullable()->after('activation_status');
        });

        // Members who joined Circle 1 before this change are active since their first board started.
        DB::table('users')->whereNotNull('join_sequence')->update([
            'activation_status' => 'active',
            'activated_at' => DB::raw('COALESCE((SELECT MIN(m.started_at) FROM circle_memberships m WHERE m.user_id = users.id), users.created_at)'),
        ]);

        // Demo credits given before activation belong to no circle and no board yet.
        Schema::table('demo_ledger_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('circle_id')->nullable()->change();
            $table->unsignedBigInteger('circle_membership_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // The ledger columns stay nullable: entries without a board may exist, and entries are never deleted.
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['activation_status']);
            $table->dropColumn(['activation_status', 'activated_at']);
        });
    }
};
