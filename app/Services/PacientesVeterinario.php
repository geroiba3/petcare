<?php

namespace App\Services;

/**
 * Acceso de los veterinarios a las mascotas de PetCare.
 *
 * Todo veterinario puede consultar el historial de cualquier mascota registrada,
 * sin importar en qué veterinaria o con qué colega se atendió antes: si el dueño
 * se muda o cambia de veterinaria, el nuevo profesional ve su historia clínica.
 */
class PacientesVeterinario
{
    /** La mascota existe y está activa. */
    public static function puedeAcceder($db, string $duenoId, string $mascotaId): bool
    {
        $m = $db->getReference('mascotas/' . $duenoId . '/' . $mascotaId)->getValue();
        return is_array($m) && ($m['activo'] ?? true) !== false;
    }

    /**
     * Busca en TODAS las mascotas de PetCare por nombre de mascota, nombre del dueño o email.
     * Devuelve filas con user_id, mascota_id, mascota_nombre, especie, dueno_nombre y dueno_email.
     */
    public static function buscar($db, string $q): array
    {
        $q = trim($q);
        if ($q === '') {
            return [];
        }

        $todas = $db->getReference('mascotas')->getValue() ?? [];
        $usuarios = $db->getReference('usuarios')->getValue() ?? [];
        $resultado = [];

        foreach ($todas as $duenoId => $suyas) {
            $dueno = $usuarios[$duenoId] ?? null;
            if (!is_array($suyas) || !is_array($dueno) || ($dueno['activo'] ?? true) === false) {
                continue;
            }
            $nombreDueno = $dueno['name'] ?? '';
            $emailDueno = $dueno['email'] ?? '';
            $duenoCoincide = stripos($nombreDueno, $q) !== false || stripos($emailDueno, $q) !== false;

            foreach ($suyas as $mascotaId => $m) {
                if (!is_array($m) || ($m['activo'] ?? true) === false) {
                    continue;
                }
                $nombreMascota = $m['nombre'] ?? '';
                if ($duenoCoincide || stripos($nombreMascota, $q) !== false) {
                    $resultado[] = [
                        'user_id' => (string) $duenoId,
                        'mascota_id' => (string) $mascotaId,
                        'mascota_nombre' => $nombreMascota,
                        'especie' => $m['especie'] ?? '',
                        'dueno_nombre' => $nombreDueno,
                        'dueno_email' => $emailDueno,
                    ];
                }
            }
        }

        usort($resultado, fn($a, $b) => strcasecmp($a['mascota_nombre'], $b['mascota_nombre']));
        return $resultado;
    }
}
