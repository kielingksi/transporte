<?php

namespace App\Providers;

use App\Shared\Models\Colaborador;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrap();

        foreach ([
            app_path('Modules/Site/Views'),
            app_path('Core/Auth/Views'),
            app_path('Modules/Transporte/Views'),
            app_path('Modules/Administrativo/Views'),
        ] as $caminho) {
            if (is_dir($caminho)) {
                View::getFinder()->prependLocation($caminho);
            }
        }

        Route::bind('user', function ($value) {
            return Colaborador::findOrFail($value);
        });
    }
}