<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasFollowUp;
use App\Support\Poles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class QuoteRequest extends Model
{
    use Auditable;
    use HasFollowUp;

    public const STATUSES = [
        'nouveau' => 'Nouveau',
        'contacte' => 'Contacté',
        'devis_envoye' => 'Devis envoyé',
        'gagne' => 'Gagné',
        'perdu' => 'Perdu',
    ];

    /** Statuts qui clôturent le suivi (la relance éventuelle est retirée). */
    public const FINAL_STATUSES = ['gagne', 'perdu'];

    /** Segment d'adresse des actions de suivi (/admin/suivi/…). */
    public const FOLLOW_UP_TYPE = 'demandes';

    /** Messages tout prêts proposés sur la fiche (« devis » ou « tous »). */
    public const MESSAGE_SCOPE = 'devis';

    protected $fillable = [
        'pole', 'download_id', 'downloaded_at', 'name', 'phone', 'email', 'company', 'details', 'message',
        'status', 'amount', 'origin', 'origin_detail', 'landing_url', 'notes', 'source_url', 'ip', 'user_agent',
    ];

    protected $casts = ['details' => 'array', 'downloaded_at' => 'datetime', 'amount' => 'integer', 'review_requested_at' => 'datetime'];

    /** Montant formaté : « 450 000 F CFA ». */
    public static function money(?int $amount): string
    {
        return $amount === null ? '—' : number_format($amount, 0, ',', "\u{202F}")."\u{00A0}F\u{00A0}CFA";
    }

    /** Modèle gratuit téléchargé (prospect venu d'un téléchargement). */
    public function download(): BelongsTo
    {
        return $this->belongsTo(Download::class);
    }

    public function isDownloadLead(): bool
    {
        return $this->download_id !== null;
    }

    public function poleLabel(): string
    {
        return Poles::find($this->pole)['name'] ?? ($this->pole === 'general' ? 'Demande générale' : ucfirst((string) $this->pole));
    }

    public function followUpSubject(): string
    {
        return $this->download?->title ?? $this->poleLabel();
    }

    public function followUpSession(): string
    {
        return '';
    }

    public function estimates(): HasMany
    {
        return $this->hasMany(Estimate::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Testimonial::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Détails lisibles : [libellé => valeur] d'après la définition du formulaire du pôle.
     *
     * @return array<string, string>
     */
    public function readableDetails(): array
    {
        $fields = collect(Poles::find($this->pole)['form'] ?? [])->keyBy('name');
        $out = [];

        if ($this->download_id) {
            $out['Modèle gratuit'] = ($this->download?->title ?? 'modèle supprimé')
                .($this->downloaded_at ? ' (téléchargé)' : ' (pas encore téléchargé)');
        }

        foreach ($this->details ?? [] as $name => $value) {
            $field = $fields->get($name);
            $label = $field['label'] ?? $name;
            $options = $field['options'] ?? [];
            $values = collect((array) $value)->map(fn ($v) => $options[$v] ?? $v);
            $out[$label] = $values->implode(', ');
        }

        return $out;
    }
}
