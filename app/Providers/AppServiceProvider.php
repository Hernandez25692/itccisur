<?php

namespace App\Providers;

use App\Models\User;
use App\Services\Vistas;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        // admin_ti ve todas las vistas, sin depender de lo marcado en "Permisos por vista"
        Gate::before(fn (User $usuario, string $permiso) => str_starts_with($permiso, Vistas::PREFIJO) && $usuario->hasRole('admin_ti') ? true : null);

        Carbon::setLocale('es');
        setlocale(LC_TIME, 'es_ES.UTF-8', 'es_ES', 'es');
    }
}
