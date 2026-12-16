<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Poles;
use App\Support\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Project extends Model
{
    use Auditable;

    protected $fillable = [
        'slug', 'title', 'client', 'pole', 'summary', 'body', 'features', 'tags', 'stats', 'gallery', 'url',
        'cover', 'cover_mobile', 'year', 'is_featured', 'is_published', 'position', 'meta_title', 'meta_description',
    ];

    protected $casts = [
        'features' => 'array',
        'tags' => 'array',
        'stats' => 'array',
        'gallery' => 'array',
        'is_featured' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('pole')->orWhereIn('pole', Poles::publishedKeys()))
            ->orderByDesc('is_featured')->orderBy('position')->orderByDesc('year');
    }

    public function bodyHtml(): string
    {
        return Site::frHtml(Str::markdown($this->body ?? '', ['html_input' => 'strip', 'allow_unsafe_links' => false]));
    }
}
