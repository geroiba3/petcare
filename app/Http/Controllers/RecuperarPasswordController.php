<?php

namespace App\Http\Controllers;

use App\Services\RecuperarPassword;
use Illuminate\Http\Request;

class RecuperarPasswordController extends Controller
{
    public function formulario()
    {
        return view('auth.olvide');
    }

    public function enviar(Request $request)
    {
        $data = $request->validate(
            ['email' => 'required|email'],
            ['email.required' => 'Escribí tu correo.', 'email.email' => 'Escribí un correo válido.']
        );

        RecuperarPassword::solicitar($data['email']);

        return back()->with('success', 'Si el correo está registrado, te enviamos un enlace para elegir una nueva contraseña. Revisá también la carpeta de spam.');
    }

    public function formularioRestablecer(Request $request)
    {
        return view('auth.restablecer', [
            'token' => (string) $request->query('token', ''),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function restablecer(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.required' => 'Escribí la nueva contraseña.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'password.confirmed' => 'La confirmación no coincide con la contraseña.',
        ]);

        if (!RecuperarPassword::restablecer($data['email'], $data['token'], $data['password'])) {
            return back()->withInput($request->only('email'))
                ->withErrors(['token' => 'El enlace no es válido o ya venció. Pedí uno nuevo.']);
        }

        return redirect()->route('login')->with('success', '¡Listo! Ya podés iniciar sesión con tu nueva contraseña.');
    }
}
