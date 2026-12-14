<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Concerns\ValidaVeterinariaDuplicada;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Panel de administración para la app móvil: resumen, usuarios y veterinarias.
 */
class AdminApiController extends Controller
{
    use ValidaVeterinariaDuplicada;

    public function resumen()
    {
        $db = Firebase::database();
        $usuarios = $db->getReference('usuarios')->getValue() ?? [];
        $veterinarias = $db->getReference('veterinarias')->getValue() ?? [];

        $duenos = $vets = $admins = 0;
        foreach ($usuarios as $u) {
            if (!is_array($u)) {
                continue;
            }
            match ($u['role'] ?? 'user') {
                'vet' => $vets++,
                'admin' => $admins++,
                default => $duenos++,
            };
        }

        return response()->json([
            'duenos' => $duenos,
            'veterinarios' => $vets,
            'admins' => $admins,
            'veterinarias' => is_array($veterinarias) ? count($veterinarias) : 0,
        ]);
    }

    /** Usuarios (sin contraseñas ni fotos), más nuevos primero; filtro opcional por nombre o email. */
    public function usuarios(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $lista = [];
        foreach (Firebase::database()->getReference('usuarios')->getValue() ?? [] as $id => $u) {
            if (!is_array($u)) {
                continue;
            }
            $nombre = $u['name'] ?? '(sin nombre)';
            $email = $u['email'] ?? '';
            if ($q !== '' && stripos($nombre, $q) === false && stripos($email, $q) === false) {
                continue;
            }
            $lista[] = [
                'id' => (string) $id,
                'name' => $nombre,
                'email' => $email,
                'role' => $u['role'] ?? 'user',
                'activo' => ($u['activo'] ?? true) !== false,
                'veterinaria_id' => $u['veterinaria_id'] ?? null,
                'created_at' => $u['created_at'] ?? '',
            ];
        }
        usort($lista, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return response()->json($lista);
    }

    public function cambiarRol(Request $request, string $id)
    {
        $data = $request->validate(['role' => 'required|in:user,vet,admin']);

        if ($id === $request->attributes->get('uid')) {
            return response()->json(['message' => 'No podés cambiar tu propio rol.'], 422);
        }
        $db = Firebase::database();
        $usuario = $db->getReference('usuarios/' . $id)->getValue();
        if (!is_array($usuario)) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $db->getReference('usuarios/' . $id)->update(['role' => $data['role']]);

        return response()->json(['message' => 'Rol de ' . ($usuario['name'] ?? 'usuario') . ' actualizado.']);
    }

    /** Activa o desactiva un usuario junto con todas sus mascotas (igual que la web). */
    public function alternarActivo(Request $request, string $id)
    {
        if ($id === $request->attributes->get('uid')) {
            return response()->json(['message' => 'No podés desactivar tu propia cuenta.'], 422);
        }
        $db = Firebase::database();
        $usuario = $db->getReference('usuarios/' . $id)->getValue();
        if (!is_array($usuario)) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $nuevo = !($usuario['activo'] ?? true);
        $db->getReference('usuarios/' . $id)->update(['activo' => $nuevo]);
        foreach ($db->getReference('mascotas/' . $id)->getValue() ?? [] as $mascotaId => $m) {
            $db->getReference('mascotas/' . $id . '/' . $mascotaId)->update(['activo' => $nuevo]);
        }

        return response()->json(['activo' => $nuevo, 'message' => 'Usuario ' . ($nuevo ? 'activado' : 'desactivado') . ' junto con sus mascotas.']);
    }

    public function asignarVeterinaria(Request $request, string $id)
    {
        $data = $request->validate(['veterinaria_id' => 'nullable|string']);
        $db = Firebase::database();
        $usuario = $db->getReference('usuarios/' . $id)->getValue();
        if (!is_array($usuario)) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }
        if (($usuario['role'] ?? null) !== 'vet') {
            return response()->json(['message' => 'Solo se puede asignar una veterinaria a un usuario con rol veterinario.'], 422);
        }
        if (!empty($data['veterinaria_id']) && !$db->getReference('veterinarias/' . $data['veterinaria_id'])->getValue()) {
            return response()->json(['message' => 'La veterinaria no existe.'], 422);
        }

        $db->getReference('usuarios/' . $id)->update(['veterinaria_id' => $data['veterinaria_id'] ?: null]);

        return response()->json(['message' => 'Veterinaria asignada.']);
    }

    // ---------------------------- veterinarias ----------------------------

    private function reglasVeterinaria(): array
    {
        return [
            'nombre' => 'required|string|max:255',
            'direccion' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:50',
            'horarios' => 'nullable|string|max:255',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
        ];
    }

    public function crearVeterinaria(Request $request)
    {
        $data = $request->validate($this->reglasVeterinaria());
        $db = Firebase::database();

        if ($this->existeDuplicada($db, $data['nombre'], $data['direccion'])) {
            return response()->json(['message' => 'Ya existe una veterinaria con ese nombre y esa dirección.'], 422);
        }

        $ref = $db->getReference('veterinarias')->push([
            'nombre' => trim($data['nombre']),
            'direccion' => trim($data['direccion']),
            'telefono' => $data['telefono'] ?? '',
            'horarios' => $data['horarios'] ?? '',
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
            'created_at' => now()->toDateTimeString(),
        ]);

        return response()->json(['id' => $ref->getKey(), 'message' => '¡Veterinaria agregada!'], 201);
    }

    public function editarVeterinaria(Request $request, string $id)
    {
        $data = $request->validate($this->reglasVeterinaria());
        $db = Firebase::database();

        if (!$db->getReference('veterinarias/' . $id)->getValue()) {
            return response()->json(['message' => 'Veterinaria no encontrada.'], 404);
        }
        if ($this->existeDuplicada($db, $data['nombre'], $data['direccion'], $id)) {
            return response()->json(['message' => 'Ya existe otra veterinaria con ese nombre y esa dirección.'], 422);
        }

        $db->getReference('veterinarias/' . $id)->update([
            'nombre' => trim($data['nombre']),
            'direccion' => trim($data['direccion']),
            'telefono' => $data['telefono'] ?? '',
            'horarios' => $data['horarios'] ?? '',
            'lat' => isset($data['lat']) ? (float) $data['lat'] : null,
            'lng' => isset($data['lng']) ? (float) $data['lng'] : null,
        ]);

        return response()->json(['message' => '¡Veterinaria actualizada!']);
    }

    public function eliminarVeterinaria(string $id)
    {
        $db = Firebase::database();
        if (!$db->getReference('veterinarias/' . $id)->getValue()) {
            return response()->json(['message' => 'Veterinaria no encontrada.'], 404);
        }
        $db->getReference('veterinarias/' . $id)->remove();

        return response()->json(['message' => 'Veterinaria eliminada.']);
    }
}
