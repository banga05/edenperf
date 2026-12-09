<?php

namespace App\Mail;

use App\Models\QuoteRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewQuoteRequest extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public QuoteRequest $quote) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->quote->download_id
                ? "Modèle gratuit téléchargé — {$this->quote->download?->title} — {$this->quote->name}"
                : "Nouvelle demande — {$this->quote->poleLabel()} — {$this->quote->name}",
            replyTo: $this->quote->email ? [new Address($this->quote->email, $this->quote->name)] : [],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.new-quote-request');
    }
}
