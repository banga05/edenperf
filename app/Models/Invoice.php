<?php

namespace App\Models;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;

/** Facture d'un projet : brouillon → émise (numéro attribué) → payée, ou annulée. */
class Invoice extends Model
{
    public const STATUSES = [
        'brouillon' => 'Brouillon',
        'emise' => 'À payer',
        'payee' => 'Payée',
        'annulee' => 'Annulée',
    ];

    /** Filtres de la liste (« en retard » est calculé). */
    public const FILTERS = [
        'brouillon' => 'Brouillons',
        'a_payer' => 'À payer',
        'en_retard' => 'En retard',
        'payee' => 'Payées',
        'annulee' => 'Annulées',
    ];

    public const METHODS = [
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'free_money' => 'Free Money',
        'virement' => 'Virement',
        'cheque' => 'Chèque',
        'especes' => 'Espèces',
        'carte' => 'Carte bancaire',
        'autre' => 'Autre',
    ];

    /** Lien PDF envoyé au client (WhatsApp) : valable un an. */
    public const LINK_DAYS = 365;

    protected $attributes = ['status' => 'brouillon', 'paid_amount' => 0];

    protected $fillable = ['quote_request_id', 'estimate_id', 'title', 'lines', 'intro', 'terms', 'due_on', 'user_id',
        'client_name', 'client_company', 'client_phone', 'client_email'];

    protected $casts = [
        'lines' => 'array',
        'total' => 'integer',
        'paid_amount' => 'integer',
        'issued_on' => 'date',
        'due_on' => 'date',
        'sent_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Invoice $invoice): void {
            $invoice->lines = Estimate::cleanLines($invoice->lines ?? []);
            $invoice->total = (int) round(collect($invoice->lines)->sum(fn ($l) => $l['qty'] * $l['price']));
        });
    }

    /** FAC-2026-0001 : numérotation continue par année, attribuée à l'émission. */
    public static function nextNumber(): string
    {
        $prefix = 'FAC-'.now('Africa/Dakar')->format('Y').'-';
        $last = DB::table('invoices')->where('number', 'like', $prefix.'%')->orderByDesc('number')->value('number');

        return $prefix.str_pad((string) ((int) substr((string) $last, strlen($prefix)) + 1), 4, '0', STR_PAD_LEFT);
    }

    public function quoteRequest(): BelongsTo
    {
        return $this->belongsTo(QuoteRequest::class);
    }

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('paid_on')->orderBy('id');
    }

    /** Factures émises restant à encaisser. */
    public function scopeUnpaid(Builder $query): Builder
    {
        return $query->where('status', 'emise');
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->where('status', 'emise')->whereNotNull('due_on')->where('due_on', '<', today('Africa/Dakar')->toDateString());
    }

    public function isDraft(): bool
    {
        return $this->status === 'brouillon';
    }

    public function isOverdue(): bool
    {
        return $this->status === 'emise' && $this->due_on && $this->due_on->lt(today('Africa/Dakar'));
    }

    public function balance(): int
    {
        return max(0, $this->total - $this->paid_amount);
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->isOverdue() => 'En retard',
            $this->status === 'emise' && $this->paid_amount > 0 => 'Payée en partie',
            default => self::STATUSES[$this->status] ?? $this->status,
        };
    }

    public function statusClasses(): string
    {
        return match (true) {
            $this->isOverdue() => 'bg-red-50 text-red-700',
            $this->status === 'payee' => 'bg-green-50 text-green-700',
            $this->status === 'annulee' => 'bg-slate-100 text-slate-600',
            $this->status === 'emise' => 'bg-brand-50 text-brand-700',
            default => 'bg-amber-50 text-amber-800',
        };
    }

    public function totalLabel(): string
    {
        return QuoteRequest::money($this->total);
    }

    public function label(): string
    {
        return $this->number ?? 'Brouillon';
    }

    public function clientLabel(): string
    {
        return $this->client_company ?: $this->client_name;
    }

    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/^00/', '', preg_replace('/\D/', '', (string) $this->client_phone));
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 9 && in_array($digits[0], ['7', '3'], true)) {
            $digits = '221'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }

    public function pdfUrl(): string
    {
        return URL::temporarySignedRoute('invoices.pdf', now()->addDays(self::LINK_DAYS), ['invoice' => $this->number]);
    }

    public function fileName(): string
    {
        return 'Facture-'.($this->number ?? 'brouillon').'-Eden-Performances.pdf';
    }

    public function pdf(): \Barryvdh\DomPDF\PDF
    {
        $logo = public_path('images/logo/eden-performances-800.png');

        return Pdf::loadView('pdf.invoice', [
            'invoice' => $this,
            'site' => Setting::values(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
        ])->setPaper('a4');
    }

    /** Recopie les coordonnées actuelles de la demande (création, et brouillon tant qu'il n'est pas émis). */
    public function fillClientFrom(QuoteRequest $quote): static
    {
        return $this->fill([
            'client_name' => $quote->name,
            'client_company' => $quote->company,
            'client_phone' => $quote->phone,
            'client_email' => $quote->email,
        ]);
    }

    public static function defaultDueOn(?Carbon $from = null): ?Carbon
    {
        $days = (int) Setting::get('invoice_due_days');

        return $days > 0 ? ($from ?? today('Africa/Dakar'))->copy()->addDays($days) : null;
    }

    public static function dateLabel(?Carbon $date): ?string
    {
        return $date?->translatedFormat('j F Y');
    }
}
