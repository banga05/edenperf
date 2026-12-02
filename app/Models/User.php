<?php

namespace App\Models;

use App\Mail\PasswordResetLink;
use App\Models\Concerns\Auditable;
use App\Support\Media;
use App\Support\Notifier;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Mail;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'role_id', 'job_title', 'phone', 'photo', 'is_active', 'activated_at', 'invited_by', 'notification_prefs',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** Permissions du rôle, chargées une seule fois par requête. */
    private ?array $permissionCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'activated_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'notification_prefs' => 'array',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    public function isAdmin(): bool
    {
        return (bool) $this->role?->isAdmin();
    }

    /** Ce compte a-t-il cette permission ? (Administrateur : toujours) */
    public function hasPermission(string $slug): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->isAdmin()) {
            return true;
        }

        return in_array($slug, $this->permissionSlugs(), true);
    }

    /** @return list<string> */
    public function permissionSlugs(): array
    {
        return $this->permissionCache ??= match (true) {
            ! $this->role => [],
            $this->role->relationLoaded('permissions') => $this->role->permissions->pluck('slug')->all(),
            default => $this->role->permissions()->pluck('slug')->all(),
        };
    }

    /** Cette personne veut-elle (et peut-elle) recevoir ce type de notification ? */
    public function wantsNotification(string $type): bool
    {
        $permission = Notifier::TYPES[$type][5] ?? null;

        return $permission && $this->hasPermission($permission)
            && ! in_array($type, $this->notification_prefs ?? [], true);
    }

    /** Invitation envoyée mais mot de passe pas encore choisi. */
    public function isPending(): bool
    {
        return $this->activated_at === null;
    }

    /** « Actif », « Invitation en attente » ou « Désactivé » + classes de couleur. */
    public function statusMeta(): array
    {
        return match (true) {
            ! $this->is_active => ['Désactivé', 'bg-slate-100 text-slate-600', 'bg-slate-400'],
            $this->isPending() => ['Invitation en attente', 'bg-amber-50 text-amber-700', 'bg-amber-500'],
            default => ['Actif', 'bg-green-50 text-green-700', 'bg-green-500'],
        };
    }

    public function roleLabel(): string
    {
        return $this->role?->name ?? 'Sans rôle';
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->name)))->filter(fn ($w) => preg_match('/^\p{L}/u', $w))
            ->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') ?: '?';
    }

    public function photoUrl(): ?string
    {
        return Media::url($this->photo);
    }

    public function auditLabel(): string
    {
        return $this->name.' ('.$this->email.')';
    }

    /** Lien « mot de passe oublié » : e-mail en français, vers le back-office. */
    public function sendPasswordResetNotification($token): void
    {
        Mail::to($this->email)->send(new PasswordResetLink($this, $token));
    }
}
