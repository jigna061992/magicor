<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row for every ID that was sent to another member's board: from where, to where, and what became of it.
        Schema::create('circle_placement_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_key', 60)->unique();                   // the same event can never be processed twice
            $table->string('kind', 30)->index();                         // App\Enums\PlacementSource
            $table->string('status', 20)->index();                       // App\Enums\PlacementStatus
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->unsignedTinyInteger('target_n');                     // Sponsor N or Downline N
            $table->decimal('amount', 18, 2);                            // demo amount that travels with the ID
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();                                  // whose ID was sent
            $table->foreignId('incoming_user_id')->nullable()->constrained('users')->restrictOnDelete();              // who filled the source position
            $table->foreignId('source_membership_id')->constrained('circle_memberships')->restrictOnDelete();
            $table->foreignId('source_position_id')->nullable()->unique()->constrained('circle_positions')->restrictOnDelete();   // empty when the member just entered the circle
            $table->foreignId('destination_owner_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('destination_position_id')->nullable()->unique()->constrained('circle_positions')->restrictOnDelete();
            $table->string('reason')->nullable();                        // why it waits, or why the Company Account received it
            $table->timestamp('processed_at')->nullable();               // placed, or given to the Company Account
            $table->timestamp('created_at')->useCurrent();
        });

        // MariaDB had given this column "ON UPDATE CURRENT_TIMESTAMP": a board's start moved every time the row changed.
        Schema::table('circle_memberships', function (Blueprint $table) {
            $table->timestamp('started_at')->useCurrent()->change();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_placement_events');   // started_at keeps its repaired definition
    }
};
