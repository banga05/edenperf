<?php

namespace App\Models\Concerns;

use App\Models\Activity;
use App\Models\Setting;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Suivi commun aux demandes de devis et aux inscriptions :
 * historique (notes, statuts, messages) + date de relance.
 *
 * Le modèle doit définir FINAL_STATUSES (statuts qui clôturent le suivi),
 * followUpSubject() (pôle ou formation) et followUpSession().
 */
trait HasFollowUp
{
    /** L'historique disparaît avec la demande / l'inscription. */
    public static function bootHasFollowUp(): void
    {
        // Fonction sans valeur de retour : une valeur renvoyée arrêterait les autres écouteurs « deleting »
        static::deleting(function ($record): void {
            $record->activities()->delete();
        });
    }

    public function initializeHasFollowUp(): void
    {
        $this->mergeCasts(['remind_at' => 'datetime', 'reminder_sent_at' => 'datetime']);
    }

    /** Adresse d'une action de suivi, ex. followUpRoute('note'). */
    public function followUpRoute(string $action, array $params = []): string
    {
        return route('admin.follow-up.'.$action, ['type' => static::FOLLOW_UP_TYPE, 'id' => $this->id, ...$params]);
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject')->latest()->latest('id');
    }

    /** Ajoute une ligne à l'historique (auteur = utilisateur connecté). */
    public function log(string $type, string $body): Activity
    {
        return $this->activities()->create(['type' => $type, 'body' => $body, 'user_id' => auth()->id()]);
    }

    public function scopeReminderDue(Builder $query): Builder
    {
        return $query->whereNotNull('remind_at')->where('remind_at', '<=', now());
    }

    public function scopeWithReminder(Builder $query): Builder
    {
        return $query->whereNotNull('remind_at')->orderBy('remind_at');
    }

    /** « late » (date passée, hier ou avant), « today », « soon » ou null. */
    public function reminderState(): ?string
    {
        if (! $this->remind_at) {
            return null;
        }
        $at = $this->remind_at->copy()->timezone('Africa/Dakar');
        $today = now('Africa/Dakar');

        return match (true) {
            $at->isSameDay($today) => 'today',
            $at->lt($today) => 'late',
            default => 'soon',
        };
    }

    /** Ex. « aujourd'hui à 09:00 », « demain à 14:30 », « en retard (lun. 1 déc.) ». */
    public function reminderLabel(): ?string
    {
        if (! $this->remind_at) {
            return null;
        }
        $at = $this->remind_at->copy()->timezone('Africa/Dakar');
        $time = $at->format('H:i');
        $today = now('Africa/Dakar');

        return match (true) {
            $this->reminderState() === 'late' => 'en retard ('.$at->translatedFormat('D j M').')',
            $at->isSameDay($today) => "aujourd'hui à {$time}",
            $at->isSameDay($today->copy()->addDay()) => "demain à {$time}",
            default => $at->translatedFormat('D j M').' à '.$time,
        };
    }

    public function setReminder(Carbon $at, ?string $note): void
    {
        $this->forceFill(['remind_at' => $at, 'remind_note' => $note ?: null, 'reminder_sent_at' => null])->save();
        $this->log('reminder', 'Relance prévue le '.$at->copy()->timezone('Africa/Dakar')->translatedFormat('l j F à H:i').($note ? " : {$note}" : '.'));
    }

    public function clearReminder(string $message): void
    {
        if (! $this->remind_at) {
            return;
        }
        $this->forceFill(['remind_at' => null, 'remind_note' => null, 'reminder_sent_at' => null])->save();
        $this->log('reminder', $message);
    }

    /** Variables des messages tout prêts. */
    public function messageVariables(): array
    {
        $site = Setting::values();

        return [
            '{prenom}' => Str::before(trim($this->name), ' '),
            '{nom}' => trim($this->name),
            '{structure}' => $this->company ?: '',
            '{sujet}' => $this->followUpSubject(),
            '{session}' => $this->followUpSession(),
            '{telephone}' => $site['phone'] ?? '',
            '{adresse}' => trim(($site['address'] ?? '').', '.($site['city'] ?? ''), ', '),
            '{site}' => url('/'),
            '{signature}' => trim(($site['company_name'] ?? 'Eden Performances')."\n".($site['phone'] ?? '')),
        ];
    }

    /** Messages tout prêts adaptés à cette fiche, textes déjà complétés. */
    public function messageTemplates(): array
    {
        $vars = $this->messageVariables();

        return collect(Setting::get('message_templates', []))
            ->filter(fn ($t) => in_array($t['for'] ?? 'tous', ['tous', static::MESSAGE_SCOPE], true))
            ->map(fn ($t) => ['label' => $t['label'], 'text' => trim(strtr($t['text'], $vars))])
            ->values()->all();
    }

    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);
        $digits = preg_replace('/^00/', '', $digits);
        if (strlen($digits) === 9 && in_array($digits[0], ['7', '3'], true)) {
            $digits = '221'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }
}
