<?php

namespace App\Mail;

use App\Models\Estimate;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Devis au client (envoi, PDF joint) ou alerte à l'équipe (accepte / refuse). */
class EstimateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Estimate $estimate, public string $kind = 'envoi') {}

    public function envelope(): Envelope
    {
        $quote = $this->estimate->quoteRequest;

        return new Envelope(
            subject: match ($this->kind) {
                'accepte' => '✅ Devis '.$this->estimate->number.' accepté par '.$quote->name,
                'refuse' => 'Devis '.$this->estimate->number.' refusé par '.$quote->name,
                default => 'Votre devis '.$this->estimate->number.' — '.Setting::get('company_name'),
            },
            replyTo: $this->kind === 'envoi'
                ? [new Address(Setting::get('email'), Setting::get('company_name'))]
                : array_filter([$quote->email ? new Address($quote->email, $quote->name) : null]),
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.estimate', with: [
            'site' => Setting::values(),
            'quote' => $this->estimate->quoteRequest,
            'first' => Str::before(trim($this->estimate->quoteRequest->name), ' '),
        ]);
    }

    public function attachments(): array
    {
        if ($this->kind !== 'envoi') {
            return [];
        }

        return [Attachment::fromData(fn () => $this->estimate->pdf()->output(), $this->estimate->fileName())->withMime('application/pdf')];
    }
}
