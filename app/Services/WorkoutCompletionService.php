<?php

namespace App\Services;

use App\Enums\WorkoutStatus;
use App\Models\User;
use App\Models\Workout;
use Illuminate\Support\Facades\DB;

/**
 * Abschluss einer Einheit: Dojo-XP, Serie (Streak) und Gelenk-/Energie-Check.
 */
class WorkoutCompletionService
{
    public function complete(Workout $workout, int $durationSeconds): Workout
    {
        if ($workout->status === WorkoutStatus::Completed) {
            return $workout;
        }

        return DB::transaction(function () use ($workout, $durationSeconds): Workout {
            /** @var User $user */
            $user = User::query()->lockForUpdate()->findOrFail($workout->user_id);

            $xp = (int) config($workout->is_short ? 'katafit.xp.short' : 'katafit.xp.regular');
            $streakIncreased = $this->applyStreak($user);

            $user->xp += $xp;
            $user->save();

            $workout->update([
                'status' => WorkoutStatus::Completed,
                'completed_at' => now(),
                'duration_seconds' => max(0, $durationSeconds),
                'xp_earned' => $xp,
                'streak_increased' => $streakIncreased,
            ]);

            return $workout;
        });
    }

    public function checkIn(Workout $workout, int $joint, int $energy): Workout
    {
        $workout->update(['joint_rating' => $joint, 'energy_rating' => $energy]);

        return $workout;
    }

    public function abort(Workout $workout): void
    {
        if ($workout->status === WorkoutStatus::InProgress) {
            $workout->update(['status' => WorkoutStatus::Aborted]);
        }
    }

    /**
     * Serie: zählt Trainingstage, solange zwischen zwei Einheiten höchstens
     * `streak_max_gap_days` Tage liegen (Training alle 1–2 Tage).
     */
    private function applyStreak(User $user): bool
    {
        $today = today();
        $last = $user->last_workout_on;

        if ($last !== null && $last->isSameDay($today)) {
            return false;
        }

        $gap = $last !== null ? (int) $last->startOfDay()->diffInDays($today) : null;

        $user->current_streak = ($gap !== null && $gap <= (int) config('katafit.streak_max_gap_days'))
            ? $user->current_streak + 1
            : 1;
        $user->longest_streak = max($user->longest_streak, $user->current_streak);
        $user->last_workout_on = $today;

        return true;
    }
}
