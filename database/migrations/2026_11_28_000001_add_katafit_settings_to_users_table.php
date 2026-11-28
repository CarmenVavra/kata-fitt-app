<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('theme', 10)->default('dark')->after('password');
            $table->boolean('sound_gong')->default(true)->after('theme');
            $table->boolean('sound_countdown')->default(true)->after('sound_gong');
            $table->boolean('reminder_enabled')->default(false)->after('sound_countdown');
            $table->unsignedTinyInteger('volume')->default(2)->after('reminder_enabled');
            $table->unsignedInteger('xp')->default(0)->after('volume');
            $table->unsignedInteger('current_streak')->default(0)->after('xp');
            $table->unsignedInteger('longest_streak')->default(0)->after('current_streak');
            $table->date('last_workout_on')->nullable()->after('longest_streak');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'theme', 'sound_gong', 'sound_countdown', 'reminder_enabled', 'volume',
                'xp', 'current_streak', 'longest_streak', 'last_workout_on',
            ]);
        });
    }
};
