<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Panel del veterinario para la app móvil: agenda, completar consultas,
 * historial de sus pacientes y horario de atención. Mismas reglas que la web.
 */
class VetApiController extends Controller
{
    /** Turnos pendientes del veterinario, ordenados por fecha y hora. */
    public function agenda(Request $request)
    {
        $uid = $request->attributes->get('uid');
        $db = Firebase::database();

        $lista = [];
        foreach ($db->getReference('turnos_pendientes')->getValue() ?? [] as $turnoId => $t) {
            if (!is_array($t) || ($t['estado'] ?? '') !== 'pendiente' || (string) ($t['vet_id'] ?? '') !== $uid) {
                continue;
            }
            $lista[] = [
                'id' => (string) $turnoId,
                'fecha' => $t['fecha'] ?? '',
                'hora' => $t['hora'] ?? '',
                'mascota_nombre' => $t['mascota_nombre'] ?? '',
                'dueno_nombre' => $t['usuario_nombre'] ?? '',
                'motivo' => $t['motivo'] ?? '',
                'veterinaria_nombre' => $t['veterinaria_nombre'] ?? '',
                'agendado_por_vet' => !empty($t['agendado_por']),
            ];
        }
        usort($lista, fn($a, $b) => strcmp($a['fecha'] . $a['hora'], $b['fecha'] . $b['hora']));

        return response()->json([
            'turnos' => $lista,
            'horario' => $db->getReference('usuarios/' . $uid . '/horario')->getValue(),
        ]);
    }

    /** Datos de un turno para completar la consulta. */
    public function turno(Request $request, string $id)
    {
        $turno = $this->turnoPropio($request, $id);
        if ($turno instanceof \Illuminate\Http\JsonResponse) {
            return $turno;
        }

        $mascota = Firebase::database()->getReference('mascotas/' . $turno['usuario_id'] . '/' . $turno['mascota_id'])->getValue() ?? [];

        return response()->json([
            'id' => $id,
            'fecha' => $turno['fecha'] ?? '',
            'hora' => $turno['hora'] ?? '',
            'mascota_nombre' => $turno['mascota_nombre'] ?? '',
            'especie' => $mascota['especie'] ?? '',
            'raza' => $mascota['raza'] ?? '',
            'foto' => $mascota['foto'] ?? null,
            'dueno_nombre' => $turno['usuario_nombre'] ?? '',
            'motivo' => $turno['motivo'] ?? '',
        ]);
    }

    /** Guarda la consulta en el historial y marca el turno como completado. */
    public function completar(Request $request, string $id)
    {
        $turno = $this->turnoPropio($request, $id);
        if ($turno instanceof \Illuminate\Http\JsonResponse) {
            return $turno;
        }

        $data = $request->validate([
            'tipo' => 'required|in:vacuna,enfermedad,tratamiento,desparasitacion,consulta',
            'diagnostico' => 'required|string|max:500',
            'proximo_vencimiento' => 'nullable|date_format:Y-m-d|after:today',
        ], [
            'tipo.required' => 'Elegí el tipo de consulta.',
            'diagnostico.required' => 'Escribí el diagnóstico o las notas de la consulta.',
            'proximo_vencimiento.after' => 'El próximo vencimiento tiene que ser posterior a hoy.',
            'proximo_vencimiento.date_format' => 'El próximo vencimiento debe tener el formato AAAA-MM-DD.',
        ]);

        $db = Firebase::database();
        $duenoId = $turno['usuario_id'];
        $mascotaId = $turno['mascota_id'];

        if (!$db->getReference('turnos/' . $duenoId . '/' . $id)->getValue()) {
            $db->getReference('turnos_pendientes/' . $id)->remove();
            return response()->json(['message' => 'Este turno fue cancelado por el dueño y ya no está disponible.'], 410);
        }

        $db->getReference('historial/' . $duenoId . '/' . $mascotaId)->push([
            'tipo' => $data['tipo'],
            'nombre' => $turno['motivo'] ?? '',
            'fecha' => now('America/Argentina/Buenos_Aires')->toDateString(),
            'proximo_vencimiento' => $data['proximo_vencimiento'] ?? null,
            'descripcion' => $data['diagnostico'],
            'creado_por' => 'veterinario',
            'veterinario_nombre' => $request->attributes->get('usuario')['name'] ?? '',
            'veterinaria_nombre' => $turno['veterinaria_nombre'] ?? null,
            'turno_id' => $id,
            'created_at' => now()->toDateTimeString(),
        ]);
        $db->getReference('turnos_pendientes/' . $id)->update(['estado' => 'completado']);
        $db->getReference('turnos/' . $duenoId . '/' . $id)->update(['estado' => 'completado']);

        return response()->json(['message' => 'Consulta guardada en el historial.']);
    }

