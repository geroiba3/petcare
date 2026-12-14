<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Kreait\Laravel\Firebase\Facades\Firebase;

class VeterinariaApiController extends Controller
{
    /**
     * Veterinarias con sus profesionales (y los días que atiende cada uno).
     */
    public function index()
    {
        $db = Firebase::database();
        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];
        $usuarios = $db->getReference('usuarios')->getValue() ?? [];

        $profesionales = [];
        foreach ($usuarios as $uid => $u) {
            if (!is_array($u) || ($u['role'] ?? null) !== 'vet' || ($u['activo'] ?? true) === false) {
                continue;
            }
            $vetId = $u['veterinaria_id'] ?? null;
            if (!$vetId) {
                continue;
            }
            $profesionales[$vetId][] = [
                'id' => (string) $uid,
                'name' => $u['name'] ?? '(sin nombre)',
                'dias' => $u['horario']['dias'] ?? [],
                'tiene_horario' => !empty($u['horario']),
            ];
        }

        $lista = [];
        foreach ($veterinarias as $id => $v) {
            if (!is_array($v)) {
                continue;
            }
            $lista[] = [
                'id' => (string) $id,
                'nombre' => $v['nombre'] ?? 'Sin nombre',
                'direccion' => $v['direccion'] ?? '',
                'telefono' => $v['telefono'] ?? '',
                'horarios' => $v['horarios'] ?? '',
                'lat' => isset($v['lat']) && $v['lat'] !== '' ? (float) $v['lat'] : null,
                'lng' => isset($v['lng']) && $v['lng'] !== '' ? (float) $v['lng'] : null,
                'profesionales' => $profesionales[$id] ?? [],
            ];
        }

        usort($lista, fn($a, $b) => strcasecmp($a['nombre'], $b['nombre']));

        return response()->json($lista);
    }
}
