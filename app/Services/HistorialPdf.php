<?php

namespace App\Services;

use Carbon\Carbon;

class HistorialPdf
{
    private const TIPOS = [
        'vacuna' => 'Vacuna',
        'enfermedad' => 'Enfermedad',
        'tratamiento' => 'Tratamiento',
        'desparasitacion' => 'Desparasitación',
        'consulta' => 'Consulta',
    ];

    private const NARANJA = [0.976, 0.451, 0.086];
    private const GRIS = [0.42, 0.45, 0.50];
    private const OSCURO = [0.12, 0.14, 0.17];

    /** @return string contenido binario del PDF */
    public static function render(array $mascota, array $historial, ?string $duenoNombre = null): string
    {
        $pdf = new SimplePdf();
        $margen = 50.0;
        $ancho = SimplePdf::W - 2 * $margen;
        $pie = SimplePdf::H - 50;
        $generado = Carbon::now('America/Argentina/Buenos_Aires')->format('d/m/Y H:i');

        $y = 0.0;
        $cabecera = function () use ($pdf, &$y, $margen) {
            $pdf->rect(0, 0, SimplePdf::W, 70, self::NARANJA);
            $pdf->text($margen, 44, 'PetCare', 24, true, [1, 1, 1]);
            $pdf->text(SimplePdf::W - $margen - 150, 44, 'Historial médico', 14, false, [1, 1, 1]);
            $y = 100.0;
        };
        $nuevaPagina = function () use ($pdf, $cabecera, $margen) {
            $pdf->addPage();
            $cabecera();
        };
        $cabecera();

        // Datos de la mascota
        $pdf->text($margen, $y, (string) ($mascota['nombre'] ?? 'Mascota'), 20, true, self::OSCURO);
        $y += 22;
        $datos = [];
        if (!empty($mascota['especie'])) { $datos[] = ucfirst($mascota['especie']); }
        if (!empty($mascota['raza'])) { $datos[] = 'Raza: ' . $mascota['raza']; }
        if (!empty($mascota['sexo'])) { $datos[] = ucfirst($mascota['sexo']); }
        if (!empty($mascota['fecha_nacimiento'])) {
            try { $datos[] = 'Nacimiento: ' . Carbon::parse($mascota['fecha_nacimiento'])->format('d/m/Y'); } catch (\Throwable $e) {}
        }
        if ($datos) {
            $pdf->text($margen, $y, implode('  |  ', $datos), 11, false, self::GRIS);
            $y += 16;
        }
        if ($duenoNombre) {
            $pdf->text($margen, $y, 'Dueño: ' . $duenoNombre, 11, false, self::GRIS);
            $y += 16;
        }
        $y += 6;
        $pdf->line($margen, $y, SimplePdf::W - $margen, $y);
        $y += 22;

        if (!$historial) {
            $pdf->text($margen, $y, 'Esta mascota todavía no tiene registros en su historial médico.', 12, false, self::GRIS);
        }

        foreach ($historial as $r) {
            $tipo = self::TIPOS[$r['tipo'] ?? ''] ?? 'Registro';
            $fecha = '';
            if (!empty($r['fecha'])) {
                try { $fecha = Carbon::parse($r['fecha'])->format('d/m/Y'); } catch (\Throwable $e) { $fecha = (string) $r['fecha']; }
            }
            $nombre = $pdf->wrap((string) ($r['nombre'] ?? ''), 12, $ancho, true);
            $desc = !empty($r['descripcion']) ? $pdf->wrap((string) $r['descripcion'], 10.5, $ancho) : [];
            $prox = '';
            if (!empty($r['proximo_vencimiento'])) {
                try { $prox = 'Próximo vencimiento: ' . Carbon::parse($r['proximo_vencimiento'])->format('d/m/Y'); } catch (\Throwable $e) {}
            }
            $alto = 16 + count($nombre) * 15 + ($prox ? 15 : 0) + count($desc) * 13.5 + 18;

            if ($y + $alto > $pie) {
                $nuevaPagina();
            }

            $pdf->text($margen, $y, mb_strtoupper($tipo) . '  ·  ' . $fecha, 9.5, true, self::NARANJA);
            $y += 16;
            foreach ($nombre as $l) {
                $pdf->text($margen, $y, $l, 12, true, self::OSCURO);
                $y += 15;
            }
            if ($prox) {
                $pdf->text($margen, $y, $prox, 10.5, false, self::GRIS);
                $y += 15;
            }
            foreach ($desc as $l) {
                $pdf->text($margen, $y, $l, 10.5, false, [0.25, 0.27, 0.3]);
                $y += 13.5;
            }
            $y += 6;
            $pdf->line($margen, $y, SimplePdf::W - $margen, $y);
            $y += 18;
        }

        return $pdf->output('Generado por PetCare el ' . $generado . ' - Documento informativo.');
    }
}
