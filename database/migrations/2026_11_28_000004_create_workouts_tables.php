<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('day_type', 1);
            $table->boolean('is_short')->default(false);
            $table->boolean('is_gentle')->default(false);
            $table->string('status', 20)->default('in_progress');
            $table->unsignedSmallInteger('planned_minutes');
            $table->json('phases');
            $table->json('equipment');
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->unsignedInteger('xp_earned')->default(0);
            $table->boolean('streak_increased')->default(false);
            $table->unsignedTinyInteger('joint_rating')->nullable();
            $table->unsignedTinyInteger('energy_rating')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'completed_at']);
        });

        Schema::create('workout_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->unsignedTinyInteger('phase_index');
            $table->string('phase_name');
            $table->unsignedSmallInteger('duration_seconds');
            $table->unsignedSmallInteger('rest_seconds')->default(0);

            $table->index(['workout_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workout_items');
        Schema::dropIfExists('workouts');
    }
};
