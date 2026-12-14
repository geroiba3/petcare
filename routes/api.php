<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['status' => 'ok']);
});
Route::post('/login', [\App\Http\Controllers\Api\AuthApiController::class, 'login']);

// Rutas que requieren sesión de la app móvil (Authorization: Bearer <ID token de Firebase>).
Route::middleware('firebase.token')->group(function () {
    Route::get('/veterinarias', [\App\Http\Controllers\Api\VeterinariaApiController::class, 'index']);
    Route::get('/turnos', [\App\Http\Controllers\Api\TurnoApiController::class, 'index']);
    Route::get('/turnos/disponibilidad', [\App\Http\Controllers\Api\TurnoApiController::class, 'disponibilidad']);
    Route::post('/turnos', [\App\Http\Controllers\Api\TurnoApiController::class, 'store']);
    Route::get('/mascotas/{id}/historial', [\App\Http\Controllers\Api\MascotaApiController::class, 'historial']);
    Route::get('/mascotas/{id}/historial/pdf-link', [\App\Http\Controllers\Api\MascotaApiController::class, 'pdfLink']);
    Route::post('/mascotas/{id}/historial', [\App\Http\Controllers\Api\MascotaApiController::class, 'agregarRegistro']);
    Route::get('/perfil', [\App\Http\Controllers\Api\PerfilApiController::class, 'show']);
    Route::put('/perfil', [\App\Http\Controllers\Api\PerfilApiController::class, 'update']);
    Route::post('/perfil/password', [\App\Http\Controllers\Api\PerfilApiController::class, 'cambiarPassword']);
    Route::delete('/turnos/{id}', [\App\Http\Controllers\Api\TurnoApiController::class, 'destroy']);
});

// Panel del veterinario.
Route::middleware(['firebase.token', 'solo.vet'])->prefix('vet')->group(function () {
    $c = \App\Http\Controllers\Api\VetApiController::class;
    Route::get('/agenda', [$c, 'agenda']);
    Route::get('/turnos/{id}', [$c, 'turno']);
    Route::post('/turnos/{id}/completar', [$c, 'completar']);
    Route::get('/pacientes', [$c, 'pacientes']);
    Route::get('/pacientes/{duenoId}/{mascotaId}/historial', [$c, 'historialPaciente']);
    Route::get('/pacientes/{duenoId}/{mascotaId}/historial/pdf-link', [$c, 'pdfLinkPaciente']);
    Route::get('/horario', [$c, 'horario']);
    Route::put('/horario', [$c, 'guardarHorario']);
});

// Descarga del PDF del historial: link firmado y temporal, generado por pdf-link.
Route::get('/descargas/historial/{uid}/{mascota}', [\App\Http\Controllers\Api\MascotaApiController::class, 'pdf'])
    ->middleware('signed')
    ->name('api.historial.pdf');
