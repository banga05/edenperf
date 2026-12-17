<?php

namespace App\Support;

use App\Mail\ReviewRequest;
use App\Models\QuoteRequest;
use App\Models\Registration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Avis clients : lien personnel (signé, 60 jours) envoyé après une formation ou un projet gagné.
 * L'avis reçu devient un témoignage masqué, à valider au back-office.
 */
class Reviews
{
    public const LINK_DAYS = 60;

    /** Segment d'adresse selon le dossier : formation (inscription) ou projet (demande de devis). */
    public static function type(Model $record): string
    {
        return $record instanceof Registration ? 'formation' : 'projet';
    }

    public static function find(string $type, int $id): ?Model
    {
        return match ($type) {
            'formation' => Registration::with('training', 'review')->find($id),
            'projet' => QuoteRequest::with('review')->find($id),
            default => null,
        };
    }

    public static function url(Model $record): string
    {
        return URL::temporarySignedRoute('reviews.create', now()->addDays(self::LINK_DAYS), ['type' => self::type($record), 'id' => $record->getKey()]);
    }

    /** Ce sur quoi porte l'avis : « la formation Excel… » ou « notre accompagnement (Sites web) ». */
    public static function subject(Model $record): string
    {
        return $record instanceof Registration
            ? 'la formation « '.$record->training?->title.' »'
            : 'notre travail ('.$record->poleLabel().')';
    }

    /** Envoie la demande d'avis par e-mail (si possible) et la note dans l'historique. Renvoie true si l'e-mail est parti. */
    public static function request(Model $record, bool $automatic = false): bool
    {
        $sent = false;
        if ($record->email) {
            try {
                Mail::to($record->email)->send(new ReviewRequest($record));
                $sent = true;
            } catch (Throwable $e) {
                Log::error('Demande d\'avis impossible', ['type' => self::type($record), 'id' => $record->getKey(), 'error' => $e->getMessage()]);
            }
        }

        $record->forceFill(['review_requested_at' => now()])->save();
        if ($sent) {
            $record->log('note', ($automatic ? 'Demande d\'avis envoyée automatiquement' : 'Demande d\'avis envoyée').' par e-mail.');
        }

        return $sent;
    }
}
