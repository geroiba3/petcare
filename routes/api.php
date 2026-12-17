<?php

use Illuminate\Support\Facades\Route;

Route::get('/ping', function () {
    return response()->json(['status' => 'ok']);
});
Route::post('/login', [\App\Http\Controllers\Api\AuthApiController::class, 'login'])->middleware('throttle:20,1');
Route::post('/register', [\App\Http\Controllers\Api\AuthApiController::class, 'register'])->middleware('throttle:10,1');
Route::post('/olvide-password', [\App\Http\Controllers\Api\AuthApiController::class, 'olvidePassword'])->middleware('throttle:5,1');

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
    Route::get('/veterinarios/{id}/foto', [\App\Http\Controllers\Api\PerfilApiController::class, 'fotoVeterinario']);
    Route::put('/perfil', [\App\Http\Controllers\Api\PerfilApiController::class, 'update']);
    Route::post('/perfil/password', [\App\Http\Controllers\Api\PerfilApiController::class, 'cambiarPassword']);
    Route::delete('/turnos/{id}', [\App\Http\Controllers\Api\TurnoApiController::class, 'destroy']);

    // Foro de la comunidad.
    Route::get('/foro/categorias', [\App\Http\Controllers\Api\ForoApiController::class, 'categorias']);
    Route::get('/foro', [\App\Http\Controllers\Api\ForoApiController::class, 'index']);
    Route::post('/foro', [\App\Http\Controllers\Api\ForoApiController::class, 'store']);
    Route::get('/foro/{categoria}/{postId}', [\App\Http\Controllers\Api\ForoApiController::class, 'show']);
    Route::post('/foro/{categoria}/{postId}/responder', [\App\Http\Controllers\Api\ForoApiController::class, 'responder']);
    Route::delete('/foro/{categoria}/{postId}', [\App\Http\Controllers\Api\ForoApiController::class, 'destroyPost']);
    Route::delete('/foro/{categoria}/{postId}/respuesta/{respuestaId}', [\App\Http\Controllers\Api\ForoApiController::class, 'destroyRespuesta']);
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
    Route::post('/pacientes/{duenoId}/{mascotaId}/historial', [$c, 'agregarRegistroPaciente']);
    Route::put('/pacientes/{duenoId}/{mascotaId}/historial/{registroId}', [$c, 'editarRegistroPaciente']);
    Route::get('/mascotas', [$c, 'mascotas']);
    Route::post('/turnos', [$c, 'agendarParaPaciente']);
    Route::get('/horario', [$c, 'horario']);
    Route::put('/horario', [$c, 'guardarHorario']);
});

// Panel de administración.
Route::middleware(['firebase.token', 'solo.admin'])->prefix('admin')->group(function () {
    $c = \App\Http\Controllers\Api\AdminApiController::class;
    Route::get('/resumen', [$c, 'resumen']);
    Route::get('/usuarios', [$c, 'usuarios']);
    Route::put('/usuarios/{id}/rol', [$c, 'cambiarRol']);
    Route::put('/usuarios/{id}/activo', [$c, 'alternarActivo']);
    Route::put('/usuarios/{id}/veterinaria', [$c, 'asignarVeterinaria']);
    Route::post('/veterinarias', [$c, 'crearVeterinaria']);
    Route::put('/veterinarias/{id}', [$c, 'editarVeterinaria']);
    Route::delete('/veterinarias/{id}', [$c, 'eliminarVeterinaria']);
});

// Descarga del PDF del historial: link firmado y temporal, generado por pdf-link.
Route::get('/descargas/historial/{uid}/{mascota}', [\App\Http\Controllers\Api\MascotaApiController::class, 'pdf'])
    ->middleware('signed')
    ->name('api.historial.pdf');
