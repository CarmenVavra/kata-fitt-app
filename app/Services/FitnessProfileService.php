<?php

namespace App\Services;

use App\Models\User;
use App\Models\Workout;
use App\Support\FitnessLevels;
use Illuminate\Support\Collection;

/**
 * Fitness-Stufe, sanfter Modus, Beschwerden – und Vorschläge auf Basis der Check-ins.
 *
 * Vorschläge werden nie automatisch umgesetzt, sondern nur nach Bestätigung.
 */
class FitnessProfileService
{
    public const CONFIRM = 'confirm';

    public const GENTLE_ON = 'gentle_on';

    public const GENTLE_OFF = 'gentle_off';

    public const LEVEL_UP = 'level_up';

    public const TYPES = [self::CONFIRM, self::GENTLE_ON, self::GENTLE_OFF, self::LEVEL_UP];

    /** So viele niedrige Check-ins in Folge → sanften Modus vorschlagen */
    public const LOW_STREAK = 2;

    /** So viele gute Check-ins (≥ 4) in Folge → Stufe erhöhen bzw. sanften Modus beenden */
    public const GOOD_STREAK = 4;

    public const GOOD_RATING = 4;

    public const SNOOZE_DAYS = 7;

    /**
     * @param  list<string>  $jointLimits
     */
    public function update(User $user, int $level, bool $gentle, array $jointLimits): void
    {
        $level = FitnessLevels::clamp($level);
        if ($level !== $user->fitness_level) {
            $user->fitness_level_changed_at = now();
        }

        $user->fitness_level = $level;
        $user->gentle_mode = $gentle;
        $user->joint_limits = array_values(array_unique($jointLimits));
        $user->fitness_confirmed_at = now();
        $user->save();
    }

    /**
     * Höchstens ein Vorschlag gleichzeitig (wichtigster zuerst).
     *
     * @return array{type: string, title: string, text: string, accept: string, dismiss: string}|null
     */
    public function suggestionFor(User $user): ?array
    {
        if ($user->fitness_confirmed_at === null) {
            return [
                'type' => self::CONFIRM,
                'title' => 'Neu: Training nach deinem Fitness-Stand',
                'text' => 'Stell im Profil ein, wie aktiv du bist, ob du sanft trainieren möchtest und welche Gelenke geschont werden sollen.',
                'accept' => 'Einstellungen prüfen',
                'dismiss' => 'Passt so',
            ];
        }

        if ($user->suggestion_snoozed_until?->isFuture()) {
            return null;
        }

        $recent = $this->recentCheckIns($user, self::GOOD_STREAK);

        if (! $user->gentle_mode && $this->allLow($recent->take(self::LOW_STREAK), self::LOW_STREAK)) {
            return [
                'type' => self::GENTLE_ON,
                'title' => 'Eine Weile sanfter trainieren?',
                'text' => 'Deine letzten Check-ins waren niedrig. Im sanften Modus gibt es keine Sprünge, nur leichte Übungen und längere Pausen.',
                'accept' => 'Sanften Modus einschalten',
                'dismiss' => 'Nein, danke',
            ];
        }

        if ($this->allGood($recent, self::GOOD_STREAK)) {
            if ($user->gentle_mode) {
                return [
                    'type' => self::GENTLE_OFF,
                    'title' => 'Bereit für den normalen Modus?',
                    'text' => 'Deine letzten Einheiten liefen richtig gut. Möchtest du den sanften Modus wieder ausschalten?',
                    'accept' => 'Normalen Modus nutzen',
                    'dismiss' => 'Lieber noch sanft',
                ];
            }

            if ($user->fitness_level < FitnessLevels::MAX) {
                $next = $user->fitness_level + 1;

                return [
                    'type' => self::LEVEL_UP,
                    'title' => 'Stark – eine Stufe höher?',
                    'text' => "Deine letzten Check-ins waren durchgehend gut. Möchtest du auf Fitness-Stufe {$next} wechseln?",
                    'accept' => "Auf Stufe {$next} erhöhen",
                    'dismiss' => 'Noch nicht',
                ];
            }
        }

        return null;
    }

    /**
     * Vorschlag annehmen – nur wenn er gerade tatsächlich aktuell ist.
     */
    public function accept(User $user, string $type): bool
    {
        if (($this->suggestionFor($user)['type'] ?? null) !== $type) {
            return false;
        }

        match ($type) {
            self::CONFIRM => $user->fitness_confirmed_at = now(),
            self::GENTLE_ON => $user->gentle_mode = true,
            self::GENTLE_OFF => $user->gentle_mode = false,
            self::LEVEL_UP => $this->raiseLevel($user),
            default => null,
        };
        // Neue Einstellungen erst an neuen Check-ins messen
        $user->suggestion_snoozed_until = $type === self::CONFIRM ? $user->suggestion_snoozed_until : now()->addDays(self::SNOOZE_DAYS);
        $user->save();

        return true;
    }

    public function dismiss(User $user, string $type): void
    {
        if ($type === self::CONFIRM) {
            $user->fitness_confirmed_at = now();
        } else {
            $user->suggestion_snoozed_until = now()->addDays(self::SNOOZE_DAYS);
        }
        $user->save();
    }

    private function raiseLevel(User $user): void
    {
        $user->fitness_level = FitnessLevels::clamp($user->fitness_level + 1);
        $user->fitness_level_changed_at = now();
    }

    /**
     * Letzte abgeschlossene Einheiten mit Check-in – nur seit der letzten Stufenänderung.
     *
     * @return Collection<int, Workout>
     */
    private function recentCheckIns(User $user, int $limit): Collection
    {
        return $user->completedWorkouts()
            ->whereNotNull('joint_rating')
            ->whereNotNull('energy_rating')
            ->when($user->fitness_level_changed_at, fn ($q, $since) => $q->where('completed_at', '>', $since))
            ->latest('completed_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * @param  Collection<int, Workout>  $workouts
     */
    private function allLow(Collection $workouts, int $needed): bool
    {
        return $workouts->count() >= $needed && $workouts->every(fn (Workout $w): bool => $w->needsGentleFollowUp());
    }

    /**
     * @param  Collection<int, Workout>  $workouts
     */
    private function allGood(Collection $workouts, int $needed): bool
    {
        return $workouts->count() >= $needed && $workouts->every(
            fn (Workout $w): bool => $w->joint_rating >= self::GOOD_RATING && $w->energy_rating >= self::GOOD_RATING
        );
    }
}
