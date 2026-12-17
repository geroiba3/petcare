<?php

namespace App\Services;

use App\Mail\AvisoPetCare;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Correos automáticos de PetCare al email registrado del dueño:
 *  - confirmación al agendar un turno,
 *  - recordatorio el día anterior al turno,
 *  - aviso cuando se acerca el vencimiento de una vacuna o desparasitación.
 *
 * Los avisos ya enviados se guardan en Firebase (nodo `recordatorios_enviados`)
 * para no repetirlos aunque el proceso se ejecute varias veces.
 */
class Recordatorios
{
    /** Días de anticipación para avisar el vencimiento de una vacuna (de mayor a menor). */
    public const AVISOS_VACUNA = [30, 7];

    private const ZONA = 'America/Argentina/Buenos_Aires';

    /** Confirmación inmediata al agendar un turno. Nunca interrumpe la reserva si falla. */
    public static function turnoAgendado(array $turno, string $turnoId): void
    {
        try {
            $dueno = self::destinatario($turno['usuario_id'] ?? '');
            if (!$dueno) {
                Log::warning('Confirmación de turno ' . $turnoId . ' NO enviada: no se encontró un dueño activo con email válido (usuario_id=' . ($turno['usuario_id'] ?? 'vacío') . ').');
                return;
            }

            $porVet = !empty($turno['agendado_por']);
            $lineas = [$porVet
                ? 'Tu veterinario/a agendó un turno para tu mascota. Estos son los datos:'
                : 'Tu turno quedó reservado. Estos son los datos:'];

            self::enviar(
                $dueno['email'],
                new AvisoPetCare(
                    'Turno confirmado para ' . ($turno['mascota_nombre'] ?? 'tu mascota'),
                    '¡Turno confirmado!',
                    $dueno['nombre'],
                    $lineas,
                    self::detalleTurno($turno),
                    'Ver mis turnos',
                    url('/turnos'),
                )
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar la confirmación del turno ' . $turnoId . ': ' . $e->getMessage());
        }
    }

    /**
     * Envía los recordatorios que correspondan hoy. Devuelve cuántos mandó.
     *
     * @return array{turnos:int, vacunas:int}
     */
    public static function enviarPendientes(?Carbon $ahora = null): array
    {
        $hoy = ($ahora ?? Carbon::now(self::ZONA))->copy()->startOfDay();
        $db = Firebase::database();

        $usuarios = $db->getReference('usuarios')->getValue() ?? [];
        $enviados = $db->getReference('recordatorios_enviados')->getValue() ?? [];

        return [
            'turnos' => self::recordarTurnos($db, $usuarios, $enviados, $hoy),
            'vacunas' => self::recordarVacunas($db, $usuarios, $enviados, $hoy),
        ];
    }

    private static function recordarTurnos($db, array $usuarios, array $enviados, Carbon $hoy): int
    {
        $cantidad = 0;
        $turnos = $db->getReference('turnos_pendientes')->getValue() ?? [];

        foreach ($turnos as $turnoId => $turno) {
            if (!is_array($turno) || ($turno['estado'] ?? '') !== 'pendiente') {
                continue;
            }
            $clave = 'turno_' . $turnoId;
            if (isset($enviados[$clave])) {
                continue;
            }

            try {
                $fecha = Carbon::parse($turno['fecha'], self::ZONA)->startOfDay();
            } catch (\Throwable) {
                continue;
            }
            // Se recuerda el día anterior al turno (si el turno es para hoy ya no hay "mañana").
            if (!$fecha->isSameDay($hoy->copy()->addDay())) {
                continue;
            }
            // Si se agendó hoy mismo, alcanza con el correo de confirmación.
            if (str_starts_with((string) ($turno['created_at'] ?? ''), $hoy->toDateString())) {
                continue;
            }

            $dueno = self::destinatarioDe($usuarios, $turno['usuario_id'] ?? '');
            if (!$dueno) {
                continue;
            }

            $ok = self::enviar($dueno['email'], new AvisoPetCare(
                'Recordatorio: mañana tenés turno con ' . ($turno['mascota_nombre'] ?? 'tu mascota'),
                'Recordatorio de turno',
                $dueno['nombre'],
                ['Te recordamos que mañana tenés un turno. Si no podés asistir, cancelalo desde PetCare para liberar el horario.'],
                self::detalleTurno($turno),
                'Ver mis turnos',
                url('/turnos'),
            ));

            if ($ok) {
                $db->getReference('recordatorios_enviados/' . $clave)->set(now()->toDateTimeString());
                $cantidad++;
            }
        }

        return $cantidad;
    }

    private static function recordarVacunas($db, array $usuarios, array $enviados, Carbon $hoy): int
    {
        $cantidad = 0;
        $mascotas = $db->getReference('mascotas')->getValue() ?? [];
        $historial = $db->getReference('historial')->getValue() ?? [];

        foreach ($historial as $duenoId => $porMascota) {
            $dueno = self::destinatarioDe($usuarios, (string) $duenoId);
            if (!$dueno || !is_array($porMascota)) {
                continue;
            }

            foreach ($porMascota as $mascotaId => $registros) {
                $mascota = $mascotas[$duenoId][$mascotaId] ?? null;
                if (!is_array($mascota) || ($mascota['activo'] ?? true) === false || !is_array($registros)) {
                    continue;
                }

                foreach ($registros as $registroId => $r) {
                    if (!is_array($r) || !in_array($r['tipo'] ?? '', ['vacuna', 'desparasitacion'], true)
                        || empty($r['proximo_vencimiento'])) {
                        continue;
                    }

                    try {
                        $vence = Carbon::parse($r['proximo_vencimiento'], self::ZONA)->startOfDay();
                    } catch (\Throwable) {
                        continue;
                    }
                    $dias = (int) $hoy->diffInDays($vence, false);
                    if ($dias < 0 || self::fueRenovada($registros, $registroId, $r)) {
                        continue;
                    }

                    $etapa = self::etapaAviso($dias);
                    if ($etapa === null) {
                        continue;
                    }
                    $clave = 'vacuna_' . $duenoId . '_' . $mascotaId . '_' . $registroId . '_' . $etapa . 'd';
                    // Si ya se avisó en una etapa más cercana, no se vuelve a la más lejana.
                    if (self::yaAvisado($enviados, $duenoId, $mascotaId, $registroId, $etapa)) {
                        continue;
                    }

                    $tipo = ($r['tipo'] === 'vacuna') ? 'vacuna' : 'desparasitación';
                    $cuando = $dias === 0 ? 'vence hoy' : ($dias === 1 ? 'vence mañana' : "vence en $dias días");

                    $ok = self::enviar($dueno['email'], new AvisoPetCare(
                        ucfirst($tipo) . ' por vencer: ' . ($mascota['nombre'] ?? 'tu mascota'),
                        'Se acerca el vencimiento de una ' . $tipo,
                        $dueno['nombre'],
                        ["La $tipo de " . ($mascota['nombre'] ?? 'tu mascota') . " $cuando. Te recomendamos sacar un turno con tu veterinario/a para renovarla."],
                        [
                            'Mascota' => $mascota['nombre'] ?? '',
                            ucfirst($tipo) => $r['nombre'] ?? '',
                            'Vence el' => $vence->format('d/m/Y'),
                        ],
                        'Sacar un turno',
                        url('/turnos/create'),
                    ));

                    if ($ok) {
                        $db->getReference('recordatorios_enviados/' . $clave)->set(now()->toDateTimeString());
                        $cantidad++;
                    }
                }
            }
        }

        return $cantidad;
    }

    /** 30 → primer aviso (≤30 días y >7), 7 → segundo aviso (≤7 días); null si falta más. */
    private static function etapaAviso(int $dias): ?int
    {
        $umbrales = self::AVISOS_VACUNA;
        sort($umbrales);               // [7, 30]
        foreach ($umbrales as $umbral) {
            if ($dias <= $umbral) {
                return $umbral;
            }
        }
        return null;
    }

    private static function yaAvisado(array $enviados, $duenoId, $mascotaId, $registroId, int $etapa): bool
    {
        foreach (self::AVISOS_VACUNA as $umbral) {
            if ($umbral <= $etapa && isset($enviados['vacuna_' . $duenoId . '_' . $mascotaId . '_' . $registroId . '_' . $umbral . 'd'])) {
                return true;
            }
        }
        return false;
    }

    /** Hay un registro posterior del mismo tipo y nombre: la vacuna ya se renovó. */
    private static function fueRenovada(array $registros, $registroId, array $r): bool
    {
        $nombre = mb_strtolower(trim((string) ($r['nombre'] ?? '')));
        foreach ($registros as $otroId => $otro) {
            if ((string) $otroId === (string) $registroId || !is_array($otro)) {
                continue;
            }
            if (($otro['tipo'] ?? null) === ($r['tipo'] ?? null)
                && mb_strtolower(trim((string) ($otro['nombre'] ?? ''))) === $nombre
                && strcmp((string) ($otro['fecha'] ?? ''), (string) ($r['fecha'] ?? '')) > 0) {
                return true;
            }
        }
        return false;
    }

    private static function detalleTurno(array $t): array
    {
        $fecha = Carbon::parse($t['fecha'] ?? now(), self::ZONA);
        return array_filter([
            'Mascota' => $t['mascota_nombre'] ?? null,
            'Fecha' => $fecha->format('d/m/Y'),
            'Hora' => $t['hora'] ?? null,
            'Veterinaria' => $t['veterinaria_nombre'] ?? null,
            'Motivo' => $t['motivo'] ?? null,
        ]);
    }

    private static function destinatario(string $uid): ?array
    {
        if ($uid === '') {
            return null;
        }
        $usuario = Firebase::database()->getReference('usuarios/' . $uid)->getValue();
        return self::armarDestinatario($usuario);
    }

    private static function destinatarioDe(array $usuarios, $uid): ?array
    {
        return self::armarDestinatario($usuarios[$uid] ?? null);
    }

    private static function armarDestinatario($usuario): ?array
    {
        if (!is_array($usuario) || ($usuario['activo'] ?? true) === false) {
            return null;
        }
        $email = trim((string) ($usuario['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return null;
        }
        return ['email' => $email, 'nombre' => $usuario['name'] ?? 'dueño/a'];
    }

    private static function enviar(string $email, AvisoPetCare $mail): bool
    {
        try {
            Mail::to($email)->send($mail);
            return true;
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar el correo a ' . $email . ': ' . $e->getMessage());
            return false;
        }
    }
}
