<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Activity history of the circle simulation (joins, filled positions, recycles, upgrades).
        Schema::create('circle_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('circle_membership_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('circle_position_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 40);                                 // App\Enums\CircleEventType
            $table->string('description');
            $table->decimal('amount', 18, 2)->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_events');
    }
};
