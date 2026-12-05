<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('circle_positions', function (Blueprint $table) {
            // How the ID got here: direct_referral | sponsor_recycle | sponsor_level.
            $table->string('source', 30)->nullable()->after('filled_by_user_id');
        });
    }

    public function down(): void
    {
        Schema::table('circle_positions', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
