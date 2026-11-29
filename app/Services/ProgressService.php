<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\User;
use App\Models\Workout;
use App\Support\Belts;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Kennzahlen für die Fortschritts-Seite.
 */
class ProgressService
{
    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $today = today();
        $weekStart = $today->copy()->startOfWeek(Carbon::MONDAY);
        $rangeStart = $weekStart->copy()->subWeeks(7);
        $monthStart = $today->copy()->startOfMonth();

        $from = $rangeStart->lt($monthStart) ? $rangeStart : $monthStart;

        $workouts = $user->completedWorkouts()
            ->where('completed_at', '>=', $from)
            ->orderBy('completed_at')
            ->get(['id', 'day_type', 'is_short', 'duration_seconds', 'planned_minutes', 'completed_at']);

        $thisWeek = $workouts->filter(fn (Workout $w): bool => $w->completed_at !== null && $w->completed_at->gte($weekStart));

        $weeks = [];
        for ($i = 0; $i < 8; $i++) {
            $start = $rangeStart->copy()->addWeeks($i);
            $end = $start->copy()->endOfWeek(Carbon::SUNDAY);
            $weeks[] = [
                'label' => 'KW'.$start->isoWeek(),
                'count' => $workouts->filter(fn (Workout $w): bool => $w->completed_at !== null && $w->completed_at->between($start, $end))->count(),
                'current' => $i === 7,
            ];
        }

        $belt = Belts::progress($user->xp);

        return [
            'belt' => $belt,
            'units_to_next' => (int) ceil($belt['xp_to_next'] / max(1, (int) config('katafit.xp.regular'))),
            'stats' => [
                'week_count' => $thisWeek->count(),
                'week_minutes' => (int) round($thisWeek->sum(fn (Workout $w): int => (int) ($w->duration_seconds ?? $w->planned_minutes * 60)) / 60),
                'longest_streak' => $user->longest_streak,
            ],
            'weeks' => $weeks,
            'week_max' => max((int) config('katafit.weekly_goal'), ...array_column($weeks, 'count')),
            'calendar' => $this->calendar($workouts, $today),
            'recent' => $this->recent($user),
        ];
    }

    /**
     * @param  Collection<int, Workout>  $workouts
     * @return array{title: string, leading_blanks: int, days: list<array{day: int, letter: string|null, today: bool, future: bool}>, count: int}
     */
    private function calendar($workouts, Carbon $today): array
    {
        $start = $today->copy()->startOfMonth();
        $byDay = [];
        foreach ($workouts as $w) {
            if ($w->completed_at !== null && $w->completed_at->isSameMonth($today)) {
                $byDay[$w->completed_at->day] = $w->day_type;
            }
        }

        $days = [];
        for ($d = 1; $d <= $start->daysInMonth; $d++) {
            $days[] = [
                'day' => $d,
                'letter' => $byDay[$d] ?? null,
                'today' => $d === $today->day,
                'future' => $d > $today->day,
            ];
        }

        return [
            'title' => $start->translatedFormat('F Y'),
            'leading_blanks' => $start->dayOfWeekIso - 1,
            'days' => $days,
            'count' => count($byDay),
        ];
    }

    /**
     * @return list<array{letter: string, title: string, subtitle: string, joint: int|null}>
     */
    private function recent(User $user): array
    {
        $names = Equipment::query()->system()->pluck('short_name', 'slug')->merge($user->devices()->pluck('short_name', 'slug'));

        return $user->completedWorkouts()
            ->latest('completed_at')
            ->limit(3)
            ->get()
            ->map(function (Workout $w) use ($names): array {
                $gear = collect($w->equipment)->map(fn (string $slug) => $names[$slug] ?? $slug)->implode(', ');
                $minutes = (int) round(($w->duration_seconds ?? $w->planned_minutes * 60) / 60);

                return [
                    'letter' => $w->day_type,
                    'title' => $w->completed_at?->translatedFormat('D, j. M').' · '.$w->title().($w->is_short ? ' (10 Min.)' : ''),
                    'subtitle' => $minutes.' Min.'.($gear !== '' ? ' · '.$gear : ''),
                    'joint' => $w->joint_rating,
                ];
            })
            ->all();
    }
}
