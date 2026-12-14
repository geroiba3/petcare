<?php

namespace App\Services;

use App\Mail\AvisoPetCare;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Recuperación de contraseña por correo.
 *
 * Se genera un token aleatorio, se guarda su hash (con vencimiento) en Firebase,
 * nodo `password_resets/{usuario}`, y se envía al correo un enlace a la web
 * para elegir la nueva contraseña. El token sirve una sola vez y vence a la hora.
 */
class RecuperarPassword
{
    private const MINUTOS_VALIDEZ = 60;

    /**
     * Envía el correo si el email pertenece a un usuario activo.
     * Nunca revela si el correo existe: quien llama muestra siempre el mismo mensaje.
     */
    public static function solicitar(string $email): void
    {
        try {
            $encontrado = self::buscarUsuario($email);
            if (!$encontrado) {
                return;
            }
            [$uid, $usuario] = $encontrado;
            if (($usuario['activo'] ?? true) === false) {
                return;
            }

            $token = Str::random(64);
            Firebase::database()->getReference('password_resets/' . $uid)->set([
                'hash' => hash('sha256', $token),
                'expira' => time() + self::MINUTOS_VALIDEZ * 60,
            ]);

            $enlace = rtrim(config('app.url'), '/') . '/restablecer-password?' . http_build_query([
                'token' => $token,
                'email' => $usuario['email'],
            ]);

            Mail::to($usuario['email'])->send(new AvisoPetCare(
                'Recuperá tu contraseña de PetCare',
                'Recuperá tu contraseña',
                $usuario['name'] ?? 'usuario/a',
                [
                    'Recibimos un pedido para cambiar la contraseña de tu cuenta.',
                    'Tocá el botón para elegir una nueva. El enlace sirve una sola vez y vence en ' . self::MINUTOS_VALIDEZ . ' minutos.',
                    'Si no fuiste vos, ignorá este correo: tu contraseña no cambia.',
                ],
                [],
                'Elegir nueva contraseña',
                $enlace,
            ));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar la recuperación de contraseña: ' . $e->getMessage());
        }
    }

    /** Verifica el token y guarda la nueva contraseña. Devuelve false si el enlace no es válido. */
    public static function restablecer(string $email, string $token, string $nuevaPassword): bool
    {
        $encontrado = self::buscarUsuario($email);
        if (!$encontrado) {
            return false;
        }
        [$uid] = $encontrado;

        $db = Firebase::database();
        $pedido = $db->getReference('password_resets/' . $uid)->getValue();
        if (!is_array($pedido) || empty($pedido['hash']) || (int) ($pedido['expira'] ?? 0) < time()) {
            return false;
        }
        if (!hash_equals($pedido['hash'], hash('sha256', $token))) {
            return false;
        }

        $db->getReference('usuarios/' . $uid)->update([
            'password' => Hash::make($nuevaPassword),
            'remember_token' => null,
        ]);
        $db->getReference('password_resets/' . $uid)->remove();
        return true;
    }

    /** @return array{0:string,1:array}|null [id, datos] */
    private static function buscarUsuario(string $email): ?array
    {
        $email = trim($email);
        if ($email === '') {
            return null;
        }
        $db = Firebase::database();
        foreach (array_unique([$email, strtolower($email)]) as $candidato) {
            $res = $db->getReference('usuarios')->orderByChild('email')->equalTo($candidato)->getValue();
            if (is_array($res) && $res) {
                $id = array_key_first($res);
                if (is_array($res[$id])) {
                    return [(string) $id, $res[$id]];
                }
            }
        }
        return null;
    }
}
