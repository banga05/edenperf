<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Registration extends Model
{
    public const STATUSES = [
        'nouveau' => 'Nouvelle',
        'contacte' => 'Contacté',
        'confirme' => 'Confirmée',
        'paye' => 'Payée',
        'attente' => "Liste d'attente",
        'annule' => 'Annulée',
    ];

    protected $fillable = [
        'training_id', 'training_session_id', 'name', 'phone', 'email', 'company', 'participants',
        'level', 'message', 'status', 'notes', 'ip', 'user_agent',
    ];

    protected $casts = ['participants' => 'integer'];

    public function training(): BelongsTo
    {
        return $this->belongsTo(Training::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(TrainingSession::class, 'training_session_id');
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function whatsappUrl(): string
    {
        return (new QuoteRequest(['phone' => $this->phone]))->whatsappUrl();
    }
}
