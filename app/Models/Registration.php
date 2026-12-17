<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasFollowUp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    use Auditable;
    use HasFollowUp;

    public const STATUSES = [
        'nouveau' => 'Nouvelle',
        'contacte' => 'Contacté',
        'confirme' => 'Confirmée',
        'paye' => 'Payée',
        'attente' => "Liste d'attente",
        'annule' => 'Annulée',
    ];

    /** Statuts qui clôturent le suivi (la relance éventuelle est retirée). */
    public const FINAL_STATUSES = ['paye', 'annule'];

    /** Segment d'adresse des actions de suivi (/admin/suivi/…). */
    public const FOLLOW_UP_TYPE = 'inscriptions';

    /** Messages tout prêts proposés sur la fiche (« inscription » ou « tous »). */
    public const MESSAGE_SCOPE = 'inscription';

    protected $fillable = [
        'training_id', 'training_session_id', 'name', 'phone', 'email', 'company', 'participants',
        'level', 'message', 'status', 'origin', 'origin_detail', 'landing_url', 'notes', 'ip', 'user_agent',
    ];

    protected $casts = ['participants' => 'integer', 'review_requested_at' => 'datetime', 'certificate_issued_at' => 'datetime', 'certificate_sent_at' => 'datetime'];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    protected static function booted(): void
    {
        // Inscription supprimée : ses liens de paiement non réglés disparaissent aussi
        // (les paiements reçus restent, pour la comptabilité).
        static::deleting(function (Registration $registration) {
            $registration->orders()->where('status', '!=', 'paye')->delete();
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class)->latest('id');
    }

    /** Lien de paiement en cours (commande en attente), s'il y en a un. */
    public function pendingOrder(): ?Order
    {
        return $this->orders()->where('status', 'en_attente')->first();
    }

    /** Tarif total connu (prix de la session ou de la formation × participants), sinon null (« sur devis »). */
    public function totalPrice(): ?int
    {
        $unit = $this->session?->price ?? $this->training?->price;

        return $unit ? $unit * max(1, (int) $this->participants) : null;
    }

    public function followUpSubject(): string
    {
        return (string) $this->training?->title;
    }

    public function followUpSession(): string
    {
        if (! $this->session) {
            return 'date à confirmer';
        }

        return $this->session->datesLabel().($this->session->schedule ? ', '.$this->session->schedule : '');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }
}
