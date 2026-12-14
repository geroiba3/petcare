<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restringe una ruta a ciertos roles. Uso: ->middleware('rol:user') o ->middleware('rol:user,vet').
 * Quien no tiene el rol vuelve a su panel (dueño: dashboard, veterinario: panel veterinario, admin: panel admin).
 */
class RolMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = Auth::user();
        $rol = $user->role ?? 'user';

        if (!in_array($rol, $roles, true)) {
            $destino = match ($rol) {
                'admin' => route('admin.dashboard'),
                'vet' => route('veterinario.index'),
                default => '/dashboard',
            };

            return redirect($destino)->with('error', 'Esa sección es solo para dueños de mascotas.');
        }

        return $next($request);
    }
}
