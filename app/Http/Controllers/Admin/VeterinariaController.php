<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

class VeterinariaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
          $db = Firebase::database();
        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];

        return view('admin.veterinarias.index', ['veterinarias' => $veterinarias]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.veterinarias.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'direccion' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'horarios' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $db = Firebase::database();

        if ($this->existeDuplicada($db, $data['nombre'], $data['direccion'])) {
            return back()->withInput()->withErrors([
                'nombre' => 'Ya existe una veterinaria con ese nombre y esa dirección.',
            ]);
        }

        $db->getReference('veterinarias')->push([
            'nombre' => $data['nombre'],
            'direccion' => $data['direccion'],
            'telefono' => $data['telefono'] ?? '',
            'horarios' => $data['horarios'] ?? '',
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            'created_at' => now()->toDateTimeString(),
        ]);

        return redirect()->route('admin.veterinarias.index')->with('success', '¡Veterinaria agregada!');
    }
    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
       $db = Firebase::database();
        $veterinaria = $db->getReference('veterinarias/' . $id)->getValue();

        if (!$veterinaria) {
            return redirect()->route('admin.veterinarias.index')->with('error', 'Veterinaria no encontrada.');
        }

        return view('admin.veterinarias.edit', ['veterinaria' => $veterinaria, 'id' => $id]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
         $data = $request->validate([
            'nombre' => 'required|string|max:255',
            'direccion' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'horarios' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ]);

        $db = Firebase::database();

        if ($this->existeDuplicada($db, $data['nombre'], $data['direccion'], $id)) {
            return back()->withInput()->withErrors([
                'nombre' => 'Ya existe otra veterinaria con ese nombre y esa dirección.',
            ]);
        }

        $data['lat'] = isset($data['lat']) ? (float) $data['lat'] : null;
        $data['lng'] = isset($data['lng']) ? (float) $data['lng'] : null;

        $db->getReference('veterinarias/' . $id)->update($data);

        return redirect()->route('admin.veterinarias.index')->with('success', '¡Veterinaria actualizada!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $db = Firebase::database();
        $db->getReference('veterinarias/' . $id)->remove();

        return redirect()->route('admin.veterinarias.index')->with('success', 'Veterinaria eliminada.');
    }

    /**
     * Indica si ya hay una veterinaria con el mismo nombre y dirección.
     * Se compara sin distinguir mayúsculas, tildes ni espacios repetidos
     * ("Vet  Patitas" y "vet patitas" cuentan como la misma).
     */
    private function existeDuplicada($db, string $nombre, string $direccion, ?string $excluirId = null): bool
    {
        $nombreNuevo = $this->normalizar($nombre);
        $direccionNueva = $this->normalizar($direccion);

        foreach ($db->getReference('veterinarias')->getValue() ?? [] as $id => $v) {
            if (!is_array($v) || (string) $id === (string) $excluirId) {
                continue;
            }
            if ($this->normalizar($v['nombre'] ?? '') === $nombreNuevo
                && $this->normalizar($v['direccion'] ?? '') === $direccionNueva) {
                return true;
            }
        }

        return false;
    }

    private function normalizar(string $texto): string
    {
        $texto = \Illuminate\Support\Str::ascii($texto);
        $texto = mb_strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/', ' ', $texto);

        return trim($texto);
    }
}
