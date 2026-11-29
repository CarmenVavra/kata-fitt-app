<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 1 = wenig aktiv … 10 = sehr sportlich; bestimmt die Start-Schwierigkeit
            $table->unsignedTinyInteger('fitness_level')->default(5)->after('role');
            $table->boolean('gentle_mode')->default(false)->after('fitness_level');
            // Zu schonende Gelenke (JointArea-Werte)
            $table->json('joint_limits')->nullable()->after('gentle_mode');
            $table->timestamp('health_acknowledged_at')->nullable()->after('joint_limits');
            // null = Stufe noch nie bestätigt (bestehende Konten bekommen einen Hinweis)
            $table->timestamp('fitness_confirmed_at')->nullable()->after('health_acknowledged_at');
            $table->timestamp('fitness_level_changed_at')->nullable()->after('fitness_confirmed_at');
            $table->timestamp('suggestion_snoozed_until')->nullable()->after('fitness_level_changed_at');
        });

        Schema::table('exercises', function (Blueprint $table) {
            // Gelenke, die die Übung besonders belastet (für die Beschwerden-Filter)
            $table->json('joint_stress')->nullable()->after('is_impact');
        });
    }

    public function down(): void
    {
        Schema::table('exercises', function (Blueprint $table) {
            $table->dropColumn('joint_stress');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'fitness_level', 'gentle_mode', 'joint_limits', 'health_acknowledged_at',
                'fitness_confirmed_at', 'fitness_level_changed_at', 'suggestion_snoozed_until',
            ]);
        });
    }
};
