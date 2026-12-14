<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo genérico de PetCare: asunto, título, saludo y una lista de líneas.
 * Se usa para la confirmación de turno, el recordatorio de turno y el aviso de vacuna.
 */
class AvisoPetCare extends Mailable
{
    public function __construct(
        public string $asunto,
        public string $titulo,
        public string $nombre,
        public array $lineas,
        public array $detalle = [],
        public ?string $boton = null,
        public ?string $enlace = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->asunto);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.aviso');
    }
}
