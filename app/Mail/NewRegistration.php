<?php

namespace App\Mail;

use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Alerte envoyée à Eden Performances pour chaque nouvelle inscription. */
class NewRegistration extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        $prefix = $this->registration->status === 'attente' ? "Liste d'attente" : 'Nouvelle inscription';

        return new Envelope(
            subject: "{$prefix} — {$this->registration->training->title} — {$this->registration->name}",
            replyTo: $this->registration->email ? [new Address($this->registration->email, $this->registration->name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-registration');
    }
}
