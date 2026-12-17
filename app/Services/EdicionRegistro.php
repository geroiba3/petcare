<?php

namespace App\Services;

/**
 * Edición de un registro del historial clínico por parte de un veterinario.
 * La usan la web y la API de la app, para que las dos dejen la misma constancia.
 */
class EdicionRegistro
{
    public const CAMPOS_VALIDACION = [
        'tipo' => 'required|in:vacuna,enfermedad,tratamiento,desparasitacion,consulta',
        'nombre' => 'required|string|max:255',
        'fecha' => 'required|date|before_or_equal:today',
        'proximo_vencimiento' => 'nullable|date|after_or_equal:fecha',
        'descripcion' => 'nullable|string|max:500',
    ];

    public const MENSAJES = [
        'tipo.required' => 'Elegí el tipo de registro.',
        'nombre.required' => 'Escribí el nombre del registro.',
        'fecha.required' => 'Indicá la fecha.',
        'fecha.before_or_equal' => 'La fecha no puede ser futura.',
        'proximo_vencimiento.after_or_equal' => 'El próximo vencimiento no puede ser anterior a la fecha del registro.',
    ];

    /**
     * Aplica la edición.
     *
     * @return array|null null si el registro no existe; [] si no hubo cambios;
     *                    si no, los valores anteriores de los campos que cambiaron.
     */
    public static function aplicar($db, string $duenoId, string $mascotaId, string $registroId, array $data, string $editorId, string $editorNombre): ?array
    {
        $ref = $db->getReference('historial/' . $duenoId . '/' . $mascotaId . '/' . $registroId);
        $anterior = $ref->getValue();
        if (!is_array($anterior)) {
            return null;
        }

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
            return [];
        }

        $ahora = now()->toDateTimeString();

        // update() toca solo estos campos: el adjunto, quién lo creó y la fecha de carga quedan intactos.
        $ref->update($nuevo + [
            'editado_por' => $editorId,
            'editado_por_nombre' => $editorNombre,
            'editado_at' => $ahora,
        ]);

        // Constancia de cada edición: quién, cuándo y cómo estaba antes.
        $db->getReference('historial_ediciones/' . $duenoId . '/' . $mascotaId . '/' . $registroId)->push([
            'editor_id' => $editorId,
            'editor_nombre' => $editorNombre,
            'fecha' => $ahora,
            'valores_anteriores' => $cambios,
        ]);

        // Si cambió el vencimiento, el recordatorio de vacuna se vuelve a habilitar para la fecha nueva.
        if (array_key_exists('proximo_vencimiento', $cambios)) {
            foreach (Recordatorios::AVISOS_VACUNA as $umbral) {
                $db->getReference('recordatorios_enviados/vacuna_' . $duenoId . '_' . $mascotaId . '_' . $registroId . '_' . $umbral . 'd')->remove();
            }
        }

        return $cambios;
    }
}