    /** Pacientes del veterinario (mascotas con turno asignado o atendido), con búsqueda opcional. */
    public function pacientes(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $db = Firebase::database();
        $resultado = [];

        foreach ($this->pacientesDelVeterinario($request) as $duenoId => $mascotas) {
            $dueno = $db->getReference('usuarios/' . $duenoId)->getValue();
            if (!is_array($dueno)) {
                continue;
            }
            $nombreDueno = $dueno['name'] ?? '';
            $coincideDueno = $q === '' || stripos($nombreDueno, $q) !== false || stripos($dueno['email'] ?? '', $q) !== false;

            foreach (array_keys($mascotas) as $mascotaId) {
                $m = $db->getReference('mascotas/' . $duenoId . '/' . $mascotaId)->getValue();
                if (!is_array($m)) {
                    continue;
                }
                if ($coincideDueno || stripos($m['nombre'] ?? '', $q) !== false) {
                    $resultado[] = [
                        'usuario_id' => (string) $duenoId,
                        'mascota_id' => (string) $mascotaId,
                        'mascota_nombre' => $m['nombre'] ?? '',
                        'especie' => $m['especie'] ?? '',
                        'dueno_nombre' => $nombreDueno,
                    ];
                }
            }
        }

        return response()->json($resultado);
    }

    public function historialPaciente(Request $request, string $duenoId, string $mascotaId)
    {
        if (!$this->esPaciente($request, $duenoId, $mascotaId)) {
            return response()->json(['message' => 'Solo podés ver el historial de las mascotas que atendés.'], 403);
        }

        $db = Firebase::database();
        $mascota = $db->getReference('mascotas/' . $duenoId . '/' . $mascotaId)->getValue();
        if (!is_array($mascota)) {
            return response()->json(['message' => 'Mascota no encontrada.'], 404);
        }

        return response()->json([
            'mascota' => ['nombre' => $mascota['nombre'] ?? ''],
            'registros' => MascotaApiController::listaRegistros($db->getReference('historial/' . $duenoId . '/' . $mascotaId)->getValue() ?? []),
        ]);
    }

    public function pdfLinkPaciente(Request $request, string $duenoId, string $mascotaId)
    {
        if (!$this->esPaciente($request, $duenoId, $mascotaId)) {
            return response()->json(['message' => 'Solo podés ver el historial de las mascotas que atendés.'], 403);
        }

        return response()->json([
            'url' => URL::temporarySignedRoute('api.historial.pdf', now()->addMinutes(5), ['uid' => $duenoId, 'mascota' => $mascotaId]),
        ]);
    }

    public function horario(Request $request)
    {
        return response()->json(
            Firebase::database()->getReference('usuarios/' . $request->attributes->get('uid') . '/horario')->getValue() ?? null
        );
    }

    public function guardarHorario(Request $request)
    {
        $data = $request->validate([
            'dias' => 'required|array|min:1',
            'dias.*' => 'in:lunes,martes,miercoles,jueves,viernes,sabado,domingo',
            'hora_inicio' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'hora_fin' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'duracion_min' => 'required|integer|in:15,20,30,45,60',
        ], [
            'dias.required' => 'Marcá al menos un día de atención.',
            'dias.min' => 'Marcá al menos un día de atención.',
            'hora_inicio.required' => 'Completá la hora "Desde".',
            'hora_inicio.regex' => 'La hora "Desde" debe tener el formato HH:MM (por ejemplo 09:00).',
            'hora_fin.required' => 'Completá la hora "Hasta".',
            'hora_fin.regex' => 'La hora "Hasta" debe tener el formato HH:MM (por ejemplo 18:00).',
            'duracion_min.required' => 'Elegí la duración de cada turno.',
            'duracion_min.in' => 'Elegí una duración de turno válida.',
        ]);

        if (strcmp($data['hora_fin'], $data['hora_inicio']) <= 0) {
            return response()->json(['message' => 'La hora "Hasta" tiene que ser posterior a la hora "Desde".'], 422);
        }

        $horario = [
            'dias' => array_values(array_unique($data['dias'])),
            'hora_inicio' => $data['hora_inicio'],
            'hora_fin' => $data['hora_fin'],
            'duracion_min' => (int) $data['duracion_min'],
        ];
        Firebase::database()->getReference('usuarios/' . $request->attributes->get('uid') . '/horario')->set($horario);

        return response()->json(['message' => '¡Horario actualizado!'] + $horario);
    }

    // ------------------------------------------------------------------

    /** @return array|\Illuminate\Http\JsonResponse el turno pendiente del veterinario, o un error. */
    private function turnoPropio(Request $request, string $id)
    {
        $turno = Firebase::database()->getReference('turnos_pendientes/' . $id)->getValue();
        if (!is_array($turno)) {
            return response()->json(['message' => 'Turno no encontrado.'], 404);
        }
        if ((string) ($turno['vet_id'] ?? '') !== $request->attributes->get('uid')) {
            return response()->json(['message' => 'Este turno no te pertenece.'], 403);
        }
        if (($turno['estado'] ?? '') === 'completado') {
            return response()->json(['message' => 'Este turno ya fue completado.'], 409);
        }
        return $turno;
    }

    /** [duenoId => [mascotaId => true]] de las mascotas con turno asignado o atendido por este veterinario. */
    private function pacientesDelVeterinario(Request $request): array
    {
        $miId = $request->attributes->get('uid');
        $pacientes = [];
        foreach (Firebase::database()->getReference('turnos_pendientes')->getValue() ?? [] as $t) {
            if (!is_array($t) || (string) ($t['vet_id'] ?? '') !== $miId) {
                continue;
            }
            if (!empty($t['usuario_id']) && !empty($t['mascota_id'])) {
                $pacientes[$t['usuario_id']][$t['mascota_id']] = true;
            }
        }
        return $pacientes;
    }

    private function esPaciente(Request $request, string $duenoId, string $mascotaId): bool
    {
        return isset($this->pacientesDelVeterinario($request)[$duenoId][$mascotaId]);
    }
}
