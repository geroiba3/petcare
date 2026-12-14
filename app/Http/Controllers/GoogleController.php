<?php

namespace App\Http\Controllers;

use App\Models\FirebaseUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Kreait\Laravel\Firebase\Facades\Firebase;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
    public function redirect()
    {
        return Socialite::driver('google')->redirect();
    }

    /**
     * Inicio de sesión con Google desde la app móvil.
     * La app abre esta dirección en el navegador con ?redirect=<dirección de la app> y,
     * al terminar, Google vuelve al mismo callback de la web (state = "app:<redirect>").
     */
    public function redirectApp(\Illuminate\Http\Request $request)
    {
        $redirect = (string) $request->query('redirect', '');
        if (!$this->redirectAppValido($redirect)) {
            abort(400, 'Dirección de retorno no permitida.');
        }

        return Socialite::driver('google')
            ->stateless()
            ->with(['state' => 'app:' . rtrim(strtr(base64_encode($redirect), '+/', '-_'), '=')])
            ->redirect();
    }

    /** Solo se devuelve el token a la app de PetCare (o a Expo Go / localhost durante el desarrollo). */
    private function redirectAppValido(string $redirect): bool
    {
        return (bool) preg_match('#^(petcaremobile://|exp://|exps://|http://localhost:\d+)#', $redirect);
    }

    public function callback()
    {
        $googleUser = Socialite::driver('google')->stateless()->user();
        $db = Firebase::database();

        // Buscar si ya existe un usuario con ese email
                // Buscar si ya existe un usuario con ese email
        \Log::info('Buscando usuario con email: ' . $googleUser->getEmail());

        $resultados = $db->getReference('usuarios')
            ->orderByChild('email')
            ->equalTo($googleUser->getEmail())
            ->getValue();

        \Log::info('Resultado de la búsqueda: ' . json_encode($resultados));

        if ($resultados) {
            $id = array_key_first($resultados);
            $user = new FirebaseUser($id, $resultados[$id]);
        } else {
            // Crear usuario nuevo con un ID incremental simple (siguiendo el patrón de IDs cortos ya usado)
            $ref = $db->getReference('usuarios')->push([
                'name' => $googleUser->getName(),
                'email' => $googleUser->getEmail(),
                'password' => Hash::make(Str::random(24)),
                'role' => 'user',
                'activo' => true,
                'created_at' => now()->toDateTimeString(),
            ]);
            $id = $ref->getKey();
            $user = new FirebaseUser($id, $db->getReference('usuarios/' . $id)->getValue());
        }

        // Si el inicio de sesión vino de la app, se le devuelve un token de Firebase en vez de abrir sesión web.
        $state = (string) request('state', '');
        if (str_starts_with($state, 'app:')) {
            $redirect = (string) base64_decode(strtr(substr($state, 4), '-_', '+/'));
            if (!$this->redirectAppValido($redirect)) {
                abort(400, 'Dirección de retorno no permitida.');
            }
            $separador = str_contains($redirect, '?') ? '&' : '?';
            if (!$user->activo) {
                return redirect()->away($redirect . $separador . 'error=inactivo');
            }
            $token = Firebase::auth()->createCustomToken($user->getAuthIdentifier())->toString();

            return redirect()->away($redirect . $separador . 'token=' . $token);
        }

        if (!$user->activo) {
            return redirect('/login')->with('error', 'Tu cuenta está desactivada. Contactá al administrador.');
        }
      \Log::info('Google login - user id: ' . $user->getAuthIdentifier() . ' email: ' . $user->email . ' activo: ' . var_export($user->activo, true));

        Auth::login($user);

        \Log::info('Después de Auth::login - check: ' . var_export(Auth::check(), true) . ' id: ' . var_export(Auth::id(), true));

        return redirect('/dashboard');
    }
}