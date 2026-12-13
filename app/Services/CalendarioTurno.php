<?php

namespace App\Services;

use Carbon\Carbon;

/**
 * Arma el enlace "Agregar a Google Calendar" y el archivo .ics de un turno.
 * No requiere credenciales de Google ni permisos sobre la cuenta del usuario.
 */
class CalendarioTurno
{
    public const ZONA = 'America/Argentina/Buenos_Aires';
    public const DURACION_MIN = 30;

    private static function inicio(array $turno): Carbon
    {
        return Carbon::parse(($turno['fecha'] ?? '') . ' ' . ($turno['hora'] ?? '00:00'), self::ZONA);
    }

    private static function titulo(array $turno): string
    {
        return 'Turno veterinario: ' . ($turno['mascota_nombre'] ?? 'mascota');
    }

    private static function detalle(array $turno): string
    {
        return 'Motivo: ' . ($turno['motivo'] ?? '') . "\nReservado desde PetCare.";
    }

    public static function googleUrl(array $turno): string
    {
        $ini = self::inicio($turno);
        $fin = $ini->copy()->addMinutes(self::DURACION_MIN);

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => self::titulo($turno),
            'dates' => $ini->format('Ymd\THis') . '/' . $fin->format('Ymd\THis'),
            'ctz' => self::ZONA,
            'details' => self::detalle($turno),
            'location' => $turno['veterinaria_nombre'] ?? '',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    private static function esc(string $s): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\;", "\\,", "\\n", "\\n"], $s);
    }

    public static function ics(array $turno, string $id): string
    {
        $ini = self::inicio($turno)->utc();
        $fin = $ini->copy()->addMinutes(self::DURACION_MIN);

        $lineas = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//PetCare//Turnos//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:turno-' . $id . '@petcare',
            'DTSTAMP:' . Carbon::now('UTC')->format('Ymd\THis\Z'),
            'DTSTART:' . $ini->format('Ymd\THis\Z'),
            'DTEND:' . $fin->format('Ymd\THis\Z'),
            'SUMMARY:' . self::esc(self::titulo($turno)),
            'DESCRIPTION:' . self::esc(self::detalle($turno)),
            'LOCATION:' . self::esc($turno['veterinaria_nombre'] ?? ''),
            'BEGIN:VALARM',
            'TRIGGER:-PT1H',
            'ACTION:DISPLAY',
            'DESCRIPTION:Recordatorio de turno',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lineas) . "\r\n";
    }
}
