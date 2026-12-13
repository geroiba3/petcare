<?php

namespace App\Http\Controllers;

use Kreait\Laravel\Firebase\Facades\Firebase;

class VeterinariaController extends Controller
{
    public function index()
    {
        $db = Firebase::database();

        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];
        $usuarios = $db->getReference('usuarios')->getValue() ?? [];

        $medicosPorVeterinaria = [];
        foreach ($usuarios as $uid => $usuario) {
            if (!is_array($usuario) || ($usuario['role'] ?? null) !== 'vet') {
                continue;
            }
            $vetId = $usuario['veterinaria_id'] ?? null;
            if (!$vetId) {
                continue;
            }
            $medicosPorVeterinaria[$vetId][] = $usuario['name'] ?? '(sin nombre)';
        }

        $veterinarias = collect($veterinarias)->map(function ($veterinaria, $id) use ($medicosPorVeterinaria) {
            $veterinaria['id'] = $id;
            $veterinaria['medicos'] = $medicosPorVeterinaria[$id] ?? [];
            return $veterinaria;
        })->values();

        // Datos livianos para el mapa (las coordenadas son opcionales).
        $mapaVeterinarias = $veterinarias->map(fn($v) => [
            'id' => $v['id'],
            'nombre' => $v['nombre'] ?? 'Sin nombre',
            'direccion' => $v['direccion'] ?? '',
            'telefono' => $v['telefono'] ?? '',
            'horarios' => $v['horarios'] ?? '',
            'lat' => isset($v['lat']) && $v['lat'] !== '' ? (float) $v['lat'] : null,
            'lng' => isset($v['lng']) && $v['lng'] !== '' ? (float) $v['lng'] : null,
        ])->values();

        return view('veterinarias.index', [
            'veterinarias' => $veterinarias,
            'mapaVeterinarias' => $mapaVeterinarias,
        ]);
    }
}