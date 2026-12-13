<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use App\Auth\FirebaseUserProvider;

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
        // Mensajes de validación y fechas en español en toda la aplicación.
        app()->setLocale('es');
        \Carbon\Carbon::setLocale('es');

        Auth::provider('firebase', function ($app, array $config) {
    return new FirebaseUserProvider();
});
    }
}
