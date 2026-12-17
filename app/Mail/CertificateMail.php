<?php

namespace App\Mail;

use App\Models\Registration;
use App\Models\Setting;
use App\Support\Certificates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Attestation de formation (PDF joint). */
class CertificateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre attestation de formation — '.$this->registration->training->title,
            replyTo: [new Address(Setting::get('email'), Setting::get('company_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.certificate', with: [
            'site' => Setting::values(),
            'r' => $this->registration,
            'first' => Str::before(trim($this->registration->name), ' '),
            'verifyUrl' => Certificates::verifyUrl($this->registration),
        ]);
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => Certificates::pdf($this->registration)->output(), Certificates::fileName($this->registration))->withMime('application/pdf')];
    }
}
