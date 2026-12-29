<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Paket AdminLTE menambahkan path bahasanya sendiri yang menimpa lang/,
        // jadi terjemahan kita didaftarkan sesudahnya.
        Lang::addPath(lang_path('overrides'));

        // Ability berawalan "Form" adalah nama form di msformlist, mis. @can('FormMasterCabang', 'menambah').
        Gate::before(fn (User $user, string $ability, array $arguments): ?bool => str_starts_with($ability, 'Form')
            ? $user->hasRight($ability, $arguments[0] ?? 'melihat')
            : null);

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
