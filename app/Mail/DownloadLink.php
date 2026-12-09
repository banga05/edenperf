<?php

namespace App\Mail;

use App\Models\Download;
use App\Models\QuoteRequest;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Lien de téléchargement du modèle gratuit, envoyé au visiteur. */
class DownloadLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Download $download, public QuoteRequest $lead) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre modèle gratuit — '.$this->download->title,
            replyTo: [new Address(Setting::get('email'), Setting::get('company_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.download-link', with: [
            'site' => Setting::values(),
            'url' => $this->download->signedUrl($this->lead),
            'days' => Download::LINK_DAYS,
        ]);
    }
}
