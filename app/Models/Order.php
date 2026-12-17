<?php

namespace App\Models;

use App\Support\Origin;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * Commande d'un modèle Excel payant. Le fichier n'est accessible qu'une fois la commande payée
 * (paiement PayTech confirmé, ou paiement Wave / Orange Money confirmé au back-office).
 */
class Order extends Model
{
    public const STATUSES = [
        'en_attente' => 'En attente de paiement',
        'paye' => 'Payée',
        'annule' => 'Annulée',
    ];

    public const METHODS = [
        'wave' => 'Wave',
        'orange_money' => 'Orange Money',
        'free_money' => 'Free Money',
        'carte' => 'Carte bancaire',
        'especes' => 'Espèces',
        'autre' => 'Autre',
    ];

    protected $fillable = [
        'reference', 'download_id', 'registration_id', 'item_name', 'amount', 'is_deposit', 'total_amount', 'name', 'phone', 'email', 'company', 'status',
        'payment_method', 'provider', 'provider_token', 'provider_data', 'paid_at', 'reminded_at', 'downloaded_at',
        'origin', 'origin_detail', 'landing_url', 'notes', 'ip', 'user_agent',
    ];

    protected $casts = [
        'amount' => 'integer',
        'total_amount' => 'integer',
        'is_deposit' => 'boolean',
        'provider_data' => 'array',
        'paid_at' => 'datetime',
        'reminded_at' => 'datetime',
        'downloaded_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= self::newReference();
        });
    }

    /** Référence lisible et unique : EP-261217-K7Q4M. */
    public static function newReference(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sans 0/O ni 1/I, faciles à confondre
        do {
            $suffix = '';
            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $ref = 'EP-'.now('Africa/Dakar')->format('ymd').'-'.$suffix;
        } while (self::where('reference', $ref)->exists());

        return $ref;
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    public function download(): BelongsTo
    {
        return $this->belongsTo(Download::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    /** Paiement d'une inscription à une formation (et non achat d'un modèle). */
    public function isTraining(): bool
    {
        return $this->registration_id !== null;
    }

    public function kindLabel(): string
    {
        if ($this->isTraining() || (! $this->download_id && ! $this->download)) {
            return $this->is_deposit ? 'Acompte formation' : 'Formation';
        }

        return 'Modèle Excel';
    }

    /** Date d'annulation automatique si elle reste impayée (null = jamais). */
    public function expiresAt(): ?Carbon
    {
        $days = (int) Setting::get('unpaid_cancel_days');

        return $this->status === 'en_attente' && $days > 0 ? $this->created_at->copy()->addDays($days) : null;
    }

    public function isPaid(): bool
    {
        return $this->status === 'paye';
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function methodLabel(): ?string
    {
        return $this->payment_method ? (self::METHODS[$this->payment_method] ?? $this->payment_method) : null;
    }

    public function amountLabel(): string
    {
        return QuoteRequest::money($this->amount);
    }

    public function originLabel(): ?string
    {
        return $this->origin ? Origin::label($this->origin) : null;
    }

    /** Page de suivi de la commande (lien signé, sans date d'expiration : envoyé par e-mail). */
    public function publicUrl(array $query = []): string
    {
        return URL::signedRoute('orders.show', ['order' => $this->reference, ...$query]);
    }

    /** Lien de téléchargement du fichier (signé, 7 jours), seulement pour une commande payée. */
    public function fileUrl(): ?string
    {
        return $this->isPaid() && $this->download?->hasFile()
            ? URL::temporarySignedRoute('orders.file', now()->addDays(Download::LINK_DAYS), ['order' => $this->reference])
            : null;
    }

    /** Lien WhatsApp vers l'acheteur. */
    public function whatsappUrl(): string
    {
        $digits = preg_replace('/^00/', '', preg_replace('/\D/', '', $this->phone));
        if (strlen($digits) === 9 && in_array($digits[0], ['7', '3'], true)) {
            $digits = '221'.$digits;
        }

        return 'https://wa.me/'.$digits;
    }
}
