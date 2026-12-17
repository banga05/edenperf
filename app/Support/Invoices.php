<?php

namespace App\Support;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\QuoteRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Factures : émission (numéro), envoi, paiements reçus, annulation. */
class Invoices
{
    /** Émet un brouillon : numéro continu, date du jour, échéance par défaut, coordonnées du client figées. */
    public static function issue(Invoice $invoice): void
    {
        if (! $invoice->isDraft()) {
            return;
        }
        DB::transaction(function () use ($invoice): void {
            DB::table('invoices')->where('number', 'like', 'FAC-%')->lockForUpdate()->count();
            if ($invoice->quoteRequest) {
                $invoice->fillClientFrom($invoice->quoteRequest);
            }
            $today = today('Africa/Dakar');
            $invoice->forceFill([
                'number' => Invoice::nextNumber(),
                'status' => 'emise',
                'issued_on' => $today,
                'due_on' => $invoice->due_on ?? Invoice::defaultDueOn($today),
            ])->save();
        });
        $invoice->quoteRequest?->log('note', 'Facture '.$invoice->number.' émise ('.$invoice->totalLabel().').');
    }

    /** Émet si besoin et note l'envoi. */
    public static function markSent(Invoice $invoice, string $channel): void
    {
        self::issue($invoice);
        $first = ! $invoice->sent_at;
        $invoice->forceFill(['sent_at' => $invoice->sent_at ?? now()])->save();
        $invoice->quoteRequest?->log('note', ($first ? 'Facture ' : 'Facture renvoyée ').$invoice->number.' '.$channel.'.');
    }

    /** Envoie la facture par e-mail (PDF joint). Renvoie false si pas d'e-mail ou échec. */
    public static function email(Invoice $invoice, string $kind = 'envoi'): bool
    {
        $to = $invoice->client_email ?: $invoice->quoteRequest?->email;
        if (! $to) {
            return false;
        }
        self::issue($invoice);
        try {
            Mail::to($to)->send(new InvoiceMail($invoice, $kind));
        } catch (Throwable $e) {
            Log::error('Envoi de la facture impossible', ['invoice' => $invoice->number, 'error' => $e->getMessage()]);

            return false;
        }
        self::markSent($invoice, ($kind === 'relance' ? '(rappel de paiement) ' : '').'envoyée par e-mail à '.$to);

        return true;
    }

    public static function addPayment(Invoice $invoice, array $data, ?User $user): InvoicePayment
    {
        $payment = $invoice->payments()->create($data + ['user_id' => $user?->id]);
        self::recalc($invoice);
        $invoice->quoteRequest?->log('note', 'Paiement de '.QuoteRequest::money($payment->amount).' reçu ('.$payment->methodLabel().') sur la facture '.$invoice->number
            .($invoice->status === 'payee' ? ' : facture soldée.' : ' : reste '.QuoteRequest::money($invoice->balance()).'.'));

        return $payment;
    }

    public static function removePayment(InvoicePayment $payment): void
    {
        $invoice = $payment->invoice;
        $payment->delete();
        self::recalc($invoice);
        $invoice->quoteRequest?->log('note', 'Paiement de '.QuoteRequest::money($payment->amount).' retiré de la facture '.$invoice->number.'.');
    }

    /** Recalcule le montant payé et le statut payée / à payer. */
    public static function recalc(Invoice $invoice): void
    {
        $paid = (int) $invoice->payments()->sum('amount');
        $full = $invoice->total > 0 && $paid >= $invoice->total;
        $invoice->forceFill([
            'paid_amount' => $paid,
            'status' => $full ? 'payee' : 'emise',
            'paid_at' => $full ? ($invoice->paid_at ?? now()) : null,
        ])->save();
    }

    public static function cancel(Invoice $invoice, ?string $reason): void
    {
        $invoice->forceFill(['status' => 'annulee', 'cancelled_at' => now(), 'cancel_reason' => $reason])->save();
        $invoice->quoteRequest?->log('note', 'Facture '.$invoice->number.' annulée'.($reason ? ' : « '.$reason.' »' : '.'));
    }
}
