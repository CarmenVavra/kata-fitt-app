<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('exercises', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('category', 20)->index();
            $table->string('muscle_group', 20);
            $table->unsignedSmallInteger('duration_seconds');
            $table->unsignedTinyInteger('belt_level')->nullable();
            $table->unsignedTinyInteger('intensity')->default(2);
            $table->boolean('is_impact')->default(false);
            $table->string('focus');
            $table->json('steps');
            $table->json('tips');
            $table->timestamps();
        });

        Schema::create('equipment_exercise', function (Blueprint $table) {
            $table->foreignId('exercise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('equipment_id')->constrained('equipment')->cascadeOnDelete();
            $table->primary(['exercise_id', 'equipment_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_exercise');
        Schema::dropIfExists('exercises');
    }
};
