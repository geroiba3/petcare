<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Recordatorios de turnos y vacunas: todos los días a las 9:00 (hora de Buenos Aires).
Schedule::command('petcare:enviar-recordatorios')
    ->dailyAt('09:00')
    ->timezone('America/Argentina/Buenos_Aires');
