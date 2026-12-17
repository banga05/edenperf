<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Facture au client, PDF joint : envoi ou rappel de paiement. */
class InvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public string $kind = 'envoi') {}

    public function envelope(): Envelope
    {
        $company = Setting::get('company_name');

        return new Envelope(
            subject: match (true) {
                $this->kind === 'relance' => 'Rappel : facture '.$this->invoice->number.' — '.$company,
                $this->invoice->status === 'payee' => 'Votre facture acquittée '.$this->invoice->number.' — '.$company,
                default => 'Votre facture '.$this->invoice->number.' — '.$company,
            },
            replyTo: [new Address(Setting::get('email'), $company)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.invoice', with: [
            'site' => Setting::values(),
            'first' => Str::before(trim($this->invoice->client_name), ' '),
        ]);
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => $this->invoice->pdf()->output(), $this->invoice->fileName())->withMime('application/pdf')];
    }
}
