<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row = one board of a member in a circle.
        // recycle_no 0 = the first board; 1, 2, ... = recycles. SIMULATION ONLY.
        Schema::create('circle_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('circle_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('recycle_no')->default(0);
            $table->string('status', 20)->default('active');        // active | completed
            $table->string('started_via', 20);                      // join | auto_upgrade | recycle
            $table->foreignId('parent_membership_id')->nullable()->constrained('circle_memberships')->nullOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'circle_id', 'recycle_no']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('circle_memberships');
    }
};
