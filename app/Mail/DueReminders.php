<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

/** Rappel par e-mail des relances arrivées à échéance (demandes de devis et inscriptions). */
class DueReminders extends Mailable
{
    use Queueable, SerializesModels;

    /** @param  Collection<int, array{type: string, name: string, subject: string, note: ?string, when: string, url: string, whatsapp: string}>  $items */
    public function __construct(public Collection $items) {}

    public function envelope(): Envelope
    {
        $n = $this->items->count();

        return new Envelope(subject: $n > 1 ? "{$n} relances à faire aujourd'hui" : 'Relance à faire : '.$this->items->first()['name']);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.due-reminders');
    }
}
