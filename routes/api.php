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

// Descarga del PDF del historial: link firmado y temporal, generado por pdf-link.
Route::get('/descargas/historial/{uid}/{mascota}', [\App\Http\Controllers\Api\MascotaApiController::class, 'pdf'])
    ->middleware('signed')
    ->name('api.historial.pdf');
