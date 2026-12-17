<?php

namespace App\Support;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\Registration;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Étapes d'une commande de modèle : enregistrement du paiement et envoi du fichier. */
class Orders
{
    /**
     * Lien de paiement d'une inscription : réutilise la commande en attente ou en crée une.
     * Sans montant donné : tarif connu × participants, ou l'acompte réglé dans Paramètres.
     * Renvoie null si le tarif est « sur devis » et qu'aucun montant n'est donné.
     */
    public static function forRegistration(Registration $registration, ?int $amount = null): ?Order
    {
        $registration->loadMissing('training', 'session');
        $total = $registration->totalPrice();

        if ($amount === null) {
            if (! $total) {
                return null;
            }
            $percent = (int) Setting::get('training_deposit_percent');
            $amount = $percent > 0 && $percent < 100 ? (int) max(100, round($total * $percent / 100, -2)) : $total;
        }
        if ($amount <= 0) {
            return null;
        }
        // Acompte tant que ce paiement + ceux déjà reçus n'atteignent pas le tarif total
        $alreadyPaid = (int) $registration->orders()->where('status', 'paye')->sum('amount');
        $isDeposit = $total !== null && $alreadyPaid + $amount < $total;

        $label = $registration->training->title.($registration->session ? ' — '.$registration->session->datesLabel() : '');
        $attributes = [
            'item_name' => Str::limit(($isDeposit ? 'Acompte · ' : ($alreadyPaid ? 'Solde · ' : '')).$label, 185, '…'),
            'amount' => $amount,
            'is_deposit' => $isDeposit,
            'total_amount' => $total,
        ];

        if ($order = $registration->pendingOrder()) {
            $order->update($attributes);

            return $order;
        }

        return Order::create($attributes + [
            'registration_id' => $registration->id,
            'name' => $registration->name,
            'phone' => $registration->phone,
            'email' => $registration->email,
            'company' => $registration->company,
            'status' => 'en_attente',
            'origin' => $registration->origin,
            'origin_detail' => $registration->origin_detail,
            'landing_url' => $registration->landing_url,
        ]);
    }

    /**
     * Marque la commande payée (une seule fois), envoie le lien du fichier à l'acheteur
     * et prévient l'équipe. Renvoie false si elle l'était déjà ou si elle est annulée.
     */
    public static function markPaid(Order $order, ?string $method, array $providerData = [], ?string $note = null): bool
    {
        $updated = DB::transaction(function () use ($order, $method, $providerData, $note) {
            $fresh = Order::query()->lockForUpdate()->find($order->id);
            if (! $fresh || $fresh->status !== 'en_attente') {
                return false;
            }
            $fresh->forceFill([
                'status' => 'paye',
                'paid_at' => now(),
                'payment_method' => $method,
                'provider_data' => $providerData ?: $fresh->provider_data,
                'notes' => trim(($fresh->notes ? $fresh->notes."\n" : '').($note ?? '')) ?: null,
            ])->save();
            $order->setRawAttributes($fresh->getAttributes(), true);

            return true;
        });

        if (! $updated) {
            return false;
        }

        $order->loadMissing('download', 'registration.training');
        Audit::log('updated', $order, ['status' => ['En attente de paiement', 'Payée ('.($order->methodLabel() ?? '—').')']], $order->reference.' · '.$order->name);

        if ($registration = $order->registration) {
            self::settleRegistration($registration, $order);
            Notifier::send('registration.paid', 'Paiement reçu de '.$order->name, $order->item_name.' · '.$order->amountLabel(), route('admin.registrations.show', $registration));
        } else {
            Notifier::send('order.paid', 'Paiement reçu de '.$order->name, $order->item_name.' · '.$order->amountLabel(), route('admin.orders.index', ['q' => $order->reference]));
        }
        self::sendFile($order);
        self::mail(Setting::get('notification_email'), $order, 'equipe');

        return true;
    }

    /** Inscription réglée : acompte → « confirmée », totalité → « payée » ; trace dans l'historique. */
    private static function settleRegistration(Registration $registration, Order $order): void
    {
        $old = $registration->status;
        $new = $order->is_deposit ? 'confirme' : 'paye';
        // On ne rétrograde pas une inscription déjà payée, et on ne ressuscite pas une annulée
        if ($old === 'paye' || $old === 'annule' || ($new === 'confirme' && $old === 'confirme')) {
            $new = $old;
        }

        $registration->log('note', ($order->is_deposit ? 'Acompte reçu' : 'Paiement reçu').' : '.$order->amountLabel()
            .($order->methodLabel() ? ' par '.$order->methodLabel() : '').' (commande '.$order->reference.').');

        if ($new !== $old) {
            $registration->update(['status' => $new]);
            $registration->log('status', 'Statut : '.(Registration::STATUSES[$old] ?? $old).' → '.$registration->statusLabel().'.');
            if (in_array($new, Registration::FINAL_STATUSES, true)) {
                $registration->clearReminder('Relance retirée (inscription payée).');
            }
        }
    }

    /**
     * Rappel d'une commande toujours impayée : e-mail au client (s'il en a un) et alerte « à relancer »
     * pour l'équipe, avec le message WhatsApp prêt. Une seule fois par commande.
     */
    public static function remind(Order $order): void
    {
        $order->loadMissing('registration.training');
        $mailed = self::mail($order->email, $order, 'rappel');
        $order->forceFill(['reminded_at' => now()])->save();

        $how = $mailed ? 'rappel envoyé par e-mail' : 'pas d\'e-mail : relancez par WhatsApp';
        if ($registration = $order->registration) {
            $registration->log('note', 'Paiement toujours en attente ('.$order->amountLabel().') : '.$how.'.');
            Notifier::send('registration.unpaid', 'Paiement en attente : '.$order->name, $order->item_name.' · '.$order->amountLabel().' · '.$how, route('admin.registrations.show', $registration));
        } else {
            Notifier::send('order.unpaid', 'Commande non payée : '.$order->name, $order->item_name.' · '.$order->amountLabel().' · '.$how, route('admin.orders.index', ['q' => $order->reference]));
        }
    }

    /** Annule une commande en attente (à la main ou faute de paiement) ; l'inscription liée garde son statut. */
    public static function cancel(Order $order, ?string $reason = null): bool
    {
        if ($order->status !== 'en_attente') {
            return false;
        }
        $order->forceFill([
            'status' => 'annule',
            'notes' => trim(($order->notes ? $order->notes."\n" : '').($reason ?? '')) ?: null,
        ])->save();
        Audit::log('updated', $order, ['status' => ['En attente de paiement', 'Annulée']], $order->reference.' · '.$order->name);

        if ($order->registration) {
            $order->registration->log('note', 'Lien de paiement '.$order->reference.' annulé'.($reason ? ' : '.lcfirst(rtrim($reason, '.')).'.' : '.'));
        }

        return true;
    }

    /** (Re)envoie à l'acheteur l'e-mail avec le lien du fichier (modèle) ou le reçu (formation). */
    public static function sendFile(Order $order): bool
    {
        return $order->isPaid() && self::mail($order->email, $order, 'payee');
    }

    public static function mail(?string $to, Order $order, string $kind): bool
    {
        if (! $to) {
            return false;
        }
        try {
            Mail::to($to)->send(new OrderMail($order, $kind));

            return true;
        } catch (Throwable $e) {
            Log::error('E-mail de commande impossible', ['order' => $order->reference, 'kind' => $kind, 'error' => $e->getMessage()]);

            return false;
        }
    }
}
