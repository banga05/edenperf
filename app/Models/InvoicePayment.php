<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Paiement reçu sur une facture (plusieurs possibles : acompte, solde…). */
class InvoicePayment extends Model
{
    protected $fillable = ['amount', 'paid_on', 'method', 'note', 'user_id'];

    protected $casts = ['amount' => 'integer', 'paid_on' => 'date'];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function methodLabel(): string
    {
        return Invoice::METHODS[$this->method] ?? $this->method;
    }
}
