<?php

namespace App\Models;

use App\Support\Poles;
use Illuminate\Database\Eloquent\Model;

class QuoteRequest extends Model
{
    public const STATUSES = [
        'nouveau' => 'Nouveau',
        'contacte' => 'Contacté',
        'devis_envoye' => 'Devis envoyé',
        'gagne' => 'Gagné',
        'perdu' => 'Perdu',
    ];

    protected $fillable = [
        'pole', 'name', 'phone', 'email', 'company', 'details', 'message',
        'status', 'notes', 'source_url', 'ip', 'user_agent',
    ];

    protected $casts = ['details' => 'array'];

    public function poleLabel(): string
    {
        return Poles::find($this->pole)['name'] ?? ($this->pole === 'general' ? 'Demande générale' : ucfirst((string) $this->pole));
    }

    /** Lien WhatsApp vers le prospect (ajoute l'indicatif +221 aux numéros sénégalais à 9 chiffres). */
    public function whatsappUrl(): string
    {
        $digits = preg_replace('/\D/', '', $this->phone);
        $digits = preg_replace('/^00/', '', $digits);
        if (strlen($digits) === 9 && in_array($digits[0], ['7', '3'], true)) {
            $digits = '221'.$digits;
        }

        return 'https://wa.me/'.$digits;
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
