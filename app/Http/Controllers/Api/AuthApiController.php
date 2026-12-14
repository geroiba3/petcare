<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FirebaseUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Kreait\Laravel\Firebase\Facades\Firebase;

class AuthApiController extends Controller
{
    /** Pide el correo de recuperación. Responde siempre lo mismo, exista o no el correo. */
    public function olvidePassword(Request $request)
    {
        $data = $request->validate(
            ['email' => 'required|email'],
            ['email.required' => 'Escribí tu correo.', 'email.email' => 'Escribí un correo válido.']
        );

        \App\Services\RecuperarPassword::solicitar($data['email']);

        return response()->json(['message' => 'Si el correo está registrado, te enviamos un enlace para elegir una nueva contraseña.']);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $provider = Auth::createUserProvider('users');
        $user = $provider->retrieveByCredentials(['email' => $request->email]);

        if (!$user || !$provider->validateCredentials($user, ['password' => $request->password])) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        if (!($user->activo ?? true)) {
            return response()->json(['message' => 'Usuario inactivo'], 403);
        }

        $auth = Firebase::auth();
        $customToken = $auth->createCustomToken($user->getAuthIdentifier());

        return response()->json(['token' => $customToken->toString()]);
    }

    /** Registro de usuarios nuevos (siempre con rol "user"), igual que la web. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'name.required' => 'Escribí tu nombre.',
            'email.required' => 'Escribí tu email.',
            'email.email' => 'El email no es válido.',
            'password.required' => 'Escribí una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña.',
        ]);

        $db = Firebase::database();
        foreach ($db->getReference('usuarios')->getValue() ?? [] as $otro) {
            if (is_array($otro) && mb_strtolower($otro['email'] ?? '') === mb_strtolower($data['email'])) {
                return response()->json(['message' => 'Ese email ya está en uso.'], 422);
            }
        }

        $ref = $db->getReference('usuarios')->push([
            'name' => trim($data['name']),
            'email' => trim($data['email']),
            'password' => \Illuminate\Support\Facades\Hash::make($data['password']),
            'role' => 'user',
            'activo' => true,
            'created_at' => now()->toDateTimeString(),
        ]);

        return response()->json(['id' => $ref->getKey(), 'message' => '¡Cuenta creada! Ya podés iniciar sesión.'], 201);
    }
}
