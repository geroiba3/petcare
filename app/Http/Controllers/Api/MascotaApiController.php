<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HistorialPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Historial médico de las mascotas del usuario, para la app móvil.
 */
class MascotaApiController extends Controller
{
    /** Historial de una mascota (sin el contenido de los archivos adjuntos), del más nuevo al más viejo. */
    public function historial(Request $request, string $id)
    {
        $uid = $request->attributes->get('uid');
        $db = Firebase::database();

        $mascota = $db->getReference('mascotas/' . $uid . '/' . $id)->getValue();
        if (!is_array($mascota)) {
            return response()->json(['message' => 'Mascota no encontrada.'], 404);
        }

        $lista = self::listaRegistros($db->getReference('historial/' . $uid . '/' . $id)->getValue() ?? []);

        return response()->json(['mascota' => ['nombre' => $mascota['nombre'] ?? ''], 'registros' => $lista]);
    }

    /** Registros del historial listos para mostrar (sin adjuntos), del más nuevo al más viejo. */
    public static function listaRegistros(array $registros): array
    {
        $lista = [];
        foreach ($registros as $registroId => $r) {
            if (!is_array($r)) {
                continue;
            }
            $lista[] = [
                'id' => (string) $registroId,
                'tipo' => $r['tipo'] ?? 'consulta',
                'nombre' => $r['nombre'] ?? '',
                'fecha' => $r['fecha'] ?? '',
                'descripcion' => $r['descripcion'] ?? '',
                'proximo_vencimiento' => $r['proximo_vencimiento'] ?? null,
                'veterinario_id' => $r['veterinario_id'] ?? null,
                'veterinario_nombre' => $r['veterinario_nombre'] ?? null,
                'veterinaria_nombre' => $r['veterinaria_nombre'] ?? null,
                'creado_por' => $r['creado_por'] ?? null,
                'editado_por' => $r['editado_por'] ?? null,
                'editado_por_nombre' => $r['editado_por_nombre'] ?? null,
                'editado_at' => $r['editado_at'] ?? null,
                'tiene_archivo' => !empty($r['archivo']),
            ];
        }
        usort($lista, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));

        return $lista;
    }

    /** Agrega un registro al historial (lo carga el dueño, igual que en la web). */
    public function agregarRegistro(Request $request, string $id)
    {
        $uid = $request->attributes->get('uid');
        $db = Firebase::database();

        $mascota = $db->getReference('mascotas/' . $uid . '/' . $id)->getValue();
        if (!is_array($mascota)) {
            return response()->json(['message' => 'Mascota no encontrada.'], 404);
        }

        $data = $request->validate([
            'tipo' => 'required|in:vacuna,enfermedad,tratamiento,desparasitacion,consulta',
            'nombre' => 'required|string|max:255',
            'fecha' => 'required|date_format:Y-m-d|before_or_equal:today',
            'proximo_vencimiento' => 'nullable|date_format:Y-m-d|after_or_equal:fecha',
            'descripcion' => 'nullable|string|max:500',
        ], [
            'tipo.required' => 'Elegí el tipo de registro.',
            'nombre.required' => 'Escribí el nombre del registro.',
            'fecha.required' => 'Indicá la fecha.',
            'fecha.date_format' => 'La fecha debe tener el formato AAAA-MM-DD.',
            'fecha.before_or_equal' => 'La fecha no puede ser futura.',
            'proximo_vencimiento.date_format' => 'El próximo vencimiento debe tener el formato AAAA-MM-DD.',
            'proximo_vencimiento.after_or_equal' => 'El próximo vencimiento no puede ser anterior a la fecha del registro.',
        ]);

        $ref = $db->getReference('historial/' . $uid . '/' . $id)->push([
            'tipo' => $data['tipo'],
            'nombre' => trim($data['nombre']),
            'fecha' => $data['fecha'],
            'proximo_vencimiento' => $data['proximo_vencimiento'] ?? null,
            'descripcion' => $data['descripcion'] ?? '',
            'creado_por' => 'dueno',
            'created_at' => now()->toDateTimeString(),
        ]);

        return response()->json(['id' => $ref->getKey(), 'message' => '¡Registro agregado!'], 201);
    }

    /** Link temporal (5 minutos) para descargar el PDF desde el navegador o el visor del celular. */
    public function pdfLink(Request $request, string $id)
    {
        $uid = $request->attributes->get('uid');
        $mascota = Firebase::database()->getReference('mascotas/' . $uid . '/' . $id)->getValue();
        if (!is_array($mascota)) {
            return response()->json(['message' => 'Mascota no encontrada.'], 404);
        }

        $url = URL::temporarySignedRoute('api.historial.pdf', now()->addMinutes(5), ['uid' => $uid, 'mascota' => $id]);

        return response()->json(['url' => $url]);
    }

    /** Descarga del PDF (ruta firmada, sin sesión). */
    public function pdf(string $uid, string $mascota)
    {
        $db = Firebase::database();
        $datos = $db->getReference('mascotas/' . $uid . '/' . $mascota)->getValue();
        if (!is_array($datos)) {
            abort(404);
        }

        $historial = $db->getReference('historial/' . $uid . '/' . $mascota)->getValue() ?? [];
        uasort($historial, fn($a, $b) => strcmp($b['fecha'] ?? '', $a['fecha'] ?? ''));
        $dueno = $db->getReference('usuarios/' . $uid . '/name')->getValue() ?? '';

        $contenido = HistorialPdf::render($datos, $historial, $dueno);
        $archivo = 'historial-' . \Illuminate\Support\Str::slug($datos['nombre'] ?? 'mascota') . '.pdf';

        return response($contenido, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $archivo . '"',
        ]);
    }
}
