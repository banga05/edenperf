<?php

namespace App\Support;

use App\Mail\EstimateMail;
use App\Models\Estimate;
use App\Models\QuoteRequest;
use App\Models\Setting;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/** Devis PDF : envoi au client, réponse en ligne (acceptation / refus) et effets sur la demande. */
class Estimates
{
    /** Marque le devis comme envoyé et met la demande à jour (montant, statut « devis envoyé »). */
    public static function markSent(Estimate $estimate, string $channel): void
    {
        $quote = $estimate->quoteRequest;
        $first = ! $estimate->sent_at;
        $estimate->forceFill(['status' => $estimate->status === 'brouillon' ? 'envoye' : $estimate->status, 'sent_at' => $estimate->sent_at ?? now()])->save();

        $quote->forceFill(['amount' => $estimate->total])->save();
        if (in_array($quote->status, ['nouveau', 'contacte'], true)) {
            $old = $quote->status;
            $quote->update(['status' => 'devis_envoye']);
            $quote->log('status', 'Statut : '.(QuoteRequest::STATUSES[$old] ?? $old).' → '.$quote->statusLabel().'.');
        }
        $quote->log('note', ($first ? 'Devis ' : 'Devis renvoyé ').$estimate->number.' ('.$estimate->totalLabel().') '.$channel.'.');
    }

    /** Envoie le devis par e-mail (PDF en pièce jointe). Renvoie false si l'envoi échoue. */
    public static function email(Estimate $estimate): bool
    {
        $quote = $estimate->quoteRequest;
        if (! $quote->email) {
            return false;
        }
        try {
            Mail::to($quote->email)->send(new EstimateMail($estimate, 'envoi'));
        } catch (Throwable $e) {
            Log::error('Envoi du devis impossible', ['estimate' => $estimate->number, 'error' => $e->getMessage()]);

            return false;
        }
        self::markSent($estimate, 'envoyé par e-mail à '.$quote->email);

        return true;
    }

    public static function accept(Estimate $estimate, string $name): void
    {
        $estimate->forceFill(['status' => 'accepte', 'accepted_at' => now(), 'accepted_name' => $name])->save();

        $quote = $estimate->quoteRequest;
        $old = $quote->status;
        $quote->forceFill(['amount' => $estimate->total])->save();
        if ($old !== 'gagne') {
            $quote->update(['status' => 'gagne']);
            $quote->log('status', 'Statut : '.(QuoteRequest::STATUSES[$old] ?? $old).' → '.$quote->statusLabel().'.');
            $quote->clearReminder('Relance retirée (devis accepté).');
        }
        $quote->log('note', 'Devis '.$estimate->number.' accepté en ligne par '.$name.' ('.$estimate->totalLabel().').');

        Notifier::send('estimate.accepted', 'Devis accepté : '.$quote->name, $estimate->number.' · '.$estimate->totalLabel(), route('admin.quotes.show', $quote));
        self::alertTeam($estimate, 'accepte');
    }

    public static function refuse(Estimate $estimate, ?string $reason): void
    {
        $estimate->forceFill(['status' => 'refuse', 'refused_at' => now(), 'refusal_reason' => $reason])->save();

        $quote = $estimate->quoteRequest;
        $quote->log('note', 'Devis '.$estimate->number.' refusé en ligne par le client'.($reason ? ' : « '.$reason.' »' : '.'));
        Notifier::send('estimate.refused', 'Devis refusé : '.$quote->name, $estimate->number.($reason ? ' · '.Str::limit($reason, 80) : ''), route('admin.quotes.show', $quote));
        self::alertTeam($estimate, 'refuse');
    }

    private static function alertTeam(Estimate $estimate, string $kind): void
    {
        try {
            Mail::to(Setting::get('notification_email'))->send(new EstimateMail($estimate, $kind));
        } catch (Throwable $e) {
            Log::error('Alerte devis impossible', ['estimate' => $estimate->number, 'error' => $e->getMessage()]);
        }
    }
}
