<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Une ligne de l'historique d'une demande de devis ou d'une inscription. */
class Activity extends Model
{
    public const TYPES = [
        'note' => ['Note', 'pencil'],
        'status' => ['Suivi', 'refresh'],
        'reminder' => ['Relance', 'bell'],
        'message' => ['Message', 'chat'],
        'download' => ['Téléchargement', 'download'],
    ];

    protected $fillable = ['type', 'body', 'user_id'];

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function icon(): string
    {
        return self::TYPES[$this->type][1] ?? 'clock';
    }
}
