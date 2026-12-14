<?php

namespace App\Mail;

use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\MessageConverter;

/**
 * Envía los correos por la API HTTPS de Brevo (https://www.brevo.com).
 *
 * Se usa API y no SMTP porque Render (plan gratuito) bloquea los puertos SMTP.
 * No necesita ningún paquete extra: usa el cliente HTTP de Laravel.
 */
class BrevoTransport extends AbstractTransport
{
    public function __construct(private string $apiKey)
    {
        parent::__construct();
    }

    protected function doSend(SentMessage $message): void
    {
        /** @var Email $email */
        $email = MessageConverter::toEmail($message->getOriginalMessage());

        $formato = fn(Address $a) => array_filter(['email' => $a->getAddress(), 'name' => $a->getName()]);
        $remitente = $email->getFrom()[0] ?? null;

        $payload = [
            'sender' => $formato($remitente),
            'to' => array_map($formato, $email->getTo()),
            'subject' => $email->getSubject(),
            'htmlContent' => $email->getHtmlBody() ?? nl2br(e((string) $email->getTextBody())),
        ];
        if ($email->getTextBody()) {
            $payload['textContent'] = $email->getTextBody();
        }

        $respuesta = Http::withHeaders(['api-key' => $this->apiKey, 'accept' => 'application/json'])
            ->timeout(15)
            ->post('https://api.brevo.com/v3/smtp/email', $payload);

        if (!$respuesta->successful()) {
            throw new TransportException('Brevo rechazó el correo: ' . $respuesta->status() . ' ' . $respuesta->body());
        }
    }

    public function __toString(): string
    {
        return 'brevo';
    }
}
