<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Poles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use Auditable;

    protected $fillable = ['name', 'role', 'pole', 'quote', 'logo', 'rating', 'is_published', 'position'];

    protected $casts = ['is_published' => 'boolean'];

    /** Publiés, hors pôles masqués. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(fn ($q) => $q->whereNull('pole')->orWhereIn('pole', Poles::publishedKeys()))
            ->orderBy('position')->orderBy('id');
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))
            ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }
}
