<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\MascotaController;
use App\Http\Controllers\TurnoController;
use App\Http\Controllers\HistorialController;
use App\Http\Controllers\VeterinarioController;
use App\Http\Controllers\VeterinariaController as VeterinariaPublicController;
use App\Http\Controllers\UsuarioController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\ForoController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\VeterinariaController;
use App\Http\Controllers\Admin\UsuarioAdminController;
use App\Http\Controllers\Admin\MascotaAdminController;


Route::get('/', function () {
    return view('index');
});

Route::get('/membresias', function () {
    return view('membresias');
})->name('membresias');

Route::get('/servicios', function () {
    return view('servicios');
})->name('servicios');

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

// Recuperación de contraseña por correo.
Route::get('/olvide-password', [\App\Http\Controllers\RecuperarPasswordController::class, 'formulario'])->name('password.olvide');
Route::post('/olvide-password', [\App\Http\Controllers\RecuperarPasswordController::class, 'enviar'])->middleware('throttle:5,1')->name('password.olvide.enviar');
Route::get('/restablecer-password', [\App\Http\Controllers\RecuperarPasswordController::class, 'formularioRestablecer'])->name('password.restablecer');
Route::post('/restablecer-password', [\App\Http\Controllers\RecuperarPasswordController::class, 'restablecer'])->middleware('throttle:10,1')->name('password.restablecer.guardar');

Route::post('/logout', function () {
    Auth::logout();
    return redirect('/');
})->name('logout');
Route::get('/logout', function () {
    return redirect('/login');
});
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

Route::get('/perfil', [UsuarioController::class, 'index'])->name('perfil');
Route::get('/perfil/editar', [UsuarioController::class, 'edit'])->name('perfil.edit');
Route::put('/perfil', [UsuarioController::class, 'update'])->name('perfil.update');
Route::get('/perfil/foto', [UsuarioController::class, 'fotoPropia'])->name('perfil.foto');
Route::get('/veterinarios/{id}/foto', [UsuarioController::class, 'fotoVeterinario'])->name('vet.foto');
Route::post('/perfil/password', [UsuarioController::class, 'cambiarPassword'])->name('perfil.password');


Route::get('/mascotas', [MascotaController::class, 'index'])->name('mascotas')->middleware('rol:user');
Route::get('/mascotas/crear', [MascotaController::class, 'create'])->name('mascotas.crear')->middleware('rol:user');
Route::post('/mascotas', [MascotaController::class, 'store'])->name('mascotas.store')->middleware('rol:user');
Route::get('/mascotas/{id}/editar', [MascotaController::class, 'edit'])->name('mascotas.editar')->middleware('rol:user');
Route::put('/mascotas/{id}', [MascotaController::class, 'update'])->name('mascotas.update')->middleware('rol:user');
Route::delete('/mascotas/{id}', [MascotaController::class, 'destroy'])->name('mascotas.destroy')->middleware('rol:user');


Route::get('/turnos', [TurnoController::class, 'index'])->name('turnos')->middleware('rol:user');
Route::get('/turnos/crear', [TurnoController::class, 'create'])->name('turnos.crear')->middleware('rol:user,vet');
Route::post('/turnos', [TurnoController::class, 'store'])->name('turnos.store')->middleware('rol:user,vet');
Route::delete('/turnos/{id}', [TurnoController::class, 'destroy'])->name('turnos.destroy')->middleware('rol:user');
Route::get('/turnos/{id}/calendario', [TurnoController::class, 'calendario'])->name('turnos.calendario')->middleware('rol:user');

Route::get('/mascotas/{mascotaId}/historial', [HistorialController::class, 'index'])->name('historial.index')->middleware('rol:user');
Route::get('/historial/{mascotaId}/crear', [HistorialController::class, 'create'])->name('historial.create')->middleware('rol:user');
Route::post('/historial/{mascotaId}', [HistorialController::class, 'store'])->name('historial.store')->middleware('rol:user');

