<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Media;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Training extends Model
{
    use Auditable;

    public const LEVELS = [
        'tous' => 'Tous niveaux',
        'debutant' => 'Débutant',
        'intermediaire' => 'Intermédiaire',
        'avance' => 'Avancé',
    ];

    protected $fillable = [
        'pole', 'slug', 'title', 'summary', 'description', 'objectives', 'audience', 'prerequisites', 'level',
        'duration', 'price', 'price_note', 'icon', 'cover', 'meta_title', 'meta_description',
        'is_published', 'is_featured', 'position',
    ];

    protected $casts = [
        'objectives' => 'array',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'price' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class)->orderBy('starts_on');
    }

    /** Sessions à venir (ou en cours), triées par date. */
    public function upcomingSessions(): HasMany
    {
        return $this->hasMany(TrainingSession::class)
            ->where(fn ($q) => $q->where('starts_on', '>=', today())->orWhere('ends_on', '>=', today()))
            ->orderBy('starts_on');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderByDesc('is_featured')->orderBy('position')->orderBy('title');
    }

    public function levelLabel(): ?string
    {
        return self::LEVELS[$this->level] ?? null;
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover);
    }

    public function descriptionHtml(): string
    {
        return Site::frHtml(Str::markdown($this->description ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    public static function money(?int $amount): ?string
    {
        return $amount === null ? null : number_format($amount, 0, ',', ' ').' FCFA';
    }

    public function priceLabel(): string
    {
        return self::money($this->price) ?? 'Sur devis';
    }
}
