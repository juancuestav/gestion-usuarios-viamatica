<?php

namespace App\Mail;

use App\Models\Usuario;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class EnlaceRecuperacion extends Mailable
{
    public function __construct(
        public readonly Usuario $usuario,
        public readonly string $url,
        public readonly int $minutosVigencia,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Restablecimiento de contraseña');
    }

    public function content(): Content
    {
        return new Content(
            html: 'correos.recuperacion',
            text: 'correos.recuperacion-texto',
        );
    }
}