Route::get('/veterinario', [VeterinarioController::class, 'index'])->name('veterinario.index');
Route::get('/veterinario/turnos/{turnoId}/completar', [VeterinarioController::class, 'completar'])->name('veterinario.completar');
Route::post('/veterinario/turnos/{turnoId}/completar', [VeterinarioController::class, 'guardarConsulta'])->name('veterinario.guardar');
Route::get('/veterinario/buscar', [VeterinarioController::class, 'buscar'])->name('veterinario.buscar');
Route::get('/veterinario/mascotas/{userId}/{mascotaId}/historial', [VeterinarioController::class, 'historialMascota'])->name('veterinario.historial');
Route::get('/mascotas/{mascotaId}/historial/pdf', [HistorialController::class, 'pdf'])->name('historial.pdf')->middleware('rol:user');
Route::get('/mascotas/{mascotaId}/historial/{registroId}', [HistorialController::class, 'show'])->name('historial.show')->middleware('rol:user');
Route::get('/veterinario/mascotas/{userId}/{mascotaId}/historial/nuevo', [VeterinarioController::class, 'crearRegistro'])->name('veterinario.registro.crear');
Route::post('/veterinario/mascotas/{userId}/{mascotaId}/historial', [VeterinarioController::class, 'guardarRegistro'])->name('veterinario.registro.guardar');
Route::get('/veterinario/mascotas/{userId}/{mascotaId}/historial/pdf', [VeterinarioController::class, 'historialPdf'])->name('veterinario.historial.pdf');
Route::get('/veterinario/mascotas/{userId}/{mascotaId}/historial/{registroId}', [VeterinarioController::class, 'detalleRegistro'])->name('veterinario.historial.detalle');
Route::get('/veterinario/mascotas/{userId}/{mascotaId}/historial/{registroId}/editar', [VeterinarioController::class, 'editarRegistro'])->name('veterinario.registro.editar');
Route::put('/veterinario/mascotas/{userId}/{mascotaId}/historial/{registroId}', [VeterinarioController::class, 'actualizarRegistro'])->name('veterinario.registro.actualizar');


Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::resource('veterinarias', VeterinariaController::class)->except(['show']);
});
Route::get('/veterinarias', [VeterinariaPublicController::class, 'index'])->name('veterinarias');
Route::get('/foro', [ForoController::class, 'index'])->name('foro.index');
Route::get('/foro/nuevo', [ForoController::class, 'create'])->name('foro.create');
Route::post('/foro', [ForoController::class, 'store'])->name('foro.store');
Route::get('/foro/{categoria}/{postId}', [ForoController::class, 'show'])->name('foro.show');
Route::post('/foro/{categoria}/{postId}/responder', [ForoController::class, 'responder'])->name('foro.responder');
Route::delete('/foro/{categoria}/{postId}', [ForoController::class, 'destroyPost'])->name('foro.destroy');
Route::delete('/foro/{categoria}/{postId}/respuesta/{respuestaId}', [ForoController::class, 'destroyRespuesta'])->name('foro.respuesta.destroy');

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('veterinarias', VeterinariaController::class)->except(['show']);
    Route::get('usuarios', [UsuarioAdminController::class, 'index'])->name('usuarios.index');
    Route::get('usuarios/{id}/editar', [UsuarioAdminController::class, 'edit'])->name('usuarios.edit');
    Route::put('usuarios/{id}', [UsuarioAdminController::class, 'update'])->name('usuarios.update');
    Route::put('usuarios/{id}/rol', [UsuarioAdminController::class, 'cambiarRol'])->name('usuarios.rol');
    Route::put('usuarios/{id}/activo', [UsuarioAdminController::class, 'toggleActivo'])->name('usuarios.activo');
    Route::get('veterinarios', [UsuarioAdminController::class, 'veterinarios'])->name('veterinarios.index');
    Route::put('veterinarios/{id}/veterinaria', [UsuarioAdminController::class, 'asignarVeterinaria'])->name('veterinarios.veterinaria');
    Route::get('mascotas', [MascotaAdminController::class, 'index'])->name('mascotas.index');
    Route::get('mascotas/{userId}/{mascotaId}/editar', [MascotaAdminController::class, 'edit'])->name('mascotas.edit');
    Route::put('mascotas/{userId}/{mascotaId}', [MascotaAdminController::class, 'update'])->name('mascotas.update');
    Route::put('mascotas/{userId}/{mascotaId}/activo', [MascotaAdminController::class, 'toggleActivo'])->name('mascotas.activo');
});
Route::put('/perfil/horario', [UsuarioController::class, 'guardarHorario'])->name('perfil.horario');
});

Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/app', [GoogleController::class, 'redirectApp'])->name('google.redirect.app');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');

// Disparador de recordatorios para un servicio externo de cron (Render gratis no trae scheduler).
// Uso: GET /tareas/recordatorios?token=<CRON_TOKEN>
Route::get('/tareas/recordatorios', function (\Illuminate\Http\Request $request) {
    $token = (string) config('services.cron_token');
    if ($token === '' || !hash_equals($token, (string) $request->query('token'))) {
        abort(404);
    }
    return response()->json(\App\Services\Recordatorios::enviarPendientes());
})->name('tareas.recordatorios');
