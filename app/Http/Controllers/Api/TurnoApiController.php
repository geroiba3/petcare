<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Controllers\TurnoController;
use App\Services\Recordatorios;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Turnos del dueño para la app móvil. Usa las mismas reglas que la web.
 */
class TurnoApiController extends Controller
{
    private function horaKey(string $hora): string
    {
        return str_replace(':', '-', $hora);
    }

    /** Turnos del usuario, con la dirección y el teléfono de la veterinaria. */
    public function index(Request $request)
    {
        $uid = $request->attributes->get('uid');
        $db = Firebase::database();

        $turnos = $db->getReference('turnos/' . $uid)->getValue() ?? [];
        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];

        $lista = [];
        foreach ($turnos as $id => $t) {
            if (!is_array($t)) {
                continue;
            }
            $v = $veterinarias[$t['veterinaria_id'] ?? ''] ?? [];
            $t['id'] = (string) $id;
            $t['veterinaria_direccion'] = $v['direccion'] ?? '';
            $t['veterinaria_telefono'] = $v['telefono'] ?? '';
            $t['veterinaria_lat'] = isset($v['lat']) && $v['lat'] !== '' ? (float) $v['lat'] : null;
            $t['veterinaria_lng'] = isset($v['lng']) && $v['lng'] !== '' ? (float) $v['lng'] : null;
            $lista[] = $t;
        }

        usort($lista, fn($a, $b) => strcmp(($a['fecha'] ?? '') . ($a['hora'] ?? ''), ($b['fecha'] ?? '') . ($b['hora'] ?? '')));

        return response()->json($lista);
    }

    /** Horarios libres de un profesional en una fecha. */
    public function disponibilidad(Request $request)
    {
        $data = $request->validate([
            'vet_id' => 'required|string',
            'fecha' => 'required|date_format:Y-m-d',
        ]);

        return response()->json($this->horariosLibres($data['vet_id'], $data['fecha']));
    }

    private function horariosLibres(string $vetId, string $fecha): array
    {
        $hoy = Carbon::now('America/Argentina/Buenos_Aires')->startOfDay();
        if (Carbon::parse($fecha, 'America/Argentina/Buenos_Aires')->startOfDay()->lt($hoy)) {
            return [];
        }

        $horario = Firebase::database()->getReference('usuarios/' . $vetId . '/horario')->getValue();
        if (!is_array($horario)) {
            return [];
        }

        $libres = app(TurnoController::class)->calcularHorariosDisponibles($horario, $fecha, $vetId);

        // Si es hoy, se descartan los horarios que ya pasaron.
        $ahora = Carbon::now('America/Argentina/Buenos_Aires');
        return array_values(array_filter($libres, function ($hora) use ($fecha, $ahora) {
            return Carbon::parse($fecha . ' ' . $hora, 'America/Argentina/Buenos_Aires')->gt($ahora);
        }));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'mascota_id' => 'required|string',
            'veterinaria_id' => 'required|string',
            'vet_id' => 'required|string',
            'fecha' => 'required|date_format:Y-m-d',
            'hora' => 'required|date_format:H:i',
            'motivo' => 'required|string|max:255',
        ]);

        $uid = $request->attributes->get('uid');
        $usuario = $request->attributes->get('usuario');
        $db = Firebase::database();

        $mascota = $db->getReference('mascotas/' . $uid . '/' . $data['mascota_id'])->getValue();
        if (!is_array($mascota) || ($mascota['activo'] ?? true) === false) {
            return response()->json(['message' => 'La mascota seleccionada no existe.'], 422);
        }

        $veterinaria = $db->getReference('veterinarias/' . $data['veterinaria_id'])->getValue();
        $profesional = $db->getReference('usuarios/' . $data['vet_id'])->getValue();
        if (!is_array($veterinaria)
            || !is_array($profesional)
            || ($profesional['role'] ?? null) !== 'vet'
            || (string) ($profesional['veterinaria_id'] ?? '') !== (string) $data['veterinaria_id']) {
            return response()->json(['message' => 'El profesional no atiende en esa veterinaria.'], 422);
        }

        if (!in_array($data['hora'], $this->horariosLibres($data['vet_id'], $data['fecha']), true)) {
            return response()->json(['message' => 'Ese horario ya no está disponible. Elegí otro.'], 409);
        }

        $turno = [
            'mascota_id' => $data['mascota_id'],
            'mascota_nombre' => $mascota['nombre'] ?? '',
            'veterinaria_id' => $data['veterinaria_id'],
            'veterinaria_nombre' => $veterinaria['nombre'] ?? '',
            'vet_id' => $data['vet_id'],
            'fecha' => $data['fecha'],
            'hora' => $data['hora'],
            'motivo' => $data['motivo'],
            'estado' => 'pendiente',
            'usuario_id' => $uid,
            'usuario_nombre' => $usuario['name'] ?? '',
            'created_at' => now()->toDateTimeString(),
        ];

        $ref = $db->getReference('turnos/' . $uid)->push($turno);
        $turnoId = $ref->getKey();

        $turno['turno_id_local'] = $turnoId;
        $db->getReference('turnos_pendientes/' . $turnoId)->set($turno);
        $db->getReference('agenda/' . $data['vet_id'] . '/' . $data['fecha'] . '/' . $this->horaKey($data['hora']))->set($turnoId);

        Recordatorios::turnoAgendado($turno, $turnoId);

        return response()->json(['id' => $turnoId, 'message' => '¡Turno reservado!'], 201);
    }

    public function destroy(Request $request, string $id)
    {
        $uid = $request->attributes->get('uid');
        $db = Firebase::database();
        $turno = $db->getReference('turnos/' . $uid . '/' . $id)->getValue();

        if (!is_array($turno)) {
            return response()->json(['message' => 'Turno no encontrado.'], 404);
        }
        if (($turno['estado'] ?? '') === 'completado') {
            return response()->json(['message' => 'No se puede cancelar un turno que ya fue completado.'], 422);
        }
        if (Carbon::parse($turno['fecha'] . ' ' . $turno['hora'], 'America/Argentina/Buenos_Aires')->isPast()) {
            return response()->json(['message' => 'No se puede cancelar un turno cuya fecha ya pasó.'], 422);
        }

        if (!empty($turno['vet_id'])) {
            $db->getReference('agenda/' . $turno['vet_id'] . '/' . $turno['fecha'] . '/' . $this->horaKey($turno['hora']))->remove();
        }
        $db->getReference('turnos_pendientes/' . $id)->remove();
        $db->getReference('turnos/' . $uid . '/' . $id)->remove();

        return response()->json(['message' => 'Turno cancelado.']);
    }
}
