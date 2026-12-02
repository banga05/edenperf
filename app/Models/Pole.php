<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Media;
use App\Support\Poles;
use Illuminate\Database\Eloquent\Model;

class Pole extends Model
{
    use Auditable;

    public const COLORS = ['blue' => 'Bleu', 'orange' => 'Orange'];

    /** Illustrations vectorielles disponibles (composant x-illustration). */
    public const ILLUSTRATIONS = [
        '' => 'Aucune',
        'web' => 'Site web + téléphone',
        'formations' => 'Formation sur ordinateur',
        'dashboards' => 'Tableau de bord Excel',
        'hero' => 'Tableau de bord + application',
        'school' => 'Logiciel de gestion',
    ];

    /** Types de champs possibles dans le formulaire de devis d'un pôle. */
    public const FIELD_TYPES = [
        'select' => 'Liste déroulante (un choix)',
        'checkboxes' => 'Cases à cocher (plusieurs choix)',
        'text' => 'Texte court',
        'number' => 'Nombre',
    ];

    protected $fillable = [
        'key', 'slug', 'name', 'short', 'icon', 'color', 'image', 'image_alt', 'illustration',
        'excerpt', 'headline', 'tagline', 'offers_title', 'offers', 'process', 'form_title',
        'cta_label', 'form', 'meta_title', 'meta_description', 'is_published', 'position',
    ];

    protected $casts = [
        'offers' => 'array',
        'process' => 'array',
        'form' => 'array',
        'is_published' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(fn () => Poles::flush());
        static::deleted(fn () => Poles::flush());
    }

    /**
     * Choix d'une question, toujours rendus sous la forme [valeur => libellé] dans l'ordre saisi.
     * En base ils sont stockés en liste [{value, label}] car MySQL réordonne les clés des objets JSON.
     */
    public static function optionsMap(array $options): array
    {
        if (! array_is_list($options)) {
            return $options;
        }
        $map = [];
        foreach ($options as $o) {
            if (isset($o['value'])) {
                $map[$o['value']] = $o['label'] ?? $o['value'];
            }
        }

        return $map;
    }

    /** @param  array<string, string>  $map */
    public static function optionsList(array $map): array
    {
        $list = [];
        foreach (self::optionsMap($map) as $value => $label) {
            $list[] = ['value' => (string) $value, 'label' => $label];
        }

        return $list;
    }

    /** Représentation utilisée par les vues (mêmes clés que l'ancienne configuration). */
    public function toViewArray(): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'slug' => $this->slug,
            'url' => route('pole.show', $this->slug),
            'name' => $this->name,
            'short' => $this->short,
            'icon' => $this->icon,
            'color' => $this->color,
            'image' => $this->image,
            'image_url' => Media::url($this->image),
            'image_alt' => $this->image_alt ?: $this->name,
            'illustration' => $this->illustration,
            'excerpt' => $this->excerpt,
            'headline' => $this->headline,
            'tagline' => $this->tagline,
            'offers_title' => $this->offers_title ?: 'Nos services',
            'offers' => $this->offers ?? [],
            'process' => $this->process ?? [],
            'form_title' => $this->form_title ?: 'Demander un devis',
            'cta_label' => $this->cta_label ?: 'Demander un devis gratuit',
            'form' => array_map(fn ($f) => isset($f['options']) ? ['options' => self::optionsMap($f['options'])] + $f : $f, $this->form ?? []),
            'meta_title' => $this->meta_title ?: $this->name,
            'meta_description' => $this->meta_description ?: $this->excerpt,
            'is_published' => $this->is_published,
            'position' => $this->position,
        ];
    }
}
