<?php

namespace App\Services;

use Kreait\Laravel\Firebase\Facades\Firebase;

/**
 * Ayuda a mostrar la foto de perfil del veterinario que atendió o editó algo.
 * La foto se sirve por una ruta propia (vet.foto) y no incrustada en la página,
 * así las pantallas no cargan imágenes pesadas repetidas.
 */
class PerfilVeterinario
{
    /**
     * Id del veterinario que cargó un registro del historial.
     * Los registros nuevos guardan `veterinario_id`; en los viejos se lo busca por nombre.
     */
    public static function idDeRegistro(array $registro): ?string
    {
        if (!empty($registro['veterinario_id'])) {
            return (string) $registro['veterinario_id'];
        }

        $nombre = trim((string) ($registro['veterinario_nombre'] ?? ''));
        if (($registro['creado_por'] ?? null) !== 'veterinario' || $nombre === '') {
            return null;
        }

        $db = Firebase::database();
        try {
            $usuarios = $db->getReference('usuarios')->orderByChild('name')->equalTo($nombre)->getValue();
        } catch (\Throwable) {
            // Si la base no tiene índice por nombre, se recorre la lista completa.
            try {
                $usuarios = $db->getReference('usuarios')->getValue();
            } catch (\Throwable) {
                return null;
            }
        }

        foreach ((array) $usuarios as $id => $u) {
            if (is_array($u) && ($u['role'] ?? '') === 'vet' && trim((string) ($u['name'] ?? '')) === $nombre) {
                return (string) $id;
            }
        }
        return null;
    }
}
