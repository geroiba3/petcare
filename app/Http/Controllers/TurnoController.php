<?php

namespace App\Http\Controllers;

use App\Services\CalendarioTurno;
use App\Services\Recordatorios;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

class TurnoController extends Controller
{
    public function index()
    {
        $db = Firebase::database();
        $userId = auth()->id();
        $turnos = $db->getReference('turnos/' . $userId)->getValue() ?? [];

        // Datos para mostrar en cada turno: dirección y teléfono de la veterinaria y nombre del veterinario.
        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];
        $nombresVet = [];
        foreach ($turnos as $id => $t) {
            if (!is_array($t)) {
                continue;
            }
            $v = $veterinarias[$t['veterinaria_id'] ?? ''] ?? [];
            $turnos[$id]['veterinaria_direccion'] = $v['direccion'] ?? '';
            $turnos[$id]['veterinaria_telefono'] = $v['telefono'] ?? '';

            $vetId = (string) ($t['vet_id'] ?? '');
            if ($vetId !== '' && !array_key_exists($vetId, $nombresVet)) {
                $nombresVet[$vetId] = $db->getReference('usuarios/' . $vetId . '/name')->getValue();
            }
            $turnos[$id]['veterinario_nombre'] = $nombresVet[$vetId] ?? '';
            $turnos[$id]['veterinario_id'] = $vetId;
        }

