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

        $registros = $db->getReference('historial/' . $uid . '/' . $id)->getValue() ?? [];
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
                'veterinario_nombre' => $r['veterinario_nombre'] ?? null,
                'veterinaria_nombre' => $r['veterinaria_nombre'] ?? null,
                'creado_por' => $r['creado_por'] ?? null,
                'tiene_archivo' => !empty($r['archivo']),
            ];
        }
        usort($lista, fn($a, $b) => strcmp($b['fecha'], $a['fecha']));

        return response()->json(['mascota' => ['nombre' => $mascota['nombre'] ?? ''], 'registros' => $lista]);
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
