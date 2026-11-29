<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Merkt sich weggetauschte Übungen („Alternative für diesen Bereich“),
 * damit sie in derselben Einheit nicht wieder angeboten werden.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workout_items', function (Blueprint $table) {
            $table->json('swapped_exercise_ids')->nullable()->after('rest_seconds');
        });
    }

    public function down(): void
    {
        Schema::table('workout_items', function (Blueprint $table) {
            $table->dropColumn('swapped_exercise_ids');
        });
    }
};
