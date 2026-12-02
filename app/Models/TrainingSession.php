<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TrainingSession extends Model
{
    use Auditable;

    public const FORMATS = [
        'presentiel' => 'En présentiel',
        'en_ligne' => 'En ligne',
        'hybride' => 'Présentiel ou en ligne',
    ];

    protected $fillable = ['training_id', 'starts_on', 'ends_on', 'schedule', 'format', 'location', 'seats', 'price', 'is_open', 'notes'];

    protected $casts = [
        'starts_on' => 'date',
        'ends_on' => 'date',
        'is_open' => 'boolean',
        'seats' => 'integer',
        'price' => 'integer',
    ];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Places occupées : inscriptions non annulées et hors liste d'attente. */
    public function takenSeats(): int
    {
        return (int) $this->registrations()->whereNotIn('status', ['annule', 'attente'])->sum('participants');
    }

    public function remainingSeats(): int
    {
        return max(0, $this->seats - $this->takenSeats());
    }

    public function isPast(): bool
    {
        return ($this->ends_on ?? $this->starts_on)->lt(today());
    }

    /** Ouverte aux inscriptions : active, pas encore commencée. */
    public function acceptsRegistrations(): bool
    {
        return $this->is_open && $this->starts_on->gte(today());
    }

    public function formatLabel(): string
    {
        return self::FORMATS[$this->format] ?? $this->format;
    }

    public function priceLabel(): string
    {
        return Training::money($this->price ?? $this->training?->price) ?? 'Sur devis';
    }

    /** Ex. « du 10 au 24 janvier 2027 » ou « le 10 janvier 2027 ». */
    public function datesLabel(): string
    {
        $start = $this->starts_on;
        $end = $this->ends_on;

        if (! $end || $end->isSameDay($start)) {
            return 'le '.$start->translatedFormat('j F Y');
        }
        if ($start->isSameMonth($end)) {
            return 'du '.$start->format('j').' au '.$end->translatedFormat('j F Y');
        }

        return 'du '.$start->translatedFormat('j F').' au '.$end->translatedFormat('j F Y');
    }
}
