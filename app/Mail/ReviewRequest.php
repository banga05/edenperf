<?php

namespace App\Mail;

use App\Models\Setting;
use App\Support\Reviews;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/** Demande d'avis au client (après une formation ou un projet). */
class ReviewRequest extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Model $record) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre avis compte pour nous — '.Setting::get('company_name'),
            replyTo: [new Address(Setting::get('email'), Setting::get('company_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.review-request', with: [
            'site' => Setting::values(),
            'first' => Str::before(trim($this->record->name), ' '),
            'subject' => Reviews::subject($this->record),
            'url' => Reviews::url($this->record),
        ]);
    }
}
