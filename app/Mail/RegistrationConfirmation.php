<?php

namespace App\Mail;

use App\Models\Registration;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Accusé de réception envoyé au participant (s'il a donné son e-mail). */
class RegistrationConfirmation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre inscription — '.$this->registration->training->title,
            replyTo: [new Address(Setting::get('email'), Setting::get('company_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.registration-confirmation', with: ['site' => Setting::values()]);
    }
}
