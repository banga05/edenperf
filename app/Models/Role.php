<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Rôle du back-office : un nom, une couleur et une liste de permissions. */
class Role extends Model
{
    use Auditable;

    public const ADMIN = 'admin';

    protected $fillable = ['name', 'slug', 'description', 'color', 'is_system'];

    protected $casts = ['is_system' => 'boolean'];

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isAdmin(): bool
    {
        return $this->slug === self::ADMIN;
    }

    /** Classes de couleur : [fond doux, texte, plein] */
    public function colors(): array
    {
        return PermissionCatalog::color($this->color);
    }

    public function auditLabel(): string
    {
        return $this->name;
    }
}
