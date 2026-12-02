<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** « Mot de passe oublié » : lien pour en choisir un nouveau. */
class PasswordResetLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user, public string $token) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Nouveau mot de passe — back-office Eden Performances');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.password-reset', with: [
            'url' => route('admin.password.reset', ['token' => $this->token, 'email' => $this->user->email]),
            'hours' => (int) round(config('auth.passwords.users.expire') / 60),
        ]);
    }
}
