<?php

namespace Database\Seeders;

use App\Actions\ProvisionEquipment;
use App\Data\WorkoutOptions;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\WorkoutCompletionService;
use App\Services\WorkoutGeneratorService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Lokale Demo-Nutzerin mit Trainingshistorie (nur APP_ENV=local).
 * Login: demo@katafit.test / katafit123
 */
class DemoUserSeeder extends Seeder
{
    public function run(WorkoutGeneratorService $generator, WorkoutCompletionService $completion): void
    {
        if (User::query()->where('email', 'demo@katafit.test')->exists()) {
            return;
        }

        $user = User::create([
            'first_name' => 'Petra',
            'last_name' => 'Winter',
            'email' => 'demo@katafit.test',
            'password' => 'katafit123',
        ]);
        $user->email_verified_at = now();
        $user->role = UserRole::Admin;
        $user->save();

        app(ProvisionEquipment::class)->handle($user);

        $realNow = Carbon::now();
        $day = $realNow->copy()->subDays(30)->setTime(18, 0);

        while ($day->lt($realNow->copy()->startOfDay())) {
            Carbon::setTestNow($day);
            $workout = $generator->generate($user->fresh() ?? $user, new WorkoutOptions, seed: $day->dayOfYear);
            $completion->complete($workout, $workout->planned_minutes * 60);
            $completion->checkIn($workout, random_int(3, 5), random_int(3, 5));
            // Training alle 1–2 Tage
            $day = $day->copy()->addDays(random_int(0, 3) === 0 ? 1 : 2)->setTime(18, 0);
        }

        Carbon::setTestNow();
    }
}
