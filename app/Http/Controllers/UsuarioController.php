<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Kreait\Laravel\Firebase\Facades\Firebase;

class UsuarioController extends Controller
{
    private function authenticatedUser(): Authenticatable
    {
        $user = Auth::user();

        if (!$user) {
            abort(401);
        }

        return $user;
    }

    public function index()
    {
        $user = $this->authenticatedUser();
        return view('usuario.index', ['user' => $user]);
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        //
    }

    public function show(string $id)
    {
        //
    }

    public function edit()
    {
        $user = $this->authenticatedUser();
        $horario = null;
        if ($user->role === 'vet') {
            $db = Firebase::database();
            $horario = $db->getReference('usuarios/' . $user->getAuthIdentifier() . '/horario')->getValue();
        }

        return view('usuario.edit', ['user' => $user, 'horario' => $horario]);
    }

    public function update(Request $request)
    {
        $user = $this->authenticatedUser();
        $db = Firebase::database();
        $id = $user->getAuthIdentifier();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'foto' => 'nullable|image|max:2048',
        ]);

        // Chequeo manual de email duplicado (antes: unique:users,email,...)
        $todos = $db->getReference('usuarios')->getValue() ?? [];
        foreach ($todos as $otroId => $otroUsuario) {
            if ((string) $otroId !== (string) $id && is_array($otroUsuario) && ($otroUsuario['email'] ?? null) === $data['email']) {
                return back()->withErrors(['email' => 'Ese email ya está en uso.']);
            }
        }

        $actualizacion = [
            'name' => $data['name'],
            'email' => $data['email'],
        ];

        if ($request->hasFile('foto')) {
            $foto = $request->file('foto');
            $fotoBase64 = 'data:' . $foto->getMimeType() . ';base64,' . base64_encode(file_get_contents($foto->getRealPath()));
            $actualizacion['foto'] = $fotoBase64;
        }

        $db->getReference('usuarios/' . $id)->update($actualizacion);

        return redirect('/perfil')->with('success', '¡Perfil actualizado!');
    }

    /** Foto del usuario logueado (para la barra superior). */
    public function fotoPropia()
    {
        return $this->servirFoto(Firebase::database()->getReference('usuarios/' . auth()->id() . '/foto')->getValue());
    }

    /** Foto de un veterinario (se muestra en turnos e historial). Solo sirve fotos de veterinarios. */
    public function fotoVeterinario(string $id)
    {
        $db = Firebase::database();
        if ($db->getReference('usuarios/' . $id . '/role')->getValue() !== 'vet') {
            abort(404);
        }
        return $this->servirFoto($db->getReference('usuarios/' . $id . '/foto')->getValue());
    }

    private function servirFoto($dataUri)
    {
        if (!is_string($dataUri) || !preg_match('#^data:(image/[a-z0-9.+-]+);base64,(.+)$#is', $dataUri, $m)) {
            abort(404);
        }
        $binario = base64_decode($m[2], true);
        if ($binario === false) {
            abort(404);
        }
        return response($binario, 200, [
            'Content-Type' => $m[1],
            'Cache-Control' => 'private, max-age=60',
            'Vary' => 'Cookie',
        ]);
    }

    public function cambiarPassword(Request $request)
    {
        $request->validate([
            'password_actual' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user = $this->authenticatedUser();

        if (!Hash::check($request->password_actual, $user->getAuthPassword())) {
            return back()->withErrors(['password_actual' => 'La contraseña actual no es correcta.']);
        }

        $db = Firebase::database();
        $db->getReference('usuarios/' . $user->getAuthIdentifier())->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect('/perfil')->with('success', '¡Contraseña actualizada!');
    }

    public function guardarHorario(Request $request)
    {
        $user = $this->authenticatedUser();

        if (!method_exists($user, 'isVet') || !$user->isVet()) {
            abort(403);
        }

        $data = $request->validate([
            'dias' => 'required|array|min:1',
            'dias.*' => 'in:lunes,martes,miercoles,jueves,viernes,sabado,domingo',
            'hora_inicio' => 'required',
            'hora_fin' => 'required|after:hora_inicio',
            'duracion_min' => 'required|integer|in:15,20,30,45,60',
        ], [
            'dias.required' => 'Marcá al menos un día de atención.',
            'dias.min' => 'Marcá al menos un día de atención.',
            'hora_inicio.required' => 'Completá la hora "Desde".',
            'hora_fin.required' => 'Completá la hora "Hasta".',
            'hora_fin.after' => 'La hora "Hasta" tiene que ser posterior a la hora "Desde".',
            'duracion_min.required' => 'Elegí la duración de cada turno.',
            'duracion_min.in' => 'Elegí una duración de turno válida.',
        ]);

        $horario = [
            'dias' => $data['dias'],
            'hora_inicio' => $data['hora_inicio'],
            'hora_fin' => $data['hora_fin'],
            'duracion_min' => $data['duracion_min'],
        ];

        $db = Firebase::database();
        $db->getReference('usuarios/' . $user->getAuthIdentifier() . '/horario')->set($horario);

        return redirect('/perfil/editar')->with('success', '¡Horario actualizado!');
    }

    public function destroy(string $id)
    {
        //
    }
}