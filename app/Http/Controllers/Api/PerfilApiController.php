<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Perfil del usuario para la app móvil: ver, editar datos y foto, cambiar contraseña.
 */
class PerfilApiController extends Controller
{
    public function show(Request $request)
    {
        $u = $request->attributes->get('usuario');

        return response()->json([
            'id' => $request->attributes->get('uid'),
            'name' => $u['name'] ?? '',
            'email' => $u['email'] ?? '',
            'role' => $u['role'] ?? 'user',
            'foto' => $u['foto'] ?? null,
        ]);
    }

    /** Foto de un veterinario (se muestra en turnos e historial de la app). Solo sirve fotos de veterinarios. */
    public function fotoVeterinario(string $id)
    {
        $db = Firebase::database();
        if ($db->getReference('usuarios/' . $id . '/role')->getValue() !== 'vet') {
            abort(404);
        }
        return \App\Services\PerfilVeterinario::respuestaFoto($db->getReference('usuarios/' . $id . '/foto')->getValue());
    }

    public function update(Request $request)
    {
        $uid = $request->attributes->get('uid');

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            // Foto como data URI (data:image/jpeg;base64,...), de hasta ~2 MB. false = quitarla.
            'foto' => ['nullable', 'regex:/^data:image\/(png|jpe?g|webp);base64,[A-Za-z0-9+\/=]+$/', 'max:2800000'],
            'quitar_foto' => 'nullable|boolean',
        ]);

        $db = Firebase::database();
        foreach ($db->getReference('usuarios')->getValue() ?? [] as $otroId => $otro) {
            if ((string) $otroId !== (string) $uid && is_array($otro)
                && mb_strtolower($otro['email'] ?? '') === mb_strtolower($data['email'])) {
                return response()->json(['message' => 'Ese email ya está en uso.'], 422);
            }
        }

        $cambios = ['name' => trim($data['name']), 'email' => trim($data['email'])];
        if (!empty($data['foto'])) {
            $cambios['foto'] = $data['foto'];
        } elseif (!empty($data['quitar_foto'])) {
            $cambios['foto'] = null;
        }

        $db->getReference('usuarios/' . $uid)->update($cambios);

        return response()->json(['message' => '¡Perfil actualizado!'] + $cambios);
    }

    public function cambiarPassword(Request $request)
    {
        $data = $request->validate([
            'password_actual' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.min' => 'La contraseña nueva debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña nueva.',
        ]);

        $uid = $request->attributes->get('uid');
        $usuario = $request->attributes->get('usuario');

        if (empty($usuario['password']) || !Hash::check($data['password_actual'], $usuario['password'])) {
            return response()->json(['message' => 'La contraseña actual no es correcta.'], 422);
        }

        Firebase::database()->getReference('usuarios/' . $uid)->update([
            'password' => Hash::make($data['password']),
        ]);

        return response()->json(['message' => '¡Contraseña actualizada!']);
    }
}
