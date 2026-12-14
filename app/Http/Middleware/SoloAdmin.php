<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Deja pasar solo a administradores (se usa después de firebase.token). */
class SoloAdmin
{
    public function handle(Request $request, Closure $next)
    {
        if (($request->attributes->get('usuario')['role'] ?? null) !== 'admin') {
            return response()->json(['message' => 'Esta sección es solo para administradores.'], 403);
        }
        return $next($request);
    }
}
