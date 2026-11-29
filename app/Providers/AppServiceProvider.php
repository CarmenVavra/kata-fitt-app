<?php

namespace App\Providers;

use App\Models\User;
use App\Services\ExerciseGeneration\ExerciseIdeaProvider;
use App\Services\ExerciseGeneration\TemplateIdeaProvider;
use App\View\Composers\AppLayoutComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ExerciseIdeaProvider::class, function ($app): ExerciseIdeaProvider {
            $name = (string) config('katafit.generator.provider', 'local');
            /** @var class-string<ExerciseIdeaProvider> $class */
            $class = config('katafit.generator.providers.'.$name, TemplateIdeaProvider::class);

            return $app->make($class);
        });
    }

    public function boot(): void
    {
        // N+1-Schutz & Mass-Assignment-Prüfung außerhalb von Produktion
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        Carbon::setLocale((string) config('app.locale'));

        Password::defaults(fn () => Password::min(8));

        View::composer('components.layouts.app', AppLayoutComposer::class);

        Gate::define('admin', fn (User $user): bool => $user->isAdmin());
    }
}
