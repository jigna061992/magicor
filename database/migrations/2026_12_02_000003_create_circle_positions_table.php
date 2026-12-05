<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The 3 positions of every board. SIMULATION ONLY.
        Schema::create('circle_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('circle_membership_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('position_no');                 // 1..3
            $table->string('status', 20)->default('available');         // available | filled | rule_pending
            $table->string('action', 40)->nullable();                   // App\Enums\PositionAction
            $table->string('outcome')->nullable();                      // human readable result
            $table->decimal('amount', 18, 2)->nullable();               // simulated amount, null when not defined
            $table->string('rule_ref', 80)->nullable();                 // source reference, e.g. "Report §5"
            $table->foreignId('filled_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('filled_at')->nullable();
            $table->timestamps();

            $table->unique(['circle_membership_id', 'position_no']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_positions');
    }
};
