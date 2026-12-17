<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Poles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Testimonial extends Model
{
    use Auditable;

    protected $fillable = [
        'name', 'role', 'pole', 'quote', 'logo', 'rating', 'is_published', 'position',
        'source', 'training_id', 'registration_id', 'quote_request_id', 'email',
    ];

    protected $casts = ['is_published' => 'boolean', 'rating' => 'integer'];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    /** Avis laissé par le client lui-même (lien personnel), et non saisi par l'équipe. */
    public function fromClient(): bool
    {
        return $this->source === 'client';
    }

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
