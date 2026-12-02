<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Invitation d'un collaborateur : lien pour choisir son mot de passe. */
class UserInvitation extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $token, public ?User $inviter = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Votre accès au back-office Eden Performances');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.user-invitation', with: [
            'url' => route('admin.password.reset', ['token' => $this->token, 'email' => $this->user->email]),
            'hours' => (int) round(config('auth.passwords.users.expire') / 60),
        ]);
    }
}
