<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Autentica las llamadas de la app móvil: la app manda el ID token de Firebase
 * en "Authorization: Bearer ..." y acá se verifica y se identifica al usuario.
 */
class FirebaseTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json(['message' => 'No autenticado'], 401);
        }

        try {
            $verificado = Firebase::auth()->verifyIdToken($token, false, 300);
            $uid = (string) $verificado->claims()->get('sub');
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Sesión inválida o vencida'], 401);
        }

        $usuario = Firebase::database()->getReference('usuarios/' . $uid)->getValue();
        if (!is_array($usuario) || ($usuario['activo'] ?? true) === false) {
            return response()->json(['message' => 'Usuario no disponible'], 403);
        }

        $request->attributes->set('uid', $uid);
        $request->attributes->set('usuario', $usuario);

        return $next($request);
    }
}