        return view('turnos.index', ['turnos' => $turnos]);
    }

    public function create(Request $request)
    {
        $db = Firebase::database();
        $userId = auth()->id();
        $esVet = $this->esVeterinario();
        $veterinarias = $db->getReference('veterinarias')->getValue();

        // Un veterinario agenda turnos para las mascotas de sus pacientes (de cualquier dueño);
        // un dueño solo puede sacar turnos para sus propias mascotas.
        $mascotas = [];
        $mascotasPorDueno = [];
        if ($esVet) {
            $mascotasPorDueno = $this->mascotasDeTodosLosDuenos($db);
        } else {
            $mascotas = $db->getReference('mascotas/' . $userId)->getValue();
        }

        $veterinariaSeleccionada = $request->query('veterinaria_id');
        $vetSeleccionado = $request->query('vet_id');
        $fechaSeleccionada = $request->query('fecha');

        // Para el veterinario, la primera vez se preselecciona su propia veterinaria y su agenda.
        if ($esVet && !$request->has('veterinaria_id') && !$request->has('vet_id')) {
            $propia = $db->getReference('usuarios/' . $userId . '/veterinaria_id')->getValue();
            if ($propia) {
                $veterinariaSeleccionada = (string) $propia;
                $vetSeleccionado = (string) $userId;
            }
        }

        // Antes: User::where('role', 'vet')->where('veterinaria_id', ...)->get()
        $vets = collect();
        if ($veterinariaSeleccionada) {
            $todosUsuarios = $db->getReference('usuarios')->getValue() ?? [];
            foreach ($todosUsuarios as $uid => $u) {
                $mismoRol = ($u['role'] ?? null) === 'vet';
                $mismaVeterinaria = (string) ($u['veterinaria_id'] ?? '') === (string) $veterinariaSeleccionada;
                if ($mismoRol && $mismaVeterinaria) {
                    $u['id'] = $uid;
                    $vets->push((object) $u);
                }
            }
        }

        // Horarios disponibles del vet elegido en la fecha elegida
        $horariosDisponibles = [];
        if ($vetSeleccionado && $fechaSeleccionada) {
            $horario = $db->getReference('usuarios/' . $vetSeleccionado . '/horario')->getValue();
            if ($horario) {
                $horariosDisponibles = $this->calcularHorariosDisponibles($horario, $fechaSeleccionada, $vetSeleccionado);
            }
        }

        return view('turnos.create', [
            'esVet' => $esVet,
            'mascotasPorDueno' => $mascotasPorDueno,
            'mascotas' => $mascotas ?? [],
            'veterinarias' => $veterinarias ?? [],
            'vets' => $vets,
            'veterinariaSeleccionada' => $veterinariaSeleccionada,
            'vetSeleccionado' => $vetSeleccionado,
            'fechaSeleccionada' => $fechaSeleccionada,
            'horariosDisponibles' => $horariosDisponibles,
        ]);
    }

    private function esVeterinario(): bool
    {
        $user = auth()->user();
        return $user && method_exists($user, 'isVet') && $user->isVet();
    }

    /**
     * Mascotas activas de todos los dueños, agrupadas por dueño y ordenadas por nombre.
     * Formato: [duenoId => ['dueno' => nombre, 'mascotas' => [mascotaId => datos]]]
     */
    private function mascotasDeTodosLosDuenos($db): array
    {
        $todas = $db->getReference('mascotas')->getValue() ?? [];
        $usuarios = $db->getReference('usuarios')->getValue() ?? [];
        $grupos = [];

        foreach ($todas as $duenoId => $suyas) {
            $dueno = $usuarios[$duenoId] ?? null;
            if (!is_array($suyas) || !is_array($dueno) || ($dueno['activo'] ?? true) === false) {
                continue;
            }
            $activas = array_filter($suyas, fn($m) => is_array($m) && ($m['activo'] ?? true) !== false);
            if (!$activas) {
                continue;
            }
            uasort($activas, fn($a, $b) => strcasecmp($a['nombre'] ?? '', $b['nombre'] ?? ''));
            $grupos[$duenoId] = ['dueno' => $dueno['name'] ?? '(sin nombre)', 'mascotas' => $activas];
        }

        uasort($grupos, fn($a, $b) => strcasecmp($a['dueno'], $b['dueno']));
        return $grupos;
    }

    private function horaKey(string $hora): string
    {
        return str_replace(':', '-', $hora);
    }

    public function calcularHorariosDisponibles(array $horario, string $fecha, string $vetId): array
    {
        $diasSemana = [
            'monday' => 'lunes',
            'tuesday' => 'martes',
            'wednesday' => 'miercoles',
            'thursday' => 'jueves',
            'friday' => 'viernes',
            'saturday' => 'sabado',
            'sunday' => 'domingo',
        ];
        $diaSemana = $diasSemana[strtolower(Carbon::parse($fecha)->englishDayOfWeek)];

        if (!in_array($diaSemana, $horario['dias'] ?? [])) {
            return [];
        }

        $inicio = Carbon::parse($fecha . ' ' . $horario['hora_inicio']);
        $fin = Carbon::parse($fecha . ' ' . $horario['hora_fin']);
        $duracion = (int) $horario['duracion_min'];
        $slots = [];

        while ($inicio->lt($fin)) {
            $slots[] = $inicio->format('H:i');
            $inicio->addMinutes($duracion);
        }

        $db = Firebase::database();
        $ocupados = $db->getReference('agenda/' . $vetId . '/' . $fecha)->getValue() ?? [];
        $ocupadosKeys = array_keys($ocupados);

        return array_values(array_filter($slots, function ($slot) use ($ocupadosKeys) {
            return !in_array($this->horaKey($slot), $ocupadosKeys);
        }));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'mascota_id' => 'required|string',
            'mascota_nombre' => 'required|string',
            'dueno_id' => 'nullable|string',
            'veterinaria_id' => 'required|string',
            'veterinaria_nombre' => 'required|string',
            'vet_id' => 'required|string',
            'fecha' => 'required|date',
            'hora' => 'required',
            'motivo' => 'required|string|max:255',
        ]);

        $db = Firebase::database();
        $esVet = $this->esVeterinario();

        // Dueño del turno: el propio usuario, salvo que un veterinario agende para un paciente.
        $userId = ($esVet && !empty($data['dueno_id'])) ? $data['dueno_id'] : auth()->id();

        $mascota = $db->getReference('mascotas/' . $userId . '/' . $data['mascota_id'])->getValue();
        if (!$mascota) {
            return back()->withInput()->with('error', 'La mascota seleccionada no existe.');
        }
        $data['mascota_nombre'] = $mascota['nombre'] ?? $data['mascota_nombre'];

        $duenoNombre = (string) auth()->id() === (string) $userId
            ? auth()->user()->name
            : ($db->getReference('usuarios/' . $userId . '/name')->getValue() ?? '');

        $ocupado = $db->getReference('agenda/' . $data['vet_id'] . '/' . $data['fecha'] . '/' . $this->horaKey($data['hora']))->getValue();
        if ($ocupado) {
            return back()->withInput()->with('error', 'Ese horario ya fue reservado por otra persona. Elegí otro.');
        }

        $turno = [
            'mascota_id' => $data['mascota_id'],
            'mascota_nombre' => $data['mascota_nombre'],
            'veterinaria_id' => $data['veterinaria_id'],
            'veterinaria_nombre' => $data['veterinaria_nombre'],
            'vet_id' => $data['vet_id'],
            'fecha' => $data['fecha'],
            'hora' => $data['hora'],
            'motivo' => $data['motivo'],
            'estado' => 'pendiente',
            'usuario_id' => $userId,
            'usuario_nombre' => $duenoNombre,
            'created_at' => now()->toDateTimeString(),
        ];
        if ((string) auth()->id() !== (string) $userId) {
            $turno['agendado_por'] = auth()->id();
        }

        $ref = $db->getReference('turnos/' . $userId)->push($turno);
        $turnoId = $ref->getKey();

        $turno['turno_id_local'] = $turnoId;
        $db->getReference('turnos_pendientes/' . $turnoId)->set($turno);
        $db->getReference('agenda/' . $data['vet_id'] . '/' . $data['fecha'] . '/' . $this->horaKey($data['hora']))->set($turnoId);

        // Correo de confirmación al dueño (si falla, el turno igual queda reservado).
        Recordatorios::turnoAgendado($turno, $turnoId);

        if ((string) auth()->id() !== (string) $userId) {
            return redirect('/veterinario')->with('success', '¡Turno agendado! Lo ves en tu agenda.');
        }

        return redirect('/turnos')->with('success', $esVet ? '¡Turno agendado!' : '¡Turno reservado!');
    }

    public function destroy($id)
    {
        $db = Firebase::database();
        $userId = auth()->id();
        $turno = $db->getReference('turnos/' . $userId . '/' . $id)->getValue();

        if (!$turno) {
            return redirect('/turnos')->with('error', 'Turno no encontrado.');
        }

        if (($turno['estado'] ?? '') === 'completado') {
            return redirect('/turnos')->with('error', 'No se puede cancelar un turno que ya fue completado.');
        }

        if (Carbon::parse($turno['fecha'] . ' ' . $turno['hora'])->isPast()) {
            return redirect('/turnos')->with('error', 'No se puede cancelar un turno cuya fecha ya pasó.');
        }

        if (!empty($turno['vet_id'])) {
            $db->getReference('agenda/' . $turno['vet_id'] . '/' . $turno['fecha'] . '/' . $this->horaKey($turno['hora']))->remove();
        }

        $db->getReference('turnos_pendientes/' . $id)->remove();
        $db->getReference('turnos/' . $userId . '/' . $id)->remove();

        return redirect('/turnos')->with('success', 'Turno cancelado.');
    }

    /**
     * Descarga el turno como archivo .ics (Google Calendar, Apple, Outlook).
     */
    public function calendario($id)
    {
        $db = Firebase::database();
        $turno = $db->getReference('turnos/' . auth()->id() . '/' . $id)->getValue();

        if (!$turno) {
            return redirect('/turnos')->with('error', 'Turno no encontrado.');
        }

        return response(CalendarioTurno::ics($turno, $id), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="turno-petcare.ics"',
        ]);
    }
}
