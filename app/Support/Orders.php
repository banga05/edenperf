<?php

namespace App\Support;

use App\Mail\OrderMail;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Étapes d'une commande de modèle : enregistrement du paiement et envoi du fichier. */
class Orders
{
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

        $order->loadMissing('download');
        Audit::log('updated', $order, ['status' => ['En attente de paiement', 'Payée ('.($order->methodLabel() ?? '—').')']], $order->reference.' · '.$order->name);
        Notifier::send('order.paid', 'Paiement reçu de '.$order->name, $order->item_name.' · '.$order->amountLabel(), route('admin.orders.index', ['q' => $order->reference]));
        self::sendFile($order);
        self::mail(Setting::get('notification_email'), $order, 'equipe');

        return true;
    }

    /** (Re)envoie à l'acheteur l'e-mail avec le lien du fichier. */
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
