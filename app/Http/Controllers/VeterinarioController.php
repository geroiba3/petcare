<?php

namespace App\Http\Controllers;

use App\Services\HistorialPdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

class VeterinarioController extends Controller
{
    private array $diasSemana = [
        'monday' => 'lunes', 'tuesday' => 'martes', 'wednesday' => 'miercoles',
        'thursday' => 'jueves', 'friday' => 'viernes', 'saturday' => 'sabado', 'sunday' => 'domingo',
    ];

    public function index(Request $request)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }
        $db = Firebase::database();
        $vetId = auth()->id();

        $turnos = $db->getReference('turnos_pendientes')->getValue() ?? [];
        $turnos = array_filter($turnos, fn($t) =>
            ($t['estado'] ?? '') === 'pendiente' && (string) ($t['vet_id'] ?? '') === (string) $vetId
        );
        uasort($turnos, fn($a, $b) => strcmp($a['fecha'], $b['fecha']));

        $horario = $db->getReference('usuarios/' . $vetId . '/horario')->getValue();

        $offset = (int) $request->query('semana', 0);
        $inicioSemana = Carbon::now()->startOfWeek(Carbon::MONDAY)->addWeeks($offset);

        $diasGrid = [];
        for ($i = 0; $i < 7; $i++) {
            $fecha = $inicioSemana->copy()->addDays($i);
            $slug = $this->diasSemana[strtolower($fecha->englishDayOfWeek)];
            if ($horario) {
                if (!in_array($slug, $horario['dias'] ?? [])) continue;
            } elseif ($slug === 'domingo') {
                continue;
            }
            $diasGrid[] = [
                'fecha' => $fecha->toDateString(),
                'label' => ucfirst($fecha->locale('es')->isoFormat('ddd')),
                'dia' => $fecha->format('d'),
            ];
        }

        $slots = [];
        if ($horario && !empty($horario['hora_inicio']) && !empty($horario['hora_fin']) && !empty($horario['duracion_min'])) {
            $cursor = Carbon::parse($horario['hora_inicio']);
            $fin = Carbon::parse($horario['hora_fin']);
            $duracion = (int) $horario['duracion_min'];
            while ($cursor->lt($fin)) {
                $slots[] = $cursor->format('H:i');
                $cursor->addMinutes($duracion);
            }
        }

        $turnosPorFechaHora = [];
        foreach ($turnos as $turnoId => $t) {
            $turnosPorFechaHora[$t['fecha']][$t['hora']] = array_merge($t, ['turno_id' => $turnoId]);
        }

        return view('veterinario.index', [
            'turnos' => $turnos, 'horario' => $horario, 'diasGrid' => $diasGrid,
            'slots' => $slots, 'turnosPorFechaHora' => $turnosPorFechaHora,
            'inicioSemana' => $inicioSemana, 'offset' => $offset,
        ]);
    }

    public function completar($turnoId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }
        $db = Firebase::database();
        $turno = $db->getReference('turnos_pendientes/' . $turnoId)->getValue();
        if (!$turno) {
            return redirect('/veterinario')->with('error', 'Turno no encontrado.');
        }
        if ((string) ($turno['vet_id'] ?? '') !== (string) auth()->id()) {
            abort(403, 'Este turno no te pertenece.');
        }

        $mascotaFoto = $db->getReference('mascotas/' . $turno['usuario_id'] . '/' . $turno['mascota_id'] . '/foto')->getValue();

        return view('veterinario.completar', [
            'turno' => $turno, 'turnoId' => $turnoId, 'mascotaFoto' => $mascotaFoto,
        ]);
    }

    public function guardarConsulta(Request $request, $turnoId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }
        $data = $request->validate([
            'tipo' => 'required|string',
            'diagnostico' => 'required|string|max:500',
            'proximo_vencimiento' => 'nullable|date|after:today',
        ]);
        $db = Firebase::database();
        $turno = $db->getReference('turnos_pendientes/' . $turnoId)->getValue();
        if (!$turno) {
            return redirect('/veterinario')->with('error', 'Turno no encontrado.');
        }
        if ((string) ($turno['vet_id'] ?? '') !== (string) auth()->id()) {
            abort(403, 'Este turno no te pertenece.');
        }
        $userId = $turno['usuario_id'];
        $mascotaId = $turno['mascota_id'];
        $turnoDueno = $db->getReference('turnos/' . $userId . '/' . $turnoId)->getValue();
        if (!$turnoDueno) {
            $db->getReference('turnos_pendientes/' . $turnoId)->remove();
            return redirect('/veterinario')->with('error', 'Este turno fue cancelado por el dueño y ya no está disponible.');
        }
         $db->getReference('historial/' . $userId . '/' . $mascotaId)->push([
            'tipo' => $data['tipo'],
            'nombre' => $turno['motivo'],
            'fecha' => now()->toDateString(),
            'proximo_vencimiento' => $data['proximo_vencimiento'] ?? null,
            'descripcion' => $data['diagnostico'],
            'creado_por' => 'veterinario',
            'veterinario_id' => (string) auth()->id(),
            'veterinario_nombre' => auth()->user()->name,
            'veterinaria_nombre' => $turno['veterinaria_nombre'] ?? null,
            'turno_id' => $turnoId,
            'created_at' => now()->toDateTimeString(),
        ]);
        $db->getReference('turnos_pendientes/' . $turnoId)->update(['estado' => 'completado']);
        $db->getReference('turnos/' . $userId . '/' . $turnoId)->update(['estado' => 'completado']);
        return redirect('/veterinario')->with('success', 'Consulta guardada en el historial.');
    }

    /**
     * Mascotas (usuario_id => [mascota_id,...]) que el veterinario logueado atendió o tiene asignadas
     * en un turno. Es la lista "Mis pacientes" que se muestra al abrir el buscador.
     */
    private function pacientesDelVeterinario($db): array
    {
        $miId = (string) auth()->id();
        $turnos = $db->getReference('turnos_pendientes')->getValue() ?? [];
        $pacientes = [];
        foreach ($turnos as $t) {
            if (!is_array($t) || (string) ($t['vet_id'] ?? '') !== $miId) {
                continue;
            }
            if (!empty($t['usuario_id']) && !empty($t['mascota_id'])) {
                $pacientes[$t['usuario_id']][$t['mascota_id']] = true;
            }
        }
        return $pacientes;
    }

    /** Todo veterinario puede acceder al historial de cualquier mascota activa de PetCare. */
    private function esPacienteDelVeterinario($db, $userId, $mascotaId): bool
    {
        return \App\Services\PacientesVeterinario::puedeAcceder($db, (string) $userId, (string) $mascotaId);
    }

    public function buscar(Request $request)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        $query = trim((string) $request->query('q', ''));
        $resultados = [];
        $db = Firebase::database();

        // Con texto se busca en todas las mascotas de PetCare; sin texto se listan "Mis pacientes".
        if ($query !== '') {
            return view('veterinario.buscar', [
                'query' => $query,
                'resultados' => \App\Services\PacientesVeterinario::buscar($db, $query),
            ]);
        }

        foreach ($this->pacientesDelVeterinario($db) as $userId => $mascotasIds) {
            $usuario = $db->getReference('usuarios/' . $userId)->getValue();
            if (!is_array($usuario)) {
                continue;
            }
            $nombreDueno = $usuario['name'] ?? '';
            $emailDueno = $usuario['email'] ?? '';
            $duenoCoincide = $query === '' || stripos($nombreDueno, $query) !== false || stripos($emailDueno, $query) !== false;

            foreach (array_keys($mascotasIds) as $mascotaId) {
                $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();
                if (!is_array($mascota)) {
                    continue;
                }
                $nombreMascota = $mascota['nombre'] ?? '';
                if ($duenoCoincide || stripos($nombreMascota, $query) !== false) {
                    $resultados[] = [
                        'user_id' => $userId,
                        'mascota_id' => $mascotaId,
                        'mascota_nombre' => $nombreMascota,
                        'especie' => $mascota['especie'] ?? '',
                        'dueno_nombre' => $nombreDueno,
                        'dueno_email' => $emailDueno,
                    ];
                }
            }
        }

        return view('veterinario.buscar', [
            'query' => $query,
            'resultados' => $resultados,
        ]);
    }

    public function historialMascota($userId, $mascotaId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        if (!$this->esPacienteDelVeterinario(Firebase::database(), $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $db = Firebase::database();
        $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();

        if (!$mascota) {
            return redirect()->route('veterinario.buscar')->with('error', 'Mascota no encontrada.');
        }

        $historial = $db->getReference('historial/' . $userId . '/' . $mascotaId)->getValue() ?? [];
        if ($historial) {
            uasort($historial, fn($a, $b) => strcmp($b['fecha'] ?? '', $a['fecha'] ?? ''));
        }

        return view('veterinario.historial', [
            'mascota' => $mascota,
            'mascotaId' => $mascotaId,
            'userId' => $userId,
            'historial' => $historial,
        ]);
    }
    /**
     * Exporta a PDF el historial de una mascota (solo veterinarios).
     */
    /** Formulario para que el veterinario agregue un registro al historial de uno de sus pacientes. */
    public function crearRegistro($userId, $mascotaId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        $db = Firebase::database();
        if (!$this->esPacienteDelVeterinario($db, $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();
        if (!$mascota) {
            return redirect()->route('veterinario.buscar')->with('error', 'Mascota no encontrada.');
        }

        return view('veterinario.registro', [
            'mascota' => $mascota,
            'mascotaId' => $mascotaId,
            'userId' => $userId,
        ]);
    }

    public function guardarRegistro(Request $request, $userId, $mascotaId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        $db = Firebase::database();
        if (!$this->esPacienteDelVeterinario($db, $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $data = $request->validate([
            'tipo' => 'required|in:vacuna,enfermedad,tratamiento,desparasitacion,consulta',
            'nombre' => 'required|string|max:255',
            'fecha' => 'required|date|before_or_equal:today',
            'proximo_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'tipo.required' => 'Elegí el tipo de registro.',
            'nombre.required' => 'Escribí el nombre del registro.',
            'fecha.required' => 'Indicá la fecha.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'proximo_vencimiento.after_or_equal' => 'El próximo vencimiento no puede ser anterior a la fecha del registro.',
        ]);

        $veterinariaNombre = null;
        $miVeterinariaId = $db->getReference('usuarios/' . auth()->id() . '/veterinaria_id')->getValue();
        if ($miVeterinariaId) {
            $veterinariaNombre = $db->getReference('veterinarias/' . $miVeterinariaId . '/nombre')->getValue();
        }

        $db->getReference('historial/' . $userId . '/' . $mascotaId)->push([
            'tipo' => $data['tipo'],
            'nombre' => trim($data['nombre']),
            'fecha' => $data['fecha'],
            'proximo_vencimiento' => $data['proximo_vencimiento'] ?? null,
            'descripcion' => $data['descripcion'] ?? '',
            'creado_por' => 'veterinario',
            'veterinario_id' => (string) auth()->id(),
            'veterinario_nombre' => auth()->user()->name,
            'veterinaria_nombre' => $veterinariaNombre,
            'created_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('veterinario.historial', ['userId' => $userId, 'mascotaId' => $mascotaId])
            ->with('success', '¡Registro agregado al historial!');
    }

    public function historialPdf($userId, $mascotaId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        if (!$this->esPacienteDelVeterinario(Firebase::database(), $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $db = Firebase::database();
        $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();
        if (!$mascota) {
            return redirect()->route('veterinario.buscar')->with('error', 'Mascota no encontrada.');
        }

        $historial = $db->getReference('historial/' . $userId . '/' . $mascotaId)->getValue() ?? [];
        uasort($historial, fn($a, $b) => strcmp($b['fecha'] ?? '', $a['fecha'] ?? ''));

        $dueno = $db->getReference('usuarios/' . $userId . '/name')->getValue();
        $contenido = HistorialPdf::render($mascota, $historial, is_string($dueno) ? $dueno : null);
        $archivo = 'historial-' . \Illuminate\Support\Str::slug($mascota['nombre'] ?? 'mascota') . '.pdf';

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
        ]);
    }

        public function detalleRegistro($userId, $mascotaId, $registroId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        if (!$this->esPacienteDelVeterinario(Firebase::database(), $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $db = Firebase::database();
        $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();
        $registro = $db->getReference('historial/' . $userId . '/' . $mascotaId . '/' . $registroId)->getValue();

        if (!$mascota || !$registro) {
            return redirect()->route('veterinario.buscar')->with('error', 'Registro no encontrado.');
        }

        return view('historial.show', [
            'mascota' => $mascota,
            'registro' => $registro,
            'volverUrl' => route('veterinario.historial', ['userId' => $userId, 'mascotaId' => $mascotaId]),
            'editarUrl' => route('veterinario.registro.editar', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $registroId]),
            'veterinarioId' => \App\Services\PerfilVeterinario::idDeRegistro($registro),
        ]);
    }

    /** Formulario para que el veterinario corrija un registro del historial de uno de sus pacientes. */
    public function editarRegistro($userId, $mascotaId, $registroId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        $db = Firebase::database();
        if (!$this->esPacienteDelVeterinario($db, $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $mascota = $db->getReference('mascotas/' . $userId . '/' . $mascotaId)->getValue();
        $registro = $db->getReference('historial/' . $userId . '/' . $mascotaId . '/' . $registroId)->getValue();
        if (!$mascota || !is_array($registro)) {
            return redirect()->route('veterinario.buscar')->with('error', 'Registro no encontrado.');
        }

        return view('veterinario.registro', [
            'mascota' => $mascota,
            'mascotaId' => $mascotaId,
            'userId' => $userId,
            'registro' => $registro,
            'registroId' => $registroId,
        ]);
    }

    /** Guarda la edición y deja constancia de quién la hizo, cuándo y qué valores tenía antes. */
    public function actualizarRegistro(Request $request, $userId, $mascotaId, $registroId)
    {
        if (!auth()->user()->isVet()) {
            return redirect('/dashboard')->with('error', 'No tenés permisos para acceder a esta sección.');
        }

        $db = Firebase::database();
        if (!$this->esPacienteDelVeterinario($db, $userId, $mascotaId)) {
            return redirect()->route('veterinario.buscar')->with('error', 'No se encontró la mascota.');
        }

        $ref = $db->getReference('historial/' . $userId . '/' . $mascotaId . '/' . $registroId);
        $anterior = $ref->getValue();
        if (!is_array($anterior)) {
            return redirect()->route('veterinario.buscar')->with('error', 'Registro no encontrado.');
        }

        $data = $request->validate([
            'tipo' => 'required|in:vacuna,enfermedad,tratamiento,desparasitacion,consulta',
            'nombre' => 'required|string|max:255',
            'fecha' => 'required|date|before_or_equal:today',
            'proximo_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'tipo.required' => 'Elegí el tipo de registro.',
            'nombre.required' => 'Escribí el nombre del registro.',
            'fecha.required' => 'Indicá la fecha.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'proximo_vencimiento.after_or_equal' => 'El próximo vencimiento no puede ser anterior a la fecha del registro.',
        ]);

        $nuevo = [
            'tipo' => $data['tipo'],
            'nombre' => trim($data['nombre']),
            'fecha' => $data['fecha'],
            'proximo_vencimiento' => $data['proximo_vencimiento'] ?? null,
            'descripcion' => $data['descripcion'] ?? '',
        ];

        // Qué cambió realmente (se guarda el valor anterior para poder auditarlo).
        $cambios = [];
        foreach ($nuevo as $campo => $valor) {
            $antes = $anterior[$campo] ?? null;
            if ((string) ($antes ?? '') !== (string) ($valor ?? '')) {
                $cambios[$campo] = $antes;
            }
        }

        if (!$cambios) {
            return redirect()->route('veterinario.historial.detalle', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $registroId])
                ->with('success', 'No hiciste ningún cambio en el registro.');
        }

        $ahora = now()->toDateTimeString();
        $editor = auth()->user()->name;

        // update() toca solo estos campos: el adjunto, quién lo creó y la fecha de carga quedan intactos.
        $ref->update($nuevo + [
            'editado_por' => (string) auth()->id(),
            'editado_por_nombre' => $editor,
            'editado_at' => $ahora,
        ]);

        // Constancia de cada edición: quién, cuándo y cómo estaba antes.
        $db->getReference('historial_ediciones/' . $userId . '/' . $mascotaId . '/' . $registroId)->push([
            'editor_id' => (string) auth()->id(),
            'editor_nombre' => $editor,
            'fecha' => $ahora,
            'valores_anteriores' => $cambios,
        ]);

        // Si cambió el vencimiento, el recordatorio de vacuna se vuelve a habilitar para la fecha nueva.
        if (array_key_exists('proximo_vencimiento', $cambios)) {
            foreach (\App\Services\Recordatorios::AVISOS_VACUNA as $umbral) {
                $db->getReference('recordatorios_enviados/vacuna_' . $userId . '_' . $mascotaId . '_' . $registroId . '_' . $umbral . 'd')->remove();
            }
        }

        return redirect()->route('veterinario.historial.detalle', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $registroId])
            ->with('success', '¡Registro actualizado! Quedó anotado que lo editaste vos.');
    }
}