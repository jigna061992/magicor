<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Removed by the admin: hidden from the lists and locked out. The row stays, because boards, sponsor links and
        // ledger entries of other members point to it. Not Laravel's SoftDeletes: that would hide the name there too.
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('deleted_at')->nullable()->index()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropColumn('deleted_at');
        });
    }
};
