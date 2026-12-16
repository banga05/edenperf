<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Media;
use App\Support\Poles;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Modèle gratuit à télécharger (ex. : tableau de bord Excel).
 * Le fichier est rangé sur le disque privé « local » : il n'est servi que par un lien signé,
 * envoyé après le formulaire (nom + WhatsApp + e-mail).
 */
class Download extends Model
{
    use Auditable;

    /** Disque et dossier des fichiers (non accessibles directement depuis le web). */
    public const DISK = 'local';

    public const FOLDER = 'modeles';

    /** Durée de validité du lien de téléchargement envoyé au visiteur. */
    public const LINK_DAYS = 7;

    protected $fillable = [
        'title', 'price', 'slug', 'pole', 'summary', 'body', 'features', 'image', 'file_path', 'file_name', 'file_size',
        'is_published', 'position', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'features' => 'array',
        'is_published' => 'boolean',
        'file_size' => 'integer',
        'price' => 'integer',
        'downloads_count' => 'integer',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function leads(): HasMany
    {
        return $this->hasMany(QuoteRequest::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** En ligne = publié, avec un fichier, et pôle (s'il y en a un) publié. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)->whereNotNull('file_path')
            ->where(fn ($q) => $q->whereNull('pole')->orWhereIn('pole', Poles::publishedKeys()))
            ->orderBy('position')->orderByDesc('id');
    }

    public function isVisible(): bool
    {
        return $this->is_published && $this->file_path && (! $this->pole || Poles::isPublished($this->pole));
    }

    public function imageUrl(): ?string
    {
        return Media::url($this->image);
    }

    public function bodyHtml(): string
    {
        return Site::frHtml(Str::markdown($this->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }

    /** Modèle payant (prix renseigné et supérieur à 0) ? */
    public function isPaid(): bool
    {
        return (int) $this->price > 0;
    }

    public function priceLabel(): string
    {
        return $this->isPaid() ? QuoteRequest::money((int) $this->price) : 'Gratuit';
    }

    public function hasFile(): bool
    {
        return $this->file_path && Storage::disk(self::DISK)->exists($this->file_path);
    }

    /** Ex. « Excel · 84 Ko ». */
    public function fileLabel(): string
    {
        if (! $this->file_name) {
            return '';
        }
        $type = match (Str::lower(pathinfo($this->file_name, PATHINFO_EXTENSION))) {
            'xlsx', 'xlsm', 'xls' => 'Excel',
            'pdf' => 'PDF',
            'zip' => 'Archive ZIP',
            'docx' => 'Word',
            'pptx' => 'PowerPoint',
            default => Str::upper(pathinfo($this->file_name, PATHINFO_EXTENSION)),
        };
        $size = (int) $this->file_size;
        $human = $size >= 1048576 ? number_format($size / 1048576, 1, ',', ' ').' Mo' : max(1, (int) round($size / 1024)).' Ko';

        return $type.($size ? ' · '.$human : '');
    }

    /** Lien de téléchargement personnel (signé, valable LINK_DAYS jours). */
    public function signedUrl(QuoteRequest $lead): string
    {
        return URL::temporarySignedRoute(
            'downloads.file', now()->addDays(self::LINK_DAYS), ['download' => $this->id, 'lead' => $lead->id]
        );
    }
}
