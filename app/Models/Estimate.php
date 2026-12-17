<?php

namespace App\Models;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/** Devis chiffré envoyé au client (PDF + page d'acceptation en ligne). */
class Estimate extends Model
{
    public const STATUSES = [
        'brouillon' => 'Brouillon',
        'envoye' => 'Envoyé',
        'accepte' => 'Accepté',
        'refuse' => 'Refusé',
    ];

    /** Lien client valable longtemps : il reste consultable après la date de validité (en lecture). */
    public const LINK_DAYS = 180;

    protected $attributes = ['status' => 'brouillon'];

    protected $fillable = ['quote_request_id', 'number', 'title', 'lines', 'total', 'intro', 'terms', 'valid_until', 'status', 'user_id'];

    protected $casts = [
        'lines' => 'array',
        'total' => 'integer',
        'valid_until' => 'date',
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'accepted_at' => 'datetime',
        'refused_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Estimate $estimate): void {
            $estimate->number ??= self::nextNumber();
        });
        static::saving(function (Estimate $estimate): void {
            $estimate->lines = self::cleanLines($estimate->lines ?? []);
            $estimate->total = (int) collect($estimate->lines)->sum(fn ($l) => $l['qty'] * $l['price']);
        });
    }

    /** DEV-2026-0001, numérotation continue par année. */
    public static function nextNumber(): string
    {
        $prefix = 'DEV-'.now('Africa/Dakar')->format('Y').'-';
        $last = DB::table('estimates')->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    /** Lignes nettoyées : libellé obligatoire, quantité > 0, prix entier ≥ 0. */
    public static function cleanLines(array $lines): array
    {
        return collect($lines)
            ->map(fn ($l) => [
                'label' => trim((string) ($l['label'] ?? '')),
                'detail' => trim((string) ($l['detail'] ?? '')),
                'qty' => max(0, round((float) str_replace(',', '.', (string) ($l['qty'] ?? 1)), 2)),
                'price' => (int) preg_replace('/\D/', '', (string) ($l['price'] ?? 0)),
            ])
            ->filter(fn ($l) => $l['label'] !== '' && $l['qty'] > 0)
            ->values()->all();
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    /** Montant déjà facturé sur ce devis (factures non annulées). */
    public function invoicedAmount(): int
    {
        return (int) $this->invoices()->where('status', '!=', 'annulee')->sum('total');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public function isExpired(): bool
    {
        return $this->status === 'envoye' && $this->valid_until && $this->valid_until->endOfDay()->isPast();
    }

    /** Le client peut encore répondre (envoyé, non expiré). */
    public function isOpen(): bool
    {
        return $this->status === 'envoye' && ! $this->isExpired();
    }

    public function statusLabel(): string
    {
        return $this->isExpired() ? 'Expiré' : (self::STATUSES[$this->status] ?? $this->status);
    }

    public function statusClasses(): string
    {
        return match (true) {
            $this->isExpired() => 'bg-slate-100 text-slate-600',
            $this->status === 'accepte' => 'bg-green-50 text-green-700',
            $this->status === 'refuse' => 'bg-red-50 text-red-700',
            $this->status === 'envoye' => 'bg-brand-50 text-brand-700',
            default => 'bg-amber-50 text-amber-800',
        };
    }

    public function totalLabel(): string
    {
        return QuoteRequest::money($this->total);
    }

    public static function qtyLabel(float $qty): string
    {
        return rtrim(rtrim(number_format($qty, 2, ',', ' '), '0'), ',');
    }

    public function publicUrl(): string
    {
        return URL::temporarySignedRoute('estimates.show', now()->addDays(self::LINK_DAYS), ['estimate' => $this->number]);
    }

    public function pdfUrl(): string
    {
        return URL::temporarySignedRoute('estimates.pdf', now()->addDays(self::LINK_DAYS), ['estimate' => $this->number]);
    }

    public function fileName(): string
    {
        return 'Devis-'.$this->number.'-Eden-Performances.pdf';
    }

    public function pdf(): \Barryvdh\DomPDF\PDF
    {
        $logo = public_path('images/logo/eden-performances-800.png');

        return Pdf::loadView('pdf.estimate', [
            'estimate' => $this,
            'quote' => $this->quoteRequest,
            'site' => Setting::values(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
        ])->setPaper('a4');
    }

    public function validUntilLabel(): ?string
    {
        return $this->valid_until?->translatedFormat('j F Y');
    }

    public static function defaultValidUntil(): ?Carbon
    {
        $days = (int) Setting::get('estimate_valid_days');

        return $days > 0 ? today('Africa/Dakar')->addDays($days) : null;
    }
}
