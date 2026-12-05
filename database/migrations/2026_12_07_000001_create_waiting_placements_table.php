<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // An ID that should sit on the board of someone who is not there yet.
        Schema::create('waiting_placements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('users')->restrictOnDelete();       // whose ID waits
            $table->unsignedTinyInteger('circle_level');
            $table->unsignedTinyInteger('target_n');                                        // Sponsor N or Downline N
            $table->string('source', 30);                                                   // App\Enums\PlacementSource
            $table->foreignId('origin_membership_id')->constrained('circle_memberships')->restrictOnDelete();
            $table->foreignId('trigger_position_id')->nullable()->constrained('circle_positions')->restrictOnDelete();
            $table->foreignId('ledger_entry_id')->unique()->constrained('demo_ledger_entries')->restrictOnDelete();   // the amount that waits
            $table->string('reason');
            $table->timestamp('resolved_at')->nullable()->index();
            $table->timestamp('created_at')->useCurrent();
        });

        // Which position sent this ID here. Unique: one filled position can send its ID on only once.
        Schema::table('circle_positions', function (Blueprint $table) {
            $table->foreignId('from_position_id')->nullable()->unique()->after('filled_by_user_id')->constrained('circle_positions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('circle_positions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('from_position_id');
        });
        Schema::dropIfExists('waiting_placements');
    }
};
