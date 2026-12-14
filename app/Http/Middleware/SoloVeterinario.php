<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Deja pasar solo a usuarios con rol veterinario (se usa después de firebase.token). */
class SoloVeterinario
{
    public function handle(Request $request, Closure $next)
    {
        if (($request->attributes->get('usuario')['role'] ?? null) !== 'vet') {
            return response()->json(['message' => 'Esta sección es solo para veterinarios.'], 403);
        }
        return $next($request);
    }
}
