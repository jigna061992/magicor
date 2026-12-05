<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Global Magic Tables. Table N has the same amount as Circle N, so `circles` is the price list for both.
 * The id is the place in the global line of that level.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magic_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->foreignId('circle_position_id')->unique()->constrained()->restrictOnDelete();   // the seat that started it
            $table->string('status', 20)->default('active');                                        // active | completed
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'circle_id']);
            $table->index(['circle_id', 'status', 'id']);
        });

        Schema::create('magic_table_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('magic_table_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('position_no');
            $table->foreignId('filled_by_user_id')->constrained('users')->restrictOnDelete();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->unique(['magic_table_id', 'position_no']);
        });

        Schema::table('demo_ledger_entries', function (Blueprint $table) {
            $table->foreignId('magic_table_position_id')->nullable()->after('circle_position_id')->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('demo_ledger_entries', function (Blueprint $table) {
            $table->dropConstrainedForeignId('magic_table_position_id');
        });
        Schema::dropIfExists('magic_table_positions');
        Schema::dropIfExists('magic_tables');
    }
};
