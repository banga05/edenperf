<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\HasFollowUp;
use App\Support\Poles;
use Illuminate\Database\Eloquent\Model;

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
        'pole', 'name', 'phone', 'email', 'company', 'details', 'message',
        'status', 'notes', 'source_url', 'ip', 'user_agent',
    ];

    protected $casts = ['details' => 'array'];

    public function poleLabel(): string
    {
        return Poles::find($this->pole)['name'] ?? ($this->pole === 'general' ? 'Demande générale' : ucfirst((string) $this->pole));
    }

    public function followUpSubject(): string
    {
        return $this->poleLabel();
    }

    public function followUpSession(): string
    {
        return '';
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
