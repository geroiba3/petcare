<?php

namespace App\Http\Controllers\Concerns;

/**
 * Evita cargar dos veces la misma veterinaria (mismo nombre y dirección).
 * Se compara sin distinguir mayúsculas, tildes ni espacios repetidos.
 */
trait ValidaVeterinariaDuplicada
{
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
