<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Auth;
use App\Auth\FirebaseUserProvider;
use App\Mail\BrevoTransport;
use Illuminate\Support\Facades\Mail;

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

        // Envío de correos por la API de Brevo (Render bloquea SMTP en el plan gratuito).
        Mail::extend('brevo', fn(array $config) => new BrevoTransport($config['key'] ?? (string) env('BREVO_API_KEY')));

        Auth::provider('firebase', function ($app, array $config) {
    return new FirebaseUserProvider();
});
    }
}
