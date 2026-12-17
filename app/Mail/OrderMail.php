<?php

namespace App\Mail;

use App\Models\Order;
use App\Models\Setting;
use App\Support\PayTech;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mails d'une commande de modèle :
 * « recue » (acheteur, paiement à faire), « payee » (acheteur, lien du fichier), « equipe » (alerte interne).
 */
class OrderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Order $order, public string $kind) {}

    public function envelope(): Envelope
    {
        $subject = match ($this->kind) {
            'payee' => $this->order->isTraining()
                ? ($this->order->is_deposit ? 'Acompte reçu' : 'Paiement reçu').' — votre place est confirmée'
                : 'Votre modèle Excel — '.$this->order->item_name,
            'rappel' => $this->order->isTraining()
                ? 'Rappel : votre place n\'est pas encore réservée — '.$this->order->registration?->training?->title
                : 'Rappel : votre commande '.$this->order->reference.' attend son paiement',
            'equipe' => ($this->order->isPaid() ? 'Paiement reçu' : 'Nouvelle commande').' · '.$this->order->item_name.' · '.$this->order->name,
            default => 'Votre commande '.$this->order->reference.' — '.$this->order->item_name,
        };

        return new Envelope(
            subject: $subject,
            replyTo: [$this->kind === 'equipe'
                ? new Address($this->order->email, $this->order->name)
                : new Address(Setting::get('email'), Setting::get('company_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.order', with: [
            'site' => Setting::values(),
            'orderUrl' => $this->order->publicUrl(),
            'fileUrl' => $this->order->fileUrl(),
            'adminUrl' => $this->order->registration_id
                ? route('admin.registrations.show', $this->order->registration_id)
                : route('admin.orders.index', ['q' => $this->order->reference]),
            'online' => PayTech::enabled(),
        ]);
    }
}
